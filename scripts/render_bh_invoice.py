#!/usr/bin/env python3
"""Render an issued invoice from a private, immutable JSON snapshot.
Shared page geometry for searchable vector PDF and high-resolution PNG.
No network, HTML, external image paths, or shell calls.
"""
import base64
import io
import json
import re
import sys
import zipfile
from pathlib import Path
from PIL import Image, ImageDraw, ImageFont
from reportlab.pdfgen import canvas
from reportlab.pdfbase import pdfmetrics
from reportlab.pdfbase.ttfonts import TTFont
from reportlab.lib.colors import HexColor
from reportlab.lib.utils import ImageReader

W,H=595,842
M=36
S=3
INK='#202935'
MUTED='#525e6b'
LINE='#e2e6eb'
FILL='#f3f5f7'
WHITE='#ffffff'
FONT_NAMES={'regular':'InvoiceRegular','bold':'InvoiceBold'}
FONT_FILES={'regular':'Lato-Regular.ttf','bold':'Lato-Bold.ttf'}

def cash(n):
    n=int(n)
    if n<0: raise ValueError('Negative amount')
    return '₦'+format(n//100,',')+'.'+str(n%100).zfill(2)

def decimal(n,scale):
    whole,frac=divmod(int(n),10**scale)
    return str(whole)+('.'+str(frac).zfill(scale).rstrip('0') if frac else '')

def wrap(value,width,size=10,weight='regular'):
    text=str(value).replace('\r',' ').replace('\n',' ').strip()
    if not text:return ['']
    def fits(s):return pdfmetrics.stringWidth(s,FONT_NAMES[weight],size)<=width
    result=[];line=''
    for word in text.split():
        if line and fits(line+' '+word):line+=' '+word;continue
        if line:result.append(line);line=''
        while not fits(word):
            end=1
            while end<len(word) and fits(word[:end+1]):end+=1
            result.append(word[:end]);word=word[end:]
        line=word
    if line:result.append(line)
    return result or ['']

def logo_image(brand):
    data=brand.get('logo','')
    if not data:return None
    if not isinstance(data,str) or len(data)>800000:raise ValueError('Invalid logo')
    raw=base64.b64decode(data,validate=True)
    if len(raw)>600000:raise ValueError('Invalid logo')
    with Image.open(io.BytesIO(raw)) as im:
        if im.format!='PNG' or im.width>600 or im.height>220:raise ValueError('Invalid logo dimensions')
        im.load()
        return im.convert('RGBA')

def validate(data):
    kind=data.get('document_type','invoice')
    prefix={'invoice':'INV','estimate':'EST'}.get(kind)
    if not prefix or data.get('version')!=1 or data.get('currency')!='NGN' or not re.fullmatch(prefix+r'-\d{5,9}',data.get('number','')):
        raise ValueError('Unsupported invoice')
    lines=data['lines']
    if not isinstance(lines,list) or not 1<=len(lines)<=50:raise ValueError('Invalid lines')
    mode=data['tax_mode'];bps=int(data['tax_bps'])
    if mode not in ('none','inclusive','exclusive') or not 0<=bps<=10000:raise ValueError('Invalid tax')
    dm=lines[0].get('discount_mode','none');dv=int(lines[0].get('discount_value',0))
    if dm not in ('none','fixed','percent') or dv<0 or (dm=='none' and dv!=0) or (dm=='percent' and dv>10000):raise ValueError('Invalid discount')
    gross_sum=sum((int(r['quantity_milli'])*int(r['unit_minor'])+500)//1000 for r in lines)
    discount=(gross_sum*dv+5000)//10000 if dm=='percent' else dv
    if discount>gross_sum:raise ValueError('Excess discount')
    sums=[0,0,0];cumulative=0;allocated=0
    for row in lines:
        q,p=int(row['quantity_milli']),int(row['unit_minor'])
        detail=str(row.get('detail',''))
        if not 1<=q<=1000000 or not 0<=p<=1000000000 or len(str(row['description']))>300 or len(detail)>600 or detail.count('\n')>30:raise ValueError('Invalid line')
        extra=row.get('custom_value','')
        if not isinstance(extra,str) or len(extra)>40 or any(ord(c)<32 or ord(c)==127 for c in extra):raise ValueError('Invalid custom item value')
        g=(q*p+500)//1000
        cumulative+=g
        target=(cumulative*discount+gross_sum//2)//gross_sum if gross_sum else 0
        deduction=target-allocated;allocated=target
        if int(row.get('discount_minor',0))!=deduction:raise ValueError('Discount mismatch')
        g-=deduction
        lm=row.get('line_tax_mode',mode);lb=row.get('line_tax_bps',bps)
        if 'line_tax_mode' in row:
            label=row.get('line_tax_label','')
            if lm not in ('none','inclusive','exclusive') or type(lb) is not int or not 0<=lb<=10000 or (lm=='none' and lb!=0) or not isinstance(label,str) or len(label)>80 or any(ord(c)<32 or ord(c)==127 for c in label):
                raise ValueError('Invalid item tax')
        den=10000+lb if lm=='inclusive' else 10000
        tax=0 if lm=='none' else (g*lb+den//2)//den
        net=g-tax if lm=='inclusive' else g
        expected=[net,tax,net+tax]
        if expected!=[int(row[k]) for k in ('net_minor','tax_minor','total_minor')]:raise ValueError('Line mismatch')
        sums=[a+b for a,b in zip(sums,expected)]
    if sums!=[int(data[k]) for k in ('net_minor','tax_minor','total_minor')]:raise ValueError('Total mismatch')
    for key in ('issue_on','due_on'):
        if not re.fullmatch(r'\d{4}-\d{2}-\d{2}',str(data[key])):raise ValueError('Invalid date')
    if len(str(data.get('notes','')))>1000:raise ValueError('Invalid notes')
    address=data['customer'].get('billing_address','')
    if not isinstance(address,str) or len(address)>500 or any(ord(c)<32 or ord(c)==127 for c in address):raise ValueError('Invalid billing address')
    settings=data.get('document_settings',{})
    if not isinstance(settings,dict):raise ValueError('Invalid document settings')
    limits={'invoice_title':32,'estimate_title':32,'subtitle':80,'business_address':180,'business_contact':100,'tax_number':60,'payment_instructions':600,'footer':200,'default_notes':1000,'column_description':20,'column_quantity':12,'column_price':16,'column_amount':16,'custom_column':16}
    for key,limit in limits.items():
        value=settings.get(key,'')
        if not isinstance(value,str) or len(value)>limit or any(ord(c)<32 or ord(c)==127 for c in value):raise ValueError('Invalid document text')

class Page:
    def __init__(self):self.ops=[]
    def text(self,x,y,value,size=10,weight='regular',color=INK,align='left'):
        self.ops.append(('text',x,y,str(value),size,weight,color,align))
    def box(self,x,y,w,h,color):self.ops.append(('box',x,y,w,h,color))
    def logo(self,x,y,w,h,image):self.ops.append(('logo',x,y,w,h,image))
    def multiline(self,x,y,value,width,size=10,weight='regular',color=INK):
        lines=wrap(value,width,size,weight)
        for i,line in enumerate(lines):self.text(x,y+i*(size+4),line,size,weight,color)
        return y+len(lines)*(size+4)

def compact_layout(data):
    """80 mm document, stacked item details, not a payment receipt."""
    width=227; margin=12; right=width-margin; max_y=700
    pages=[];doc=data.get('document_settings',{});b=data['business'];customer=data['customer']
    estimate=data.get('document_type')=='estimate'
    title=doc.get('estimate_title' if estimate else 'invoice_title') or ('ESTIMATE' if estimate else 'INVOICE')
    def start():
        nonlocal page,y
        page=Page();page.width=width;page.height=750;pages.append(page);y=20
    def end():
        nonlocal y
        y+=8;page.box(margin,y,width-2*margin,1,LINE);y+=12
        for line in wrap('Quotation only' if estimate else 'Invoice — not a payment receipt',width-2*margin,8):
            page.text(margin,y,line,8,'regular',MUTED);y+=11
        page.height=max(180,int(y+16))
    def ensure(height):
        nonlocal y
        if y+height>max_y:
            end();start();page.text(margin,y,data['number']+' (continued)',9,'bold');y+=17
    def block(value,size=9,weight='regular',color=INK,center=False):
        nonlocal y
        for line in wrap(value,width-2*margin,size,weight):
            ensure(size+5)
            if center:
                offset=pdfmetrics.stringWidth(line,FONT_NAMES[weight],size)/2
                page.text(width/2-offset,y,line,size,weight,color)
            else:page.text(margin,y,line,size,weight,color)
            y+=size+4
    def rule():
        nonlocal y
        ensure(12);page.box(margin,y,width-2*margin,0.8,LINE);y+=12
    def amount(label,n,sign='',bold=False):
        nonlocal y
        block(label,9,'bold' if bold else 'regular',MUTED)
        ensure(16);page.text(right,y,sign+cash(n),13 if bold else 10,'bold',INK,'right');y+=18
    page=None;y=0;start()
    image=logo_image(b)
    if image:
        ratio=min(120/image.width,42/image.height,1.0);page.logo((width-image.width*ratio)/2,y,image.width*ratio,image.height*ratio,image);y+=image.height*ratio+17
    block(b['name'],13,'bold',center=True)
    for k in ('business_address','business_contact','tax_number'):
        if doc.get(k):block(('Tax ID: ' if k=='tax_number' else '')+doc[k],8,color=MUTED,center=True)
    block(title,14,'bold',center=True)
    if doc.get('subtitle'):block(doc['subtitle'],9,center=True)
    block(data['number'],10,'bold',center=True);rule()
    block('Customer: '+customer['name'])
    for k in ('billing_address','email','phone'):
        if customer.get(k):block(customer[k],8,color=MUTED)
    block('Date: '+data['issue_on']);block(('Valid until: ' if estimate else 'Due: ')+data['due_on']);rule()
    for row in data['lines']:
        block(row['description'],10,'bold')
        if row.get('detail'):block(row['detail'],8,color=MUTED)
        if doc.get('custom_column') and row.get('custom_value'):block(doc['custom_column']+': '+row['custom_value'],8)
        q=int(row['quantity_milli']);price=int(row['unit_minor'])
        block(decimal(q,3)+' × '+cash(price),9)
        amount('Line amount',(q*price+500)//1000)
        if 'line_tax_mode' in row:
            lm=row['line_tax_mode'];block('No tax' if lm=='none' else (row.get('line_tax_label') or 'Tax')+' '+decimal(row['line_tax_bps'],2)+'% ('+('included' if lm=='inclusive' else 'added')+')',8)
        rule()
    discount=sum(int(r.get('discount_minor',0)) for r in data['lines'])
    if discount:amount('Discount applied',discount,'−')
    amount('Subtotal before tax',data['net_minor'])
    if data['tax_mode']!='none' or any('line_tax_mode' in row for row in data['lines']):amount('Tax',data['tax_minor'])
    amount('Estimated total' if estimate else 'Total payable',data['total_minor'],bold=True)
    for label,value in [('Payment instructions',doc.get('payment_instructions','') if not estimate else ''),('Notes',data.get('notes','')),('Message',doc.get('footer',''))]:
        if value:rule();block(label,9,'bold');block(value,9)
    end()
    if len(pages)>20:raise ValueError('Compact invoice too long')
    return pages

def layout(data):
    validate(data)
    if data['business'].get('template')=='compact':return compact_layout(data)
    estimate=data.get('document_type')=='estimate'
    title='ESTIMATE' if estimate else 'INVOICE'
    doc=data.get('document_settings',{})
    heading=doc.get('estimate_title' if estimate else 'invoice_title') or title
    b=data['business'];customer=data['customer'];image=logo_image(b)
    accent=b.get('color','#EA580C')
    if not re.fullmatch(r'#[0-9a-fA-F]{6}',accent):accent='#EA580C'
    template=b.get('template','professional')
    refined=template in ('professional-v2','merchandise-v2','minimal-v2','executive-v2','studio-v2','classic-v2')
    if refined:template=template[:-3]
    if template not in ('professional','merchandise','minimal','executive','studio','classic','letterhead'):template='professional'
    pages=[]
    def start(first=False):
        page=Page();pages.append(page)
        if template=='professional':page.box(0,0,W,8,accent)
        elif template=='merchandise':page.box(M,27,42,4,accent)
        elif template=='executive':page.box(0,0,W,12,INK);page.box(M,27,W-2*M,3,accent)
        elif template=='studio':page.box(M-12,36,6,65,accent)
        elif template=='classic':
            page.box(M,27,W-2*M,1,INK if refined else accent);page.box(M,31,W-2*M,1,INK if refined else accent)
            if refined:page.box(M,H-49,W-2*M,1,INK)
        else:page.box(M,28,20,3,accent)
        if first:
            if template=='letterhead':
                y=42
                if image:
                    ratio=min(150/image.width,45/image.height,1.0)
                    page.logo((W-image.width*ratio)/2,y,image.width*ratio,image.height*ratio,image)
                    y+=image.height*ratio+14
                def centered(value,size=10,weight='regular',color=INK):
                    nonlocal y
                    for line in wrap(value,W-2*M,size,weight):
                        y+=size+4
                        offset=pdfmetrics.stringWidth(line,FONT_NAMES[weight],size)/2
                        page.text(W/2-offset,y,line,size,weight,color)
                centered(b['name'],20,'bold')
                for key in ('business_address','business_contact','tax_number'):
                    if doc.get(key):centered(('Tax ID: ' if key=='tax_number' else '')+doc[key],9,color=MUTED)
                y+=20
                title_lines=wrap(heading,300,18,'bold')
                subtitle_lines=wrap(doc['subtitle'],300,9) if doc.get('subtitle') else []
                band=25+len(title_lines)*22+len(subtitle_lines)*13
                page.box(M,y,W-2*M,band,FILL);page.box(M,y,W-2*M,3,accent)
                hy=y+24
                for line in title_lines:page.text(M+9,hy,line,18,'bold');hy+=22
                for line in subtitle_lines:page.text(M+9,hy,line,9,'regular',MUTED);hy+=13
                page.text(W-M-9,y+24,data['number'],11,'bold',INK,'right')
                y+=band
            elif refined and template=='minimal':
                y=page.multiline(M,65,heading,W-2*M,30,'bold')
                y=page.multiline(M,y+5,data['number'],W-2*M,11,'bold',MUTED)
                if doc.get('subtitle'):y=page.multiline(M,y+4,doc['subtitle'],W-2*M,10,'regular',MUTED)
                if image:
                    ratio=min(150/image.width,45/image.height,1.0);page.logo(M,y+8,image.width*ratio,image.height*ratio,image);y+=image.height*ratio+20
                y=page.multiline(M,y+12,b['name'],W-2*M,17,'bold')
                for key in ('business_address','business_contact','tax_number'):
                    if doc.get(key):y=page.multiline(M,y+3,('Tax ID: ' if key=='tax_number' else '')+doc[key],W-2*M,9,'regular',MUTED)
                page.box(M,y+4,W-2*M,1,LINE);y+=5
            else:
                top=42
                if image:
                    ratio=min(150/image.width,45/image.height,1.0)
                    page.logo(M,top,image.width*ratio,image.height*ratio,image)
                    top+=image.height*ratio+16
                y=page.multiline(M,top+14,b['name'],300,17,'bold')
                for key in ('business_address','business_contact','tax_number'):
                    if doc.get(key):y=page.multiline(M,y+3,('Tax ID: ' if key=='tax_number' else '')+doc[key],260,9,'regular',MUTED)
                if not any(doc.get(k) for k in ('subtitle','business_address','business_contact','tax_number')) and heading==title:
                    page.text(W-M,62,title,27 if template=='minimal' else 24,'bold',INK,'right')
                    page.text(W-M,82,data['number'],11,'bold',MUTED,'right')
                    y=max(y+6,107)
                else:
                    hy=42
                    for line in wrap(heading,220,18,'bold'):
                        page.text(W-M,hy+18,line,18,'bold',INK,'right');hy+=22
                    if doc.get('subtitle'):
                        for line in wrap(doc['subtitle'],220,10):
                            page.text(W-M,hy+11,line,10,'regular',MUTED,'right');hy+=14
                    page.text(W-M,hy+14,data['number'],11,'bold',MUTED,'right')
                    y=max(y+6,hy+36,107)
                if refined and template=='executive':page.box(W-M-220,37,220,3,INK)
                if template=='classic':page.box(M,y,W-2*M,1,accent);page.box(M,y+4,W-2*M,1,accent)
                elif template=='studio':page.box(M,y,W-2*M,1,LINE)
                else:page.box(M,y,W-2*M,2,accent)
            y+=25
            if refined and template=='professional':page.box(M-5,y-12,3,65,accent)
            page.text(M,y,'PREPARED FOR' if estimate else 'BILL TO',9,'bold',MUTED)
            left=page.multiline(M,y+17,customer['name'],280,13,'bold')
            for key in ('email','phone','billing_address'):
                if customer.get(key):left=page.multiline(M,left+3,customer[key],280,10,'regular',MUTED)
            page.text(W-M,y,title+' DATE',9,'bold',MUTED,'right')
            page.text(W-M,y+17,data['issue_on'],11,'regular',INK,'right')
            page.text(W-M,y+36,'VALID UNTIL' if estimate else 'DUE DATE',9,'bold',MUTED,'right')
            page.text(W-M,y+53,data['due_on'],11,'regular',INK,'right')
            y=max(left+14,y+78)
        else:
            page.text(M,57,title+'  '+data['number'],15,'bold')
            page.text(W-M,57,'CONTINUED',9,'bold',MUTED,'right')
            y=78
        if y>620:raise ValueError('Header too long')
        return page,y
    custom_column=doc.get('custom_column','')
    desc_width=146 if custom_column else 246
    def head_cell(page,x,y,value,width,align='left'):
        size=9
        while size>5 and pdfmetrics.stringWidth(value.upper(),FONT_NAMES['bold'],size)>width:size-=1
        page.text(x,y,value.upper(),size,'bold',WHITE if template=='executive' else MUTED,align)
    def table_head(page,y):
        if template=='executive':page.box(M,y,W-2*M,25,INK)
        elif template=='classic':
            page.box(M,y,W-2*M,1,INK)
            if refined:page.box(M,y+3,W-2*M,1,LINE)
        elif template not in ('minimal','studio','letterhead'):page.box(M,y,W-2*M,25,FILL)
        page.box(M,y+24,W-2*M,1.5,accent)
        head_cell(page,M+8,y+16,doc.get('column_description') or 'Description',desc_width)
        if custom_column:head_cell(page,198,y+16,custom_column,77)
        head_cell(page,321,y+16,doc.get('column_quantity') or 'Qty',40,'right')
        head_cell(page,430,y+16,doc.get('column_price') or 'Unit price',100,'right')
        head_cell(page,W-M-8,y+16,doc.get('column_amount') or 'Amount',110,'right')
        return y+26
    page,y=start(True);y=table_head(page,y)
    for index,row in enumerate(data['lines']):
        desc=wrap(row['description'],desc_width,10,'bold')
        detail=[]
        for paragraph in str(row.get('detail','')).splitlines():
            detail.extend(wrap(paragraph,desc_width,9))
        if 'line_tax_mode' in row:
            lm=row['line_tax_mode']
            tax_label='No tax' if lm=='none' else (row.get('line_tax_label') or 'Tax')+' '+decimal(row['line_tax_bps'],2)+'% ('+('included' if lm=='inclusive' else 'added')+')'
            detail.extend(wrap(tax_label,desc_width,9))
        # Continue long item details across pages without repeating amounts.
        textlines=[(line,10,'bold',INK,14) for line in desc]+[(line,9,'regular',MUTED,13) for line in detail]
        q=int(row['quantity_milli']);price=int(row['unit_minor'])
        gross=(q*price+500)//1000
        extra_lines=wrap(row.get('custom_value',''),77,9) if custom_column and row.get('custom_value') else []
        first=True
        while textlines:
            available=H-70-y
            if available<max(44,len(extra_lines)*13+18 if first else 44):
                page,y=start();y=table_head(page,y);available=H-70-y
            offset=0 if first else 14
            used=offset;count=0
            for line,size,weight,color,leading in textlines:
                if used+leading+18>available:break
                used+=leading;count+=1
            if count==0:
                page,y=start();y=table_head(page,y);continue
            height=max(30,used+18,len(extra_lines)*13+18 if first else 0)
            if template=='merchandise' and index%2==1:page.box(M,y,W-2*M,height,'#f8f9fa')
            if refined and template=='merchandise':
                for x in (M,193 if custom_column else 296,328,438,W-M):
                    page.box(x,y,0.65,height,LINE)
            if not first:page.text(M+8,y+13,'ITEM CONTINUED',8,'bold',MUTED)
            baseline=y+17+offset
            for line,size,weight,color,leading in textlines[:count]:
                page.text(M+8,baseline,line,size,weight,color)
                baseline+=leading
            if first:
                for j,extra in enumerate(extra_lines):page.text(198,y+17+j*13,extra,9,'regular',INK)
                page.text(321,y+17,decimal(q,3),10,'regular',INK,'right')
                page.text(430,y+17,cash(price),10,'regular',INK,'right')
                page.text(W-M-8,y+17,cash(gross),10,'bold',INK,'right')
            page.box(M,y+height-1,W-2*M,0.65,LINE)
            y+=height
            textlines=textlines[count:]
            first=False
            if textlines:page,y=start();y=table_head(page,y)
    if y+155>H-70:page,y=start()
    y+=22
    discount=sum(int(r.get('discount_minor',0)) for r in data['lines'])
    if discount:
        page.text(314,y,'Discount applied',10,'regular',MUTED)
        page.text(W-M-8,y,'−'+cash(discount),11,'bold',INK,'right')
        y+=20
    page.text(314,y,'Subtotal before tax',10,'regular',MUTED)
    page.text(W-M-8,y,cash(data['net_minor']),11,'bold',INK,'right')
    has_item_tax=any('line_tax_mode' in row for row in data['lines'])
    if has_item_tax or data['tax_mode']!='none':
        y+=20;label='Item taxes' if has_item_tax else 'Tax ('+decimal(data['tax_bps'],2)+'%'+(', included' if data['tax_mode']=='inclusive' else '')+')'
        page.text(314,y,label,10,'regular',MUTED)
        page.text(W-M-8,y,cash(data['tax_minor']),11,'bold',INK,'right')
    y+=15;page.box(306,y,W-M-306,2,accent);y+=8
    if template=='classic':
        page.box(306,y,W-M-306,1,accent);page.box(306,y+40,W-M-306,1,accent);page.box(306,y+44,W-M-306,1,accent)
    elif refined and template=='minimal':page.box(306,y,W-M-306,1,INK)
    else:page.box(306,y,W-M-306,42,INK if template=='executive' else FILL)
    if refined and template=='studio':page.box(306,y,4,42,accent)
    if refined and template=='merchandise':page.box(306,y,1,42,LINE);page.box(W-M-1,y,1,42,LINE);page.box(306,y+41,W-M-306,1,LINE)
    total_color=WHITE if template=='executive' else INK
    page.text(314,y+26,'ESTIMATED TOTAL' if estimate else 'TOTAL PAYABLE',10,'bold',total_color)
    page.text(W-M-8,y+26,cash(data['total_minor']),14,'bold',total_color,'right')
    y+=65
    blocks=[('PAYMENT INSTRUCTIONS',doc.get('payment_instructions','') if not estimate else ''),('NOTES',str(data.get('notes','')).strip()),('MESSAGE',doc.get('footer',''))]
    for label,value in blocks:
        if not value:continue
        note_lines=wrap(value,W-2*M,10)
        if y+35>H-70:page,y=start()
        page.text(M,y,label,9,'bold',MUTED);y+=18
        for line in note_lines:
            if y+14>H-70:page,y=start();page.text(M,y,label+' (CONTINUED)',9,'bold',MUTED);y+=18
            page.text(M,y,line);y+=14
        if label!='NOTES' or doc.get('footer'):y+=12
    if len(pages)>20:raise ValueError('Invoice too long')
    for i,page in enumerate(pages):
        page.box(M,H-42,W-2*M,0.7,LINE)
        page.text(M,H-27,'Quotation only · not an invoice or payment request' if estimate else 'Issued invoice · not a receipt',9,'regular',MUTED)
        page.text(W-M,H-27,f'{i+1} / {len(pages)}',9,'regular',MUTED,'right')
    return pages

def pdf_export(pages,out):
    c=canvas.Canvas(str(out),pagesize=(W,H),pageCompression=1)
    c.setTitle('Invoice')
    for page in pages:
        w,h=getattr(page,'width',W),getattr(page,'height',H)
        c.setPageSize((w,h))
        for op in page.ops:
            kind,*v=op
            if kind=='text':
                x,y,text,size,weight,color,align=v
                c.setFont(FONT_NAMES[weight],size);c.setFillColor(HexColor(color))
                (c.drawRightString if align=='right' else c.drawString)(x,getattr(page,'height',H)-y,text)
            elif kind=='box':
                x,y,w,h,color=v;c.setFillColor(HexColor(color));c.rect(x,getattr(page,'height',H)-y-h,w,h,fill=1,stroke=0)
            elif kind=='logo':
                x,y,w,h,im=v;c.drawImage(ImageReader(im),x,getattr(page,'height',H)-y-h,w,h,mask='auto')
        c.showPage()
    c.save()

def png_page(page,fonts):
    image=Image.new('RGB',(getattr(page,'width',W)*S,getattr(page,'height',H)*S),WHITE);draw=ImageDraw.Draw(image);cache={}
    for op in page.ops:
        kind,*v=op
        if kind=='text':
            x,y,text,size,weight,color,align=v
            key=(weight,size)
            if key not in cache:cache[key]=ImageFont.truetype(str(fonts/FONT_FILES[weight]),round(size*S))
            draw.text((round(x*S),round(y*S)),text,font=cache[key],fill=color,anchor='rs' if align=='right' else 'ls')
        elif kind=='box':
            x,y,w,h,color=v;draw.rectangle((round(x*S),round(y*S),round((x+w)*S)-1,round((y+h)*S)-1),fill=color)
        elif kind=='logo':
            x,y,w,h,im=v;resized=im.resize((max(1,round(w*S)),max(1,round(h*S))),Image.Resampling.LANCZOS)
            image.paste(resized,(round(x*S),round(y*S)),resized)
    return image

def render(source,outdir,fonts,fmt):
    source,outdir,fonts=map(Path,(source,outdir,fonts))
    if source.stat().st_size>1000000:raise ValueError('Snapshot too large')
    for k,file in FONT_FILES.items():pdfmetrics.registerFont(TTFont(FONT_NAMES[k],str(fonts/file)))
    pages=layout(json.loads(source.read_text(encoding='utf-8')))
    if fmt=='pdf':pdf_export(pages,outdir/'invoice.pdf')
    elif fmt=='png':
        if len(pages)==1:png_page(pages[0],fonts).save(outdir/'invoice.png',format='PNG',dpi=(216,216))
        else:
            with zipfile.ZipFile(outdir/'invoice.zip','w',compression=zipfile.ZIP_STORED) as z:
                for i,page in enumerate(pages):
                    buf=io.BytesIO();png_page(page,fonts).save(buf,format='PNG',dpi=(216,216))
                    z.writestr(f'page-{i+1:02d}.png',buf.getvalue())
    else:raise ValueError('Unsupported format')

if __name__=='__main__':
    if len(sys.argv)!=5:raise SystemExit('Usage: render_bh_invoice.py INPUT OUTPUT_DIRECTORY FONT_DIRECTORY pdf|png')
    render(*sys.argv[1:])
