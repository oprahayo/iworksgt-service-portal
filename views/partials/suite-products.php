<?php
/** Shared product catalogue: Home and the launcher use the same destinations. */
$iwSuiteApps=[
 ['hub','Business Hub','business-hub.php','building','#4367CD',true],
 ['invoice','Invoice','business-invoicing.php','invoice','#EA692B',true],
 ['new','Services',url('dashboard',['section'=>'services']),'shop','#169D91',true],
 ['services','My orders',url('applications'),'folder','#D88928',false],
 ['billing','iWorks billing',url('invoices'),'wallet','#416C9E',false],
 ['profile','Profile',url('profile'),'profile','#64748B',false],
 ['support','Support',url('support'),'help','#168D9C',false],
];
$iwSuiteProductKeys=['hub','invoice','new'];
$iwSuiteIcons=[
 'building'=>'<path d="M5 21V7l10-4v18M15 10h4v11M3 21h19M8 9v1m0 3v1m0 3v1m4-10v1m0 3v1m0 3v1"/>',
 'invoice'=>'<path d="M6 3h12v18l-3-2-3 2-3-2-3 2zM9 8h6m-6 4h6m-6 4h3"/>',
 'folder'=>'<path d="M3 7a2 2 0 0 1 2-2h5l2 3h7a2 2 0 0 1 2 2v9H3zM3 11h18"/>',
 'people'=>'<circle cx="9" cy="8" r="3"/><path d="M3 20v-3a6 6 0 0 1 12 0v3M16 5a3 3 0 0 1 0 6m2 3a5 5 0 0 1 3 5"/>',
 'box'=>'<path d="m12 3 9 5-9 5-9-5zM3 8v9l9 5 9-5V8m-9 5v9M7 5l9 5"/>',
 'chart'=>'<rect x="4" y="3" width="16" height="18" rx="2"/><path d="M8 16v-3m4 3V9m4 7V6M7 18h10"/>',
 'estimate'=>'<rect x="5" y="3" width="14" height="18" rx="2"/><path d="M8 7h8m-8 4h8m-8 4h3m3 2 1 1 3-3"/>',
 'calendar'=>'<rect x="3" y="5" width="18" height="16" rx="3"/><path d="M7 3v4m10-4v4M3 10h18m-12 5 2 2 4-4"/>',
 'palette'=>'<path d="M12 3a9 9 0 1 0 0 18h2a2 2 0 0 0 1-4c-1-1 0-3 2-3h2c5-5-1-11-7-11Z"/><circle cx="7" cy="10" r=".8"/><circle cx="11" cy="7" r=".8"/><circle cx="16" cy="8" r=".8"/>',
 'plus'=>'<rect x="4" y="4" width="16" height="16" rx="4"/><path d="M12 8v8m-4-4h8"/>',
 'wallet'=>'<rect x="3" y="6" width="18" height="14" rx="3"/><path d="m5 6 12-3v3m4 5h-6a2 2 0 0 0 0 4h6m-5-2h.01"/>',
 'help'=>'<path d="M4 13v-2a8 8 0 0 1 16 0v2m-4 7h-4"/><rect x="3" y="11" width="4" height="7" rx="2"/><rect x="17" y="11" width="4" height="7" rx="2"/>',
 'rocket'=>'<path d="M9 15 5 19l1-5 3-3m6 4 4-4c2-3 2-6 2-8-3 0-6 0-9 3l-4 5 5 5m2-1-3 5-2-4M5 20l-2 2"/><circle cx="16" cy="8" r="2"/>',
 'repeat'=>'<path d="M20 7H7a4 4 0 0 0-4 4m13-8 4 4-4 4M4 17h13a4 4 0 0 0 4-4m-13 8-4-4 4-4"/>'
];
$iwSuiteIcons['shop']='<path d="M4 10v11h16V10M3 10l2-6h14l2 6M3 10a3 3 0 0 0 6 0 3 3 0 0 0 6 0 3 3 0 0 0 6 0M9 21v-6h6v6"/>';
$iwSuiteIcons['profile']='<circle cx="12" cy="8" r="3.5"/><path d="M5 21v-2a7 7 0 0 1 14 0v2"/>';
// Original vector product marks: layered, distinct silhouettes, no external assets.
$iwProductArt=[
 'hub'=>'<rect x="3" y="7" width="12" height="14" rx="2" fill="#CBD9FF"/><rect x="9" y="3" width="12" height="18" rx="2" fill="#fff"/><path d="M12 7h2m3 0h1m-6 4h2m3 0h1m-6 4h2m3 0h1" stroke="#4367CD" stroke-width="1.5" stroke-linecap="round"/><path d="M14 21v-3h3v3" fill="#4367CD"/>',
 'invoice'=>'<path d="M4 6a2 2 0 0 1 2-2h10v15H4z" fill="#FFC7A6"/><path d="M8 3h12v18l-3-1.6-3 1.6-3-1.6L8 21z" fill="#fff"/><path d="M11 7h6m-6 4h6m-6 4h3" stroke="#C65312" stroke-width="1.5" stroke-linecap="round"/><circle cx="19" cy="17" r="4" fill="#A53E09"/><path d="m17.3 17 1.1 1.1 2.2-2.2" stroke="#fff" stroke-width="1.2" fill="none" stroke-linecap="round" stroke-linejoin="round"/>',
 'new'=>'<path d="M4 9h16v12H4z" fill="#C5F1E8"/><path d="M3 9 5 4h14l2 5v2a3 3 0 0 1-6 0 3 3 0 0 1-6 0 3 3 0 0 1-6 0z" fill="#fff"/><rect x="7" y="15" width="4" height="6" rx=".7" fill="#0C746D"/><rect x="13" y="15" width="4" height="3" rx=".7" fill="#169D91"/>'
];
