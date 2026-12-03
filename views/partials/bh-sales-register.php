<?php
/** Shared invoice/estimate register. Existing workspace authorization applies upstream. */
$isEst=$tab==='estimates';
$records=$isEst?$estimates:$drafts;
$rows=[];$counts=['all'=>0,'draft'=>0,'open'=>0];
$overdue=0;$dueSoon=0;$outstanding=0;
$limitDate=bh_inv_date($today)->modify('+30 days')->format('Y-m-d');
foreach($records as $r){
 $final=(int)($isEst?($r['finalized_id']??0):($r['issued_id']??0));
 $converted=$isEst&&(int)($r['converted_draft_id']??0)>0;
 $amount=(int)$r['total_minor'];$balance=$amount;
 if($isEst){
  $status=$converted?'Converted':(!$final?'Draft':($r['due_on']<$today?'Expired':'Active'));
  $group=$status==='Draft'?'draft':($status==='Active'?'open':'closed');
  $link=bh_inv_link($wid,$final?'estimate_final':($converted?'editor':'estimate_editor'),$final?:($converted?(int)$r['converted_draft_id']:(int)$r['id']));
 }else{
  $state=$final?bh_inv_payment_state($amount,(int)$r['paid_minor'],$r['due_on'],$today):null;
  $status=$state?$state['status']:'Draft';$balance=$state?$state['balance_minor']:$amount;
  $group=!$final?'draft':($balance>0?'open':'closed');
  $link=bh_inv_link($wid,$final?'issued':'editor',$final?:(int)$r['id']);
  if($final){$outstanding+=$balance;if($state['overdue'])$overdue+=$balance;elseif($r['due_on']<=$limitDate)$dueSoon+=$balance;}
 }
 $counts['all']++;if(isset($counts[$group]))$counts[$group]++;
 $rows[]=['record'=>$r,'status'=>$status,'group'=>$group,'link'=>$link,'final'=>$final,'amount'=>$isEst?$amount:$balance,'number'=>(string)($isEst?($r['estimate_number']??''):($r['invoice_number']??''))];
}
$names=array_values(array_unique(array_column($records,'customer_name')));natcasesort($names);
$statuses=$isEst?['Active','Draft','Converted','Expired']:['Overdue','Unpaid','Partially paid','Paid','Draft'];
?>
<section class="bh-register" data-bh-register data-default="all">
<?php if(!$isEst): ?><div class="bh-register-summary" aria-label="Invoice balances">
 <?php foreach(['Overdue'=>$overdue,'Due within next 30 days'=>$dueSoon,'Total outstanding'=>$outstanding] as $label=>$value): ?>
 <div><small><?= e($label) ?></small><strong><?= e($money($value)) ?></strong><span>NGN</span></div>
 <?php endforeach; ?>
</div><?php endif; ?>
<div class="bh-register-filter-head"><span class="bh-filter-count" data-filter-count>0</span> active filters <button type="button" class="bh-clear-filters" data-filter-reset hidden>Clear</button></div>
<div class="bh-register-filters">
 <label><span class="visually-hidden">Customer</span><select data-filter="customer" class="form-select"><option value="">All customers</option><?php foreach($names as $name): ?><option value="<?= e($name) ?>"><?= e($name) ?></option><?php endforeach; ?></select></label>
 <label><span class="visually-hidden">Status</span><select data-filter="status" class="form-select"><option value="">All statuses</option><?php foreach($statuses as $status): ?><option><?= e($status) ?></option><?php endforeach; ?></select></label>
 <label class="bh-register-date"><span>From</span><input aria-label="From issue date" data-filter="from" type="date" class="form-control"></label>
 <label class="bh-register-date"><span>To</span><input aria-label="To issue date" data-filter="to" type="date" class="form-control"></label>
 <label><span class="visually-hidden">Document number or customer</span><input type="search" data-filter="query" class="form-control" placeholder="<?= $isEst?'Estimate # or name':'Invoice # or name' ?>"></label>
</div>
<nav class="bh-register-groups" aria-label="Document filters">
 <?php foreach(['open'=>$isEst?'Active':'Unpaid','draft'=>'Draft','all'=>$isEst?'All':'All invoices'] as $group=>$label): ?><button type="button" data-group="<?= e($group) ?>" aria-pressed="<?= $group==='all'?'true':'false' ?>"><?= e($label) ?><?php if($group!=='all'): ?> <span><?= $counts[$group] ?></span><?php endif; ?></button><?php endforeach; ?>
</nav>
<div class="bh-register-wrap">
<table class="bh-register-table"><thead><tr><th scope="col">Status</th><?php if(!$isEst): ?><th scope="col">Due</th><?php endif; ?><th scope="col"><button type="button" data-sort-date aria-label="Sort by issue date">Date <i class="bi bi-arrow-down" aria-hidden="true"></i></button></th><th scope="col">Number</th><th scope="col">Customer</th><th scope="col" class="bh-register-money"><?= $isEst?'Amount':'Amount due' ?></th><th scope="col" class="bh-register-actions">Actions</th></tr></thead>
<tbody data-register-body>
<?php foreach($rows as $item):$r=$item['record'];$status=$item['status'];$final=$item['final'];$group=$item['group'];$link=$item['link'];$number=$item['number'];$due=bh_inv_date($today)->diff(bh_inv_date($r['due_on']));$days=(int)$due->format('%r%a');$dueText=$days===0?'Today':($days<0?abs($days).' days ago':'In '.$days.' days'); ?>
<tr data-register-row data-customer="<?= e($r['customer_name']) ?>" data-status="<?= e($status) ?>" data-group="<?= e($group) ?>" data-date="<?= e($r['issue_on']) ?>" data-search="<?= e($number.' '.$r['customer_name']) ?>">
 <td data-cell="status"><span class="bh-register-status" data-status="<?= e($status) ?>"><?= e($status) ?></span></td>
 <?php if(!$isEst): ?><td data-cell="due" class="<?= $status==='Overdue'?'bh-register-overdue':'' ?>"><?= $final&&$group==='open'?e($dueText):'—' ?></td><?php endif; ?>
 <td data-cell="date"><?= e($r['issue_on']) ?></td>
 <td data-cell="number"><?= $number!==''?e($number):'—' ?></td>
 <td data-cell="customer"><a href="<?= e($link) ?>"><?= e($r['customer_name']) ?></a></td>
 <td data-cell="amount" class="bh-register-money"><strong><?= e($money($item['amount'])) ?></strong><?php if(!$isEst&&!$final): ?><small>Draft total</small><?php endif; ?></td>
 <td data-cell="actions" class="bh-register-actions"><div class="bh-register-action-group">
 <a href="<?= e($link.(!$isEst&&$group==='open'?'#bhPaymentActions':'')) ?>"><?= !$final?'Edit':(!$isEst&&$group==='open'?'Reminder options':'View') ?></a>
 <details class="bh-register-menu"><summary aria-label="More actions for <?= e($number?:$r['customer_name']) ?>"><i class="bi bi-chevron-down" aria-hidden="true"></i></summary><div class="bh-register-menu-content">
 <a href="<?= e($link) ?>"><i class="bi bi-eye"></i> <?= $final?'View':'Edit draft' ?></a>
 <?php if($final): $export='business-invoice-export.php?'.http_build_query(($isEst?['type'=>'estimate']:[])+['workspace'=>$wid,'id'=>$final,'format'=>'pdf']); ?><a href="<?= e($export) ?>"><i class="bi bi-file-earmark-pdf"></i> Export PDF</a><a href="<?= e(str_replace('format=pdf','format=png',$export)) ?>"><i class="bi bi-image"></i> Export image</a>
 <?php if(!$isEst): ?><form method="post" action="<?= e($link) ?>"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="form_action" value="duplicate"><input type="hidden" name="issued_id" value="<?= $final ?>"><button type="submit"><i class="bi bi-copy"></i> Duplicate</button></form><?php endif; endif; ?>
 </div></details></div></td>
</tr>
<?php endforeach; ?>
</tbody></table>
<p class="bh-register-empty" data-register-empty <?= $rows?'hidden':'' ?>><?= $rows?'No matching records.':($isEst?'No estimates yet. Create your first estimate.':'No invoices yet. Create your first invoice.') ?></p>
</div>
<p class="bh-register-count" data-register-count aria-live="polite"><?= count($rows) ?> records</p>
</section>
