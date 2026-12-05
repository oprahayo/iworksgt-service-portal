"""Synthetic export test; never uses live invoices."""
import json
import tempfile
import zipfile
from pathlib import Path
import sys
sys.path.insert(0,str(Path(__file__).resolve().parents[1]/'scripts'))
from render_bh_invoice import render
from PIL import Image
from pypdf import PdfReader

fonts=Path(sys.argv[1])
with tempfile.TemporaryDirectory() as d:
    root=Path(d);source=root/'snapshot.json'
    row={'description':'Website development & support','quantity_milli':1000,'unit_minor':1000000,'net_minor':1000000,'tax_minor':75000,'total_minor':1075000}
    data={'version':1,'number':'INV-00001','currency':'NGN','business':{'name':'Example Business','color':'#EA580C','template':'professional'},'customer':{'name':'Example Customer'},'issue_on':'2026-12-02','due_on':'2026-12-17','tax_mode':'exclusive','tax_bps':750,'lines':[row],'net_minor':1000000,'tax_minor':75000,'total_minor':1075000,'notes':'Thank you.'}
    variants=set()
    original={}
    for template in ('professional','merchandise','minimal','executive','studio','classic','letterhead'):
        data['business']['template']=template
        source.write_text(json.dumps(data))
        render(source,root,fonts,'pdf');render(source,root,fonts,'png')
        reader=PdfReader(root/'invoice.pdf')
        assert len(reader.pages)==1
        assert '10,750.00' in reader.pages[0].extract_text()
        with Image.open(root/'invoice.png') as im:
            assert im.size==(1785,2526)
            import hashlib
            digest=hashlib.sha256(im.tobytes()).hexdigest()
            variants.add(digest);original[template]=digest
    assert len(variants)==7,'Template rendering must be distinct'
    legacy=set(variants)
    for template in ('professional-v2','merchandise-v2','minimal-v2','executive-v2','studio-v2','classic-v2'):
        data['business']['template']=template
        source.write_text(json.dumps(data));render(source,root,fonts,'pdf');render(source,root,fonts,'png')
        reader=PdfReader(root/'invoice.pdf')
        assert len(reader.pages)==1 and '10,750.00' in reader.pages[0].extract_text(),template
        with Image.open(root/'invoice.png') as im:
            digest=hashlib.sha256(im.tobytes()).hexdigest()
            assert digest not in variants,template
            variants.add(digest)
    assert len(variants)==13
    data['business']['template']='professional'
    source.write_text(json.dumps(data));render(source,root,fonts,'png')
    with Image.open(root/'invoice.png') as im:assert hashlib.sha256(im.tobytes()).hexdigest()==original['professional']
    data['business']['template']='compact';data['customer']['billing_address']='Example billing address'
    source.write_text(json.dumps(data));render(source,root,fonts,'pdf');render(source,root,fonts,'png')
    p=PdfReader(root/'invoice.pdf').pages[0]
    assert float(p.mediabox.width)==227 and 'Example billing address' in p.extract_text() and '10,750.00' in p.extract_text() and 'not a payment receipt' in p.extract_text()
    with Image.open(root/'invoice.png') as im:assert im.width==681
    data['business']['template']='classic'
    data['document_type']='estimate';data['number']='EST-00001'
    source.write_text(json.dumps(data))
    render(source,root,fonts,'pdf');render(source,root,fonts,'png')
    text=PdfReader(root/'invoice.pdf').pages[0].extract_text()
    assert 'EST-00001' in text and 'ESTIMATE' in text and 'VALID UNTIL' in text and 'Quotation only' in text
    data.pop('document_type');data['number']='INV-00001'
    data['lines']=[dict(row,discount_mode='percent',discount_value=1000,discount_minor=100000,net_minor=900000,tax_minor=67500,total_minor=967500)]
    data.update(net_minor=900000,tax_minor=67500,total_minor=967500)
    source.write_text(json.dumps(data));render(source,root,fonts,'pdf');render(source,root,fonts,'png')
    text=PdfReader(root/'invoice.pdf').pages[0].extract_text()
    assert 'Discount applied' in text and '9,675.00' in text
    data['lines']=[row,dict(row,description='Included tax service',line_tax_mode='inclusive',line_tax_bps=1000,line_tax_label='Sample VAT',unit_minor=1100000,net_minor=1000000,tax_minor=100000,total_minor=1100000)]
    data.update(net_minor=2000000,tax_minor=175000,total_minor=2175000)
    source.write_text(json.dumps(data));render(source,root,fonts,'pdf');render(source,root,fonts,'png')
    text=PdfReader(root/'invoice.pdf').pages[0].extract_text()
    assert 'Item taxes' in text and 'Sample VAT 10% (included)' in text and '21,750.00' in text
    data['lines'][1]['line_tax_bps']=1100;source.write_text(json.dumps(data))
    try:render(source,root,fonts,'pdf');raise AssertionError('Changed item tax accepted')
    except ValueError:pass
    data['lines']=[row]
    for key in ('net_minor','tax_minor','total_minor'):data[key]=row[key]
    data['lines']=[dict(row,custom_value='SKU-01')]
    data['document_settings']={'custom_column':'Reference','invoice_title':'Service invoice','subtitle':'Monthly services','business_address':'Example address','tax_number':'ABC123','column_quantity':'Hours','payment_instructions':'Contact us for payment','footer':'Thank you for your business'}
    source.write_text(json.dumps(data));render(source,root,fonts,'pdf');render(source,root,fonts,'png')
    text=PdfReader(root/'invoice.pdf').pages[0].extract_text()
    for phrase in ('Service invoice','Monthly services','Example address','ABC123','HOURS','Contact us for payment','Thank you for your business','REFERENCE','SKU-01'):
        assert phrase in text,phrase
    data.pop('document_settings')
    data['lines']=[row]
    for key in ('net_minor','tax_minor','total_minor'):data[key]=row[key]
    (root/'invoice.png').unlink()
    data['lines']=[dict(row,detail='\n'.join('Detail line '+str(i) for i in range(31)))]
    source.write_text(json.dumps(data))
    render(source,root,fonts,'pdf')
    long_doc=PdfReader(root/'invoice.pdf')
    text='\n'.join(p.extract_text() for p in long_doc.pages)
    assert 'Detail line 30' in text and '10,750.00' in text
    data['lines']=[dict(row,description='Long description '+('x'*250)) for _ in range(50)]
    for key in ('net_minor','tax_minor','total_minor'):data[key]=row[key]*50
    source.write_text(json.dumps(data))
    render(source,root,fonts,'pdf');render(source,root,fonts,'png')
    reader=PdfReader(root/'invoice.pdf')
    assert len(reader.pages)>1
    assert '537,500.00' in reader.pages[-1].extract_text() or any('537,500.00' in p.extract_text() for p in reader.pages)
    with zipfile.ZipFile(root/'invoice.zip') as z:assert len(z.namelist())==len(reader.pages)
    data['total_minor']+=1;source.write_text(json.dumps(data))
    try:render(source,root,fonts,'pdf');raise AssertionError('Altered total accepted')
    except ValueError:pass
print('PASS: six distinct layouts, searchable PDF, PNG dimensions, multipage ZIP, exact totals and tamper rejection.')
