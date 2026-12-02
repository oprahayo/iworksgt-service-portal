#!/usr/bin/env python3
"""Read-only customer statement, rendered from a private server-generated ledger."""
import json
import sys
from datetime import date
from pathlib import Path
from reportlab.pdfgen import canvas
from reportlab.pdfbase import pdfmetrics
from reportlab.pdfbase.ttfonts import TTFont
from reportlab.lib.colors import HexColor

W,H=595,842
M=36
INK=HexColor('#202935')
MUTED=HexColor('#596675')
LINE=HexColor('#E2E6EB')
ACCENT=HexColor('#C64E0A')

def money(n):
    if type(n) is not int: raise ValueError('Invalid balance')
    a=abs(n)
    return ('−' if n<0 else '')+'₦'+format(a//100,',')+'.'+str(a%100).zfill(2)

def valid_date(s):
    if not isinstance(s,str) or date.fromisoformat(s).isoformat()!=s: raise ValueError('Invalid date')
    return s

def validate(data):
    if data['document_type']!='customer_statement' or data['currency']!='NGN':raise ValueError('Invalid statement')
    a,b=valid_date(data['from']),valid_date(data['to'])
    if a>b or (date.fromisoformat(b)-date.fromisoformat(a)).days>366:raise ValueError('Invalid period')
    for k in ('business_name','customer_name'):
        if not isinstance(data[k],str) or not data[k] or len(data[k])>200:raise ValueError('Invalid identity')
    rows=data['rows']
    if not isinstance(rows,list) or len(rows)>1000:raise ValueError('Invalid rows')
    balance=data['opening_minor'];money(balance)
    totals={'invoice':0,'payment':0,'reversal':0}
    last=a
    for row in rows:
        day=valid_date(row['date'])
        if day<last or day>b:raise ValueError('Invalid order')
        last=day
        k=row['kind'];n=row['amount_minor'];money(n)
        if k not in totals or n<0:raise ValueError('Invalid event')
        if not isinstance(row['number'],str) or len(row['number'])>32:raise ValueError('Invalid reference')
        totals[k]+=n;balance+=-n if k=='payment' else n
        if type(row['balance_minor']) is not int or row['balance_minor']!=balance:raise ValueError('Balance mismatch')
    for key,value in [('invoiced_minor',totals['invoice']),('payments_minor',totals['payment']),('reversed_minor',totals['reversal']),('closing_minor',balance)]:
        if type(data[key]) is not int or data[key]!=value:raise ValueError('Summary mismatch')

def render(source,out,fonts,fmt):
    if fmt!='pdf' or source.stat().st_size>1000000:raise ValueError('Invalid export')
    data=json.loads(source.read_text(encoding='utf-8'));validate(data)
    for name,file in [('Regular','Lato-Regular.ttf'),('Bold','Lato-Bold.ttf')]:
        pdfmetrics.registerFont(TTFont(name,str(fonts/file)))
    pdf=canvas.Canvas(str(out/'invoice.pdf'),pagesize=(W,H))
    pdf.setTitle('Customer statement')
    page=0
    def text(x,y,value,size=10,bold=False,right=False,color=INK,width=None):
        value=str(value);font='Bold' if bold else 'Regular'
        if width:
            while size>6 and pdfmetrics.stringWidth(value,font,size)>width:size-=.5
            if pdfmetrics.stringWidth(value,font,size)>width:
                while value and pdfmetrics.stringWidth(value+'…',font,size)>width:value=value[:-1]
                value+='…'
        pdf.setFillColor(color);pdf.setFont(font,size)
        (pdf.drawRightString if right else pdf.drawString)(x,y,value)
    def rule(y):
        pdf.setStrokeColor(LINE);pdf.line(M,y,W-M,y)
    def start():
        nonlocal page
        if page:pdf.showPage()
        page+=1
        text(M,H-42,'Statement of account',22,True,color=ACCENT)
        text(M,H-62,data['business_name'],12,True,width=W-2*M)
        text(M,H-78,'Customer: '+data['customer_name'],11,width=W-2*M)
        text(M,H-94,data['from']+' to '+data['to']+' | NGN',10,color=MUTED)
        text(W-M,24,'Page '+str(page),9,right=True,color=MUTED)
        return H-118
    def table_head(y):
        pdf.setFillColor(HexColor('#F4F5F7'));pdf.rect(M,y-18,W-2*M,23,fill=1,stroke=0)
        text(M+5,y-10,'Date',9,True);text(M+88,y-10,'Transaction / reference',9,True)
        text(W-190,y-10,'Change',9,True,True)
        text(W-M-5,y-10,'Balance',9,True,True)
        return y-38
    y=start()
    for label,key in [('Opening balance','opening_minor'),('Invoiced','invoiced_minor'),('Payments','payments_minor'),('Payment reversals','reversed_minor'),('Closing balance','closing_minor')]:
        text(M,y,label,11,key=='closing_minor')
        text(W-M,y,money(data[key]),11,key=='closing_minor',True,width=240)
        y-=19
    y-=12;y=table_head(y)
    text(M+88,y,'Opening balance',10,True)
    text(W-M-5,y,money(data['opening_minor']),10,right=True,width=145)
    y-=20
    labels={'invoice':'Invoice','payment':'Payment','reversal':'Payment reversal'}
    for row in data['rows']:
        if y<70:y=table_head(start())
        text(M+5,y,row['date'],9,color=MUTED)
        text(M+88,y,labels[row['kind']]+' · '+row['number'],9,width=172)
        text(W-190,y,('−' if row['kind']=='payment' else '+')+money(row['amount_minor']),9,right=True,width=108)
        text(W-M-5,y,money(row['balance_minor']),9,right=True,width=145)
        rule(y-7);y-=23
    if y<95:y=table_head(start())
    if not data['rows']:text(M+5,y,'No transactions in this period.',10,color=MUTED);y-=22
    text(M+88,y,'Closing balance',11,True)
    text(W-M-5,y,money(data['closing_minor']),11,True,True,width=145)
    text(M,y-24,'Issued invoices and recorded payments only. Negative balances represent credit.',9,color=MUTED,width=W-2*M)
    pdf.save()
if __name__=='__main__':
    if len(sys.argv)!=5:raise SystemExit(2)
    render(Path(sys.argv[1]),Path(sys.argv[2]),Path(sys.argv[3]),sys.argv[4])
