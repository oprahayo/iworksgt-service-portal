import { chromium } from 'playwright';
import { mkdir, writeFile } from 'node:fs/promises';
const browser=await chromium.launch({headless:true,args:['--no-sandbox']});
await mkdir('docs/visual-qa',{recursive:true});
try {
  const desktop=await browser.newContext({viewport:{width:1100,height:1050},deviceScaleFactor:1});
  const invoice=await desktop.newPage();
  const response=await invoice.goto('http://127.0.0.1:8011/tests/invoice_mobile_visual_preview.php',{waitUntil:'load'});
  if(!response?.ok())throw Error('Invoice fixture HTTP '+response?.status());
  await invoice.evaluate(()=>document.fonts.ready);
  const bill=await invoice.evaluate(()=>{
    const $=s=>document.querySelector(s);
    const bbox=el=>{const r=el.getBoundingClientRect();return{x:r.x,y:r.y,width:r.width,height:r.height,bottom:r.bottom};};
    const sheet=$('.iw-wave-sheet');
    const logo=$('.iw-wave-footer-logo img');
    return {
      bannerText:$('.iw-wave-banner-title')?.textContent?.trim(),
      billTo:$('.iw-wave-overline')?.textContent?.trim(),
      columns:[...document.querySelectorAll('.iw-wave-items thead th')].map(e=>e.textContent.trim()),
      invoiceRows:document.querySelectorAll('.iw-wave-items tbody tr').length,
      balance:$('.iw-wave-balance strong')?.textContent?.trim(),
      credits:document.querySelectorAll('.iw-wave-payment-line').length,
      transactionDetails:document.querySelectorAll('.iw-wave-transaction-row').length,
      logoLoaded:!!logo&&logo.complete&&logo.naturalWidth>0,
      sheet:sheet?bbox(sheet):null,
      band:bbox($('.iw-wave-banner')),
      footer:bbox($('.iw-wave-footer')),
      footerLogo:logo?.getAttribute('src'),
      hasCheckout:!!$('.iw-invoice-checkout'),
      hasWaveBranding:document.body.innerText.includes('Powered by Wave'),
      viewport:window.innerWidth,
      scroll:document.documentElement.scrollWidth,
    };
  });
  if(bill.bannerText!=='INVOICE'||bill.billTo!=='BILL TO'
    ||bill.columns.join('|')!=='ITEMS|QUANTITY|PRICE|AMOUNT'
    ||bill.invoiceRows!==1||bill.balance!=='₦0.00'
    ||bill.credits!==1||bill.transactionDetails!==2
    ||!bill.logoLoaded||bill.hasWaveBranding||bill.hasCheckout
    ||bill.scroll>bill.viewport+2
    ||!bill.sheet||bill.band.width<bill.sheet.width-3
    ||bill.footer.bottom>bill.sheet.bottom+2)
    throw Error('Wave reference invoice mismatch: '+JSON.stringify(bill));
  await invoice.screenshot({path:'docs/visual-qa/invoice-desktop.png',fullPage:true,animations:'disabled'});
  const pdf=await invoice.pdf({format:'A4',printBackground:true,preferCSSPageSize:true});
  await writeFile('docs/visual-qa/invoice-one-job.pdf',pdf);
  const pages=(pdf.toString('latin1').match(/\/Type\s*\/Page\b/g)||[]).length;
  console.log(JSON.stringify({mode:'invoice',pdfPages:pages,...bill}));
  if(pages!==1)throw Error('One paid job must print on one A4 page; got '+pages);
  await desktop.close();

  for(const width of [390,320]){
    const mobile=await browser.newContext({viewport:{width,height:844},deviceScaleFactor:2});
    const mobileInvoice=await mobile.newPage();
    await mobileInvoice.goto('http://127.0.0.1:8011/tests/invoice_mobile_visual_preview.php',{waitUntil:'load'});
    const invoiceMetrics=await mobileInvoice.evaluate(()=>({
      viewport:innerWidth,scroll:document.documentElement.scrollWidth,
      header:!!document.querySelector('.iw-wave-banner'),
      footer:!!document.querySelector('.iw-wave-footer'),
      balance:document.querySelector('.iw-wave-balance strong')?.textContent.trim(),
      priceColumn:getComputedStyle(document.querySelector('.iw-wave-items thead th:nth-child(3)')).display,
      amountCell:(()=>{
        const e=document.querySelector('.iw-wave-items tbody td:nth-child(4)');
        const r=e.getBoundingClientRect();
        const range=document.createRange();range.selectNodeContents(e);
        const textRange=range.getBoundingClientRect();
        return {width:r.width,textWidth:textRange.width,lines:Math.round(textRange.height/parseFloat(getComputedStyle(e).lineHeight||"15"))};
      })()
    }));
    console.log(JSON.stringify({mode:'mobile-invoice',width,...invoiceMetrics}));
    if(invoiceMetrics.scroll>width+2||!invoiceMetrics.header||!invoiceMetrics.footer||invoiceMetrics.balance!=='₦0.00'
      ||(width===320 && invoiceMetrics.priceColumn!=='none'))
      throw Error('Mobile invoice overflow or missing key sections at '+width);
    await mobileInvoice.screenshot({path:'docs/visual-qa/invoice-'+width+'.png',fullPage:true,animations:'disabled'});

    const page=await mobile.newPage();
    const r=await page.goto('http://127.0.0.1:8011/tests/invoice_mobile_visual_preview.php?mode=payments',{waitUntil:'load'});
    if(!r?.ok())throw Error('Payment fixture HTTP '+r?.status());
    const review=await page.evaluate(()=>{
      const card=document.querySelector('.iw-payment-table tbody tr:not(.table-empty-row)');
      const trigger=document.querySelector('.iw-payment-open-review');
      const rect=e=>{let r=e.getBoundingClientRect();return{x:r.x,y:r.y,width:r.width,height:r.height,right:r.right}};
      return {viewport:innerWidth,scroll:document.documentElement.scrollWidth,card:card?rect(card):null,
        trigger:trigger?rect(trigger):null,preview:!!document.querySelector('a[href="preview.php?payment_id=1"]')};
    });
    if(!review.card||!review.trigger||review.scroll>width+2||review.card.height>570||review.trigger.right>width+2||!review.preview)
      throw Error('Mobile admin review card failed: '+JSON.stringify(review));
    await page.screenshot({path:'docs/visual-qa/payments-'+width+'.png',fullPage:true,animations:'disabled'});
    await page.locator('.iw-payment-open-review').click();
    const dialog=page.locator('#iwPaymentReviewModal');
    await dialog.waitFor({state:'visible'});
    const form=dialog.locator('form');
    if(await form.locator('[name=payment_id]').inputValue()!=='1'||await form.locator('[name=csrf_token]').inputValue()!=='visual-test-token')throw Error('Wrong payment or missing CSRF');
    if(!await form.locator('button[type=submit]').isDisabled())throw Error('No default confirm action allowed');
    await form.locator('[name=status]').selectOption('rejected');
    if(!await form.locator('[name=review_note]').evaluate(el=>el.required&&!el.checkValidity()))throw Error('Reject needs a reason');
    await form.locator('[name=review_note]').fill('Synthetic rejection reason');
    if(!await form.locator('[name=review_note]').evaluate(el=>el.checkValidity()))throw Error('Reason did not validate');
    await form.locator('[name=status]').selectOption('confirmed');
    if(await form.locator('[name=review_note]').evaluate(el=>el.required))throw Error('Confirm should not require rejection reason');
    const modalMetrics=await dialog.locator('.modal-dialog').boundingBox();
    if(!modalMetrics||modalMetrics.x<0||modalMetrics.x+modalMetrics.width>width+2)throw Error('Review dialog overflows');
    await page.screenshot({path:'docs/visual-qa/payments-dialog-'+width+'.png',animations:'disabled'});
    await dialog.locator('.btn-close').click();
    await dialog.waitFor({state:'hidden'});
    console.log(JSON.stringify({mode:'mobile-review',width,...review,dialog:modalMetrics}));
    await mobile.close();
  }
} finally {await browser.close();}
