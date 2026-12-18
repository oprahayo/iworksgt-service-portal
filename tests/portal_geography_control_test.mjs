import {chromium} from 'playwright';
import fs from 'node:fs';
import assert from 'node:assert/strict';
const catalogue=JSON.parse(fs.readFileSync(new URL('../app/portal-geography.json',import.meta.url)));
const code=fs.readFileSync(new URL('../views/partials/portal-region-control.js',import.meta.url),'utf8');
const browser=await chromium.launch({executablePath:process.env.IW_CHROMIUM||undefined});
try{
 const page=await browser.newPage();
 await page.setContent('<form><select name="country" id="country"><option value="">Select</option></select><select id="state" name="state_region" required></select></form>');
 await page.evaluate(c=>Object.entries(c.countries).forEach(([iso,name])=>{let o=new Option(name,name);o.dataset.iso=iso;document.querySelector('#country').add(o)}),catalogue);
 await page.addScriptTag({content:code});
 await page.evaluate(c=>iwBindRegion(document.querySelector('#country'),document.querySelector('#state'),c.regions),catalogue);
 const state=page.locator('#state'),country=page.locator('#country'),manual=page.locator('#stateManual');
 const payload=()=>page.locator('form').evaluate(el=>new FormData(el).getAll('state_region'));
 assert.equal(await state.isDisabled(),true);
 for(const [iso,names] of Object.entries(catalogue.regions)){
   await country.selectOption(catalogue.countries[iso]);
   assert.equal(await state.isDisabled(),false);
   const options=await state.evaluate(el=>[...el.options].map(o=>o.value));
   assert.deepEqual(options,['',...(names.length?names:['Not applicable']),'__iw_manual_region__']);
   assert.equal(await state.inputValue(),'');
   if(names.length){await state.selectOption(names[0]);assert.deepEqual(await payload(),[names[0]]);}
 }
 await country.selectOption('United States');
 await state.selectOption('__iw_manual_region__');
 assert.equal(await manual.evaluate(e=>e.checkValidity()),false);
 await manual.fill('    ');
 assert.equal(await manual.evaluate(e=>e.checkValidity()),false);
 await manual.fill('My region');
 assert.deepEqual(await payload(),['My region']);
 await country.selectOption('Nigeria');
 assert.equal(await manual.isHidden(),true);
 assert.deepEqual(await payload(),['']);
 await state.selectOption('Lagos');
 assert.deepEqual(await payload(),['Lagos']);
 console.log('PASS: real Chromium controller, all 249 country lists, required/manual entry, data submission and reset');
}finally{await browser.close();}
