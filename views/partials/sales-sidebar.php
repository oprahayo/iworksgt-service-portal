<?php
$iwSalesPage=isset($pilot,$tab)&&function_exists('bh_inv_link');
$iwSalesTab=$iwSalesPage?match($tab){'editor','review','issued'=>'invoices','estimate_editor','estimate_review','estimate_final'=>'estimates',default=>$tab}:'';
$iwSalesItems=['estimates'=>'Estimates','invoices'=>'Invoices','recurring'=>'Recurring invoices','statements'=>'Customer statements','customers'=>'Customers','items'=>'Products & services','branding'=>'Branding & defaults','reminders'=>'Reminders'];
?>
<details class="iw-sales-nav" <?= $iwSalesPage?'open':'' ?>>
 <summary><i class="bi bi-credit-card" aria-hidden="true"></i><span>Sales &amp; Payments</span><i class="bi bi-chevron-down" aria-hidden="true"></i></summary>
 <?php foreach($iwSalesItems as $iwKey=>$iwLabel):$iwHref='business-invoicing.php?'.http_build_query(['tab'=>$iwKey]+($iwSalesPage&&!empty($wid)?['workspace'=>(int)$wid]:[])); ?>
 <a href="<?= e($iwHref) ?>" class="<?= $iwSalesTab===$iwKey?'active':'' ?>" <?= $iwSalesTab===$iwKey?'aria-current="page"':'' ?>><?= e($iwLabel) ?></a>
 <?php endforeach; ?>
</details>
