<?php
declare(strict_types=1);
require dirname(__DIR__).'/app/business_hub.php';
function bh_expect($expected,$actual): void {
    if ($expected !== $actual) throw new RuntimeException('Expected '.var_export($expected,true).' got '.var_export($actual,true));
}
$today='2026-12-01';
$base=['verified_at'=>'2026-11-20 12:00:00','state'=>'outstanding'];
bh_expect('overdue',iw_bh_obligation_state($base+['due_on'=>'2026-11-30'],$today));
bh_expect('due_soon',iw_bh_obligation_state($base+['due_on'=>$today],$today));
bh_expect('due_soon',iw_bh_obligation_state($base+['due_on'=>'2027-01-30'],$today));
bh_expect('upcoming',iw_bh_obligation_state($base+['due_on'=>'2027-01-31'],$today));
bh_expect('unverified',iw_bh_obligation_state($base+['due_on'=>'2026-02-30'],$today));
bh_expect('unverified',iw_bh_obligation_state(['state'=>'outstanding','due_on'=>'2025-01-01'],$today));
bh_expect('processing',iw_bh_obligation_state(['verified_at'=>'2026-11-20','state'=>'paid'],$today));
bh_expect('filed',iw_bh_obligation_state(['verified_at'=>'2026-11-20','state'=>'filed'],$today));
bh_expect('unverified',iw_bh_portfolio_state(['review_state'=>'pending'],[$base+['due_on'=>'2025-01-01']],$today));
bh_expect('overdue',iw_bh_portfolio_state(['review_state'=>'verified'],[$base+['due_on'=>'2025-01-01']],$today));
bh_expect('unverified',iw_bh_portfolio_state(['review_state'=>'verified'],[$base+['due_on'=>'2027-05-01']],$today));
bh_expect('up_to_date',iw_bh_portfolio_state(['review_state'=>'verified','history_verified_at'=>'2026-11-20'],[$base+['due_on'=>'2027-05-01']],$today));
bh_expect('RC12345',iw_bh_clean_company(['name'=>'Example Limited','registration_number'=>' rc-12345 ','entity_type'=>'limited_company','registered_on'=>'2020-06-05'])['registration_number']);
try { iw_bh_require_client(['id'=>10,'role'=>'agent']); throw new LogicException('Expected access denied'); } catch (RuntimeException $e) { bh_expect(403,$e->getCode()); }
echo "PASS: Business Hub status boundaries, verification, identity and role tests.\n";
