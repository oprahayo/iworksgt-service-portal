import json,sys,tempfile
from pathlib import Path
from pypdf import PdfReader
sys.path.insert(0,str(Path(__file__).resolve().parents[1]/'scripts'))
from render_bh_statement import render
fonts=Path(sys.argv[1])
with tempfile.TemporaryDirectory() as temp:
    root=Path(temp);source=root/'statement.json'
    rows=[];balance=-10000
    for i in range(90):
        balance+=100000
        rows.append(dict(date='2026-01-02',kind='invoice',number='INV-%05d'%(i+1),amount_minor=100000,balance_minor=balance))
    balance-=25000
    rows.append(dict(date='2026-01-03',kind='payment',number='INV-00001',amount_minor=25000,balance_minor=balance))
    data=dict(document_type='customer_statement',currency='NGN',business_name='Example business',customer_name='Example customer',rows=rows,opening_minor=-10000,invoiced_minor=9000000,payments_minor=25000,reversed_minor=0,closing_minor=balance)
    data.update({'from':'2026-01-01','to':'2026-01-31'})
    source.write_text(json.dumps(data));render(source,root,fonts,'pdf')
    reader=PdfReader(root/'invoice.pdf');text='\n'.join(p.extract_text() for p in reader.pages)
    assert len(reader.pages)>1
    for phrase in ('Statement of account','Example customer','INV-00090','89,650.00','Closing balance','Payment'):
        assert phrase in text,phrase
    data['closing_minor']+=1;source.write_text(json.dumps(data))
    try:render(source,root,fonts,'pdf');raise AssertionError('Invalid balance accepted')
    except ValueError:pass
print('PASS: searchable multi-page statement PDF and balance verification')
