import {chromium} from 'playwright';
import assert from 'node:assert/strict';
const executablePath=process.env.IW_CHROMIUM || undefined;
const browser=await chromium.launch({executablePath});
try {
  const page=await browser.newPage({viewport:{width:390,height:844}});
  const errors=[];
  page.on('pageerror',e=>errors.push(e.message));
  await page.route('https://**',r=>r.abort());
  const base='http://127.0.0.1:8098/tests/portal_geography_fixture.php';
  const present=async (id,name)=>assert.ok(await page.locator(id).evaluate((el,n)=>[...el.options].some(o=>o.value===n),name),name+' absent');
  const choose=async(id,value)=>page.locator(id).selectOption(value,{force:true});
  const payload=async(id)=>page.locator(id).evaluate(el=>new FormData(el.form).getAll('state_region'));
  const checkChoices=async(country,region)=>{
    for(const [name,state] of [['United States','Texas'],['Canada','Nunavut'],['Spain','Catalonia'],['Nigeria','Lagos'],['Australia','Queensland'],['Germany','Bavaria'],['Ireland','Dublin'],['India','Ladakh'],['Brazil','São Paulo']]){
      await choose(country,name);
      await present(region,state);
      assert.equal(await page.locator(region).inputValue(),'');
      await choose(region,state);
      assert.deepEqual(await payload(region),[state]);
    }
    await choose(country,'Gibraltar');
    await present(region,'Not applicable');
    await choose(region,'Not applicable');
    assert.deepEqual(await payload(region),['Not applicable']);
    await choose(region,'__iw_manual_region__');
    await page.locator(region+'Manual').fill('Custom region',{force:true});
    assert.deepEqual(await payload(region),['Custom region']);
    await choose(country,'United States');
    assert.equal(await page.locator(region+'Manual').isHidden(),true);
    assert.deepEqual(await payload(region),['']);
  };
  await page.goto(base+'?screen=register');
  assert.equal(await page.locator('#iwState').isDisabled(),true);
  // Reveal the real second step without creating an account.
  await page.locator('[data-register-step="2"]').evaluate(el=>el.hidden=false);
  await checkChoices('#iwCountry','#iwState');
  await choose('#iwState','__iw_manual_region__');
  assert.equal(await page.locator('#iwStateManual').evaluate(el=>el.checkValidity()),false);
  await page.locator('#iwStateManual').fill('Custom postal area',{force:true});
  assert.equal(await page.locator('#iwStateManual').evaluate(el=>el.checkValidity()),true);
  await page.goto(base+'?screen=register&retry=1');
  assert.deepEqual(await payload('#iwState'),['Unlisted region']);
  await page.goto(base+'?screen=users');
  await checkChoices('#newUserCountry','#newUserState');
  assert.deepEqual(await payload('#userState1'),['Existing custom region']);
  await checkChoices('#userCountry1','#userState1');
  await page.locator('#userEditForm1 [name=phone]').dispatchEvent('countrychange');
  assert.equal(await page.locator('#userCountry1').inputValue(),'United States');
  for(const [screen,country,region] of [['profile','#profileCountry','#profileStateRegion'],['client-profile','#cpCountry','#cpState']]){
    await page.goto(base+'?screen='+screen);
    assert.deepEqual(await payload(region),['Existing custom region']);
    await checkChoices(country,region);
  }
  assert.deepEqual(errors,[]);
  console.log('PASS: real registration, admin create/edit, staff/client profile; international choices, manual entry, validation, saved data and country changes');
} finally { await browser.close(); }
