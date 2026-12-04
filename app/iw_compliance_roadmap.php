<?php
declare(strict_types=1);
/** Screening catalogue. Never infer a legal obligation, deadline, or compliance status. */
function iw_roadmap_activities():array {
 return ['trade'=>'General merchandise / retail','food'=>'Food and packaged water production','cosmetics'=>'Cosmetics and skincare','manufacturing'=>'Industrial manufacturing','agriculture'=>'Agriculture and livestock','export'=>'Non-oil goods export','import'=>'Goods import','technology'=>'Technology and digital services','logistics'=>'Courier and logistics','construction'=>'Real estate and construction','hospitality'=>'Hospitality and restaurants','health'=>'Healthcare and pharmacies','education'=>'Education and training','nonprofit'=>'NGOs and associations','finance'=>'Finance and fintech','energy'=>'Energy and petroleum','mining'=>'Mining and quarrying','professional'=>'Professional services','other'=>'Other business activities'];
}
function iw_roadmap_catalogue():array {
 $cac='https://www.cac.gov.ng/about';$nrs='https://taxid.nrs.gov.ng/';$nafdac='https://nafdac.gov.ng/our-services/product-registrationevaluation/';$nepc='https://nepc.gov.ng/get-started/e-registration/';$nesrea='https://nesrea.gov.ng/permits/';
 // [title, authority, applicability prompt, official guidance, activities, assistance mode]
 return [
 'annual_returns'=>['Annual returns','CAC','Review applicable filing years and evidence.',$cac,['*'],'assess'],
 'tax_id'=>['Tax ID retrieval and verification','NRS / JRB','Verify your tax identity through the official portal.',$nrs,['*'],'assess'],
 'tax_filings'=>['Tax filings and records','NRS / state revenue authority','Assess income tax, VAT, withholding and record-keeping obligations.','https://www.nrs.gov.ng/',['*'],'assess'],
 'premises'=>['Business premises and local permits','State / local authorities','Confirm requirements for each physical location.','',['*'],'assess'],
 'employees'=>['Employer compliance','Tax authority / PenCom / NSITF / ITF','Assess only if you employ people or meet applicable contribution criteria.','',['*'],'assess'],
 'scuml'=>['SCUML registration and AML assessment','SCUML / EFCC','Check whether your actual activities are designated. Registration is free and uses the official channel.','https://scuml.efcc.gov.ng/registration-guideline/',['trade','export','import','construction','professional','nonprofit','hospitality'],'self'],
 'food'=>['Food and packaged water product registration','NAFDAC','Review regulated products individually; confirm facility, labels and testing requirements.','https://nafdac.gov.ng/food/food-guidelines/',['food'],'assess'],
 'gmp'=>['Manufacturing facility and GMP assessment','NAFDAC','Review inspection and production requirements for regulated products.','https://nafdac.gov.ng/our-services/gmp-inspections/',['food','cosmetics'],'assess'],
 'cosmetics'=>['Cosmetic product registration','NAFDAC','Confirm local or imported cosmetic product requirements.',$nafdac,['cosmetics'],'assess'],
 'mancap'=>['MANCAP conformity certification','SON','Assess applicable locally manufactured products.','https://son.gov.ng/mancapservice/',['manufacturing'],'assess'],
 'environment'=>['Environmental and waste permits','NESREA / relevant authority','Assess facility emissions, effluent, waste and environmental impact.',$nesrea,['manufacturing','food','cosmetics','agriculture','energy','mining','construction','health'],'assess'],
 'exporter'=>['NEPC exporter registration','NEPC','Assess registration and renewal for non-oil goods exports.',$nepc,['export'],'assess'],
 'export_docs'=>['Export shipment documentation','NEPC / Customs / authorized bank','Review NXP, origin, commercial invoice, packing and product-specific requirements for each shipment.','https://nepc.gov.ng/get-started/export-documents-procedures/',['export'],'assess'],
 'import_docs'=>['Import shipment documentation','Customs / authorized bank','Assess Form M, clearance and product-specific permits for each shipment.','https://tip.nsw.gov.ng/',['import'],'assess'],
 'soncap'=>['SONCAP product conformity','SON','Assess SONCAP-regulated imported goods, not all imports.','https://son.gov.ng/helpie_faq/what-is-soncap/',['import'],'assess'],
 'quarantine'=>['Agricultural quarantine and phytosanitary assessment','NAQS','Confirm requirements for plants, animals and agricultural shipments.','https://naqs.gov.ng/',['agriculture','export','import'],'assess'],
 'data'=>['Data protection assessment','NDPC','Review personal data processing and applicable registration or audit obligations.','https://ndpc.gov.ng/',['technology','health','education','finance'],'assess'],
 'courier'=>['Courier and logistics operating licence','NIPOST','Assess the licence category for actual courier and logistics operations.','https://clrd.nipost.gov.ng/courier-license',['logistics'],'assess'],
 'property'=>['Planning and professional approvals','State planning authority / COREN','Review land, development and professional requirements per project.','',['construction'],'assess'],
 'hospitality'=>['Hospitality and food premises approvals','State / local authorities','Review food hygiene, operating, fire and location-specific approvals.','',['hospitality'],'assess'],
 'health'=>['Healthcare facility and professional licensing','Health and professional regulators','Identify facility type, practitioners and regulated products before assessing licences.','',['health'],'assess'],
 'education'=>['Education operating approval or accreditation','Education regulators','Review institution type, state and accreditation requirements.','',['education'],'assess'],
 'trustees'=>['Trustee governance and statements','CAC','Review trustee records and applicable statements of affairs.',$cac,['nonprofit'],'assess'],
 'finance'=>['Financial services licensing assessment','CBN / SEC / relevant regulator','Confirm actual regulated activities before advising on licensing.','',['finance'],'assess'],
 'energy'=>['Energy sector licensing assessment','Relevant energy regulator','Determine the activity, location and appropriate regulator before proceeding.','',['energy'],'assess'],
 'mining'=>['Mineral title and operating permit assessment','Mining authorities','Confirm activity, mineral and location before selecting a permit.','',['mining'],'assess'],
 'professional'=>['Professional practising requirements','Relevant professional regulator','Confirm the profession and services provided before advising.','',['professional'],'assess'],
 'trademark'=>['Trademark protection','Industrial property registry','Optional brand protection assessment, not an operating licence.','',['*'],'assess'],
 ];
}
function iw_roadmap_rows($activity):array {
 if(!is_string($activity)||!isset(iw_roadmap_activities()[$activity])) return [];
 return array_filter(iw_roadmap_catalogue(),static fn($r)=>in_array('*',$r[4],true)||in_array($activity,$r[4],true));
}
function iw_roadmap_request(array $user,int $id,$activity,$key):int {
 $company=iw_bh_company($user,$id);
 if(!$company||($company['jurisdiction']??'NG')!=='NG')throw new InvalidArgumentException('Business not available for Nigerian compliance assessment.');
 $rows=iw_roadmap_rows($activity);
 if(!is_string($key)||!isset($rows[$key])||$rows[$key][5]!=='assess')throw new InvalidArgumentException('Choose an available assessment for this business activity.');
 $subject='Compliance assessment #'.$id.' / '.$key;
 $client=iw_bh_require_client($user);
 $existing=db_one("SELECT id FROM support_tickets WHERE client_id=:client AND subject=:subject AND status IN ('open','in_progress') ORDER BY id DESC LIMIT 1",['client'=>$client,'subject'=>$subject]);
 if(!empty($existing['id']))return (int)$existing['id'];
 $message="Business: ".$company['name']."\nRegistration: ".$company['registration_number']."\nBusiness ID: ".$id."\nActivity: ".iw_roadmap_activities()[$activity]."\nAssessment requested: ".$rows[$key][0]."\nAuthority: ".$rows[$key][1]."\nPlease confirm applicability, evidence and any assistance quotation. No filing, payment or approval has been initiated.";
 return create_support_ticket($client,$subject,$message,'normal','general',null);
}
