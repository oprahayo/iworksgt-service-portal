#!/usr/bin/env python3
"""Exercise real PHP HTTP routes using isolated authenticated CI sessions."""
import json,re,sys,urllib.request,urllib.parse,urllib.error
from pathlib import Path
from datetime import datetime
from zoneinfo import ZoneInfo
from html import unescape

base='http://127.0.0.1:8098/'
secrets=json.loads(Path(sys.argv[1]).read_text())
class NoRedirect(urllib.request.HTTPRedirectHandler):
    def redirect_request(self,*args,**kwargs):return None
opener=urllib.request.build_opener(NoRedirect)
def req(path,uid=9001,data=None,expected=200):
    url=urllib.parse.urljoin(base,path)
    assert url.startswith(base),url
    headers={}
    if uid:headers['Cookie']='PHPSESSID='+secrets[str(uid)]['session']
    if data is not None:data=urllib.parse.urlencode(data).encode()
    try:res=opener.open(urllib.request.Request(url,data=data,headers=headers),timeout=40)
    except urllib.error.HTTPError as e:res=e
    with res:
        body=res.read()
        assert res.status==expected,(path,res.status,expected,body[:300])
        return body,res.headers
def post(path,fields,uid=9001,expected=302):
    return req(path,uid,{'csrf_token':secrets[str(uid)]['csrf'],**fields},expected)
def html(path,uid=9001):return req(path,uid)[0].decode()
def param(location,key):return urllib.parse.parse_qs(urllib.parse.urlsplit(location).query)[key][0]
def field(page,key):
    match=re.search(r'name="'+re.escape(key)+r'"\s+value="([^"]*)"',page)
    assert match,key
    return unescape(match.group(1))
def check(name):print('PASS: '+name,flush=True)
today=datetime.now(ZoneInfo('Africa/Lagos')).date().isoformat()
route='business-invoicing.php'
req(route,None,expected=302)
assert 'Start invoicing' in html(route)
assert 'COMING SOON' in html(route,9003)
post(route,{'form_action':'workspace','name':'Unauthorized','company_id':'0'},9003,403)
req(route,9001,{'csrf_token':'forged','form_action':'workspace','name':'Bad'},419)
check('authentication, pilot and CSRF gates')
_,h=post(route,{'form_action':'workspace','company_id':secrets['company'],'name':''})
wid=param(h['Location'],'workspace')
assert 'No invoices yet' in html(route+'?workspace='+wid)
_,h=post(route,{'form_action':'workspace','company_id':secrets['company'],'name':''})
assert param(h['Location'],'workspace')==wid
check('registered-business workspace creation and idempotence')
path=route+'?workspace='+wid
body,_=post(path+'&tab=customers',{'form_action':'add_customer','inline':'1','name':'Acceptance buyer','email':'buyer@example.invalid','phone':'','billing_address':'Initial billing address'},expected=200)
cid=str(json.loads(body)['record']['id'])
assert 'Acceptance buyer' in html(path+'&tab=customers')
body,_=post(path+'&tab=customers',{'form_action':'edit_customer','inline':'1','record_id':cid,'name':'Acceptance buyer','email':'buyer@example.invalid','phone':'','billing_address':'Updated billing address'},expected=200)
assert json.loads(body)['record']['billing_address']=='Updated billing address'
body,_=post(path+'&tab=items',{'form_action':'add_item','inline':'1','name':'Acceptance service','price':'1000','kind':'service','detail':'Synthetic service'},expected=200)
item=str(json.loads(body)['record']['id'])
check('customer and item creation through real controllers')
post(path+'&tab=branding',{'form_action':'defaults','term':'15','tax_mode':'exclusive','tax_rate':'10','template':'executive','color':'#EA580C','document_settings[invoice_title]':'Service invoice','document_settings[custom_column]':'Reference'})
editor=html(path+'&tab=editor')
assert 'New invoice' in editor and 'Acceptance buyer' in editor
draft={'form_action':'draft','customer_id':cid,'issue_on':today,'term':'15','tax_mode':'exclusive','tax_rate':'10','lines[0][item_id]':item,'lines[0][description]':'Acceptance service','lines[0][quantity]':'2','lines[0][price]':'1000','lines[0][custom_value]':'TEST-01','discount_mode':'percent','discount_value':'10','notes':'Synthetic only','save_next':'review'}
_,h=post(path+'&tab=editor',draft)
did=param(h['Location'],'draft')
assert param(h['Location'],'tab')=='review'
review=html(path+'&tab=review&draft='+did)
assert 'Updated billing address' in review and '1,980.00' in review and 'TEST-01' in review and 'Service invoice' in review
_,h=post(path+'&tab=review&draft='+did,{'form_action':'issue','draft_id':did,'revision':field(review,'revision'),'confirm_issue':'1'})
iid=param(h['Location'],'draft')
issued=path+'&tab=issued&draft='+iid
assert '1,980.00' in html(issued)
check('draft, discount, tax, review and invoice issue')
export='business-invoice-export.php?workspace='+wid+'&id='+iid
for fmt,magic in [('pdf',b'%PDF-'),('png',b'\x89PNG\r\n\x1a\n')]:
    body,h=req(export+'&format='+fmt)
    assert body.startswith(magic) and 'attachment' in h['Content-Disposition'] and 'no-store' in h['Cache-Control']
req(export+'&format=pdf',9002,expected=404)
req(export+'&format=pdf',9003,expected=404)
req(path,9002,expected=404)
check('authenticated PDF/PNG downloads and cross-account isolation')
page=html(issued)
post(issued,{'form_action':'record_payment','issued_id':iid,'payment_key':field(page,'payment_key'),'amount':'500','paid_on':today,'method':'cash','reference':'Synthetic payment','confirm_payment':'1'})
page=html(issued)
assert '1,480.00' in page
receipt=re.search(r'href="([^"]*business-invoice-receipt\.php[^"]+)"',page)
assert receipt
receipt=unescape(receipt.group(1))
assert '500.00' in html(receipt)
req(receipt,9002,expected=404)
statement=path+'&tab=statements&customer='+cid+'&from='+today+'&to='+today
assert '1,480.00' in html(statement)
statement_export='business-statement-export.php?workspace='+wid+'&customer='+cid+'&from='+today+'&to='+today
assert req(statement_export)[0].startswith(b'%PDF-')
req(statement_export,9002,expected=404)
check('payment recording, receipt, statement balance and private PDF')
pid=param(receipt,'payment')
post(issued,{'form_action':'reverse_payment','issued_id':iid,'payment_id':pid,'reason':'Synthetic correction'})
assert 'REVERSED' in html(receipt)
assert '1,980.00' in html(statement)
assert 'Payment reversal' in html(statement)
check('payment reversal and corrected statement')
assert 'Sales &amp; receipts' in html(path)
check('sales dashboard after first invoice')
