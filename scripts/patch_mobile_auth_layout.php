<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit(2);
function iw_auth_layout_patch(string $source,string $kind):string{
    $pairs=json_decode(<<<'PATCH_JSON'
{
  "header": [
    [
      "$currentPage = $_GET['page'] ?? 'dashboard';",
      "// The controller resolves root and pretty-path login without a page query.\n$currentPage = $_GET['page'] ?? 'dashboard';\nif (!$user && isset($page) && is_string($page) && in_array($page,['login','register','forgot_password','otp','reset_password'],true)) {\n    $currentPage = $page;\n}\n$iwGuestAccountPage = !$user && in_array($currentPage,['login','register','forgot_password','otp','reset_password'],true);"
    ],
    [
      "  <?php if (!$user && in_array($currentPage, ['login', 'register', 'forgot_password'], true)): ?>\n    <link href=\"https://fonts.googleapis.com",
      "  <?php if ($iwGuestAccountPage): ?>\n    <link href=\"https://fonts.googleapis.com"
    ],
    [
      "href=\"assets/css/auth-clean.css\"",
      "href=\"/assets/css/auth-clean.css?v=20261128-auth2\""
    ],
    [
      "href=\"assets/css/auth-compact.css?v=20261112c\"",
      "href=\"/assets/css/auth-compact.css?v=20261128-auth2\""
    ],
    [
      "<?= !$user && in_array($currentPage, ['login', 'register', 'forgot_password'], true) ?",
      "<?= $iwGuestAccountPage ?"
    ],
    [
      "</head>\n<body class=",
      "  <?php if ($iwGuestAccountPage): ?>\n  <style id=\"iwGuestAccountLayout\"><?php readfile(__DIR__.'/../../assets/css/auth-standalone.css'); ?></style>\n  <?php endif; ?>\n</head>\n<body class="
    ],
    [
      "<nav class=\"navbar navbar-expand-lg bg-white border-bottom sticky-top\">",
      "<nav class=\"navbar navbar-expand-lg bg-white border-bottom sticky-top<?= $iwGuestAccountPage?' iw-guest-account-nav':'' ?>\">"
    ]
  ],
  "footer": [
    [
      "<footer class=\"site-footer mt-4 py-4 border-top bg-white\">",
      "<footer class=\"site-footer mt-4 py-4 border-top bg-white<?= !empty($iwGuestAccountPage)?' auth-page-footer':'' ?>\">"
    ]
  ]
}
PATCH_JSON
,true,512,JSON_THROW_ON_ERROR);
    if(!isset($pairs[$kind]))throw new InvalidArgumentException('Unknown auth template');
    foreach($pairs[$kind] as [$before,$after]){
        if(substr_count($source,$after)===1)continue;
        if(substr_count($source,$before)!==1||substr_count($source,$after)!==0)throw new RuntimeException('Unrecognised or ambiguous auth template anchor: '.$kind);
        $source=str_replace($before,$after,$source);
    }
    return $source;
}
if(realpath($_SERVER['SCRIPT_FILENAME']??'')===__FILE__){
    if(count($argv)!==4)exit(2);
    try{
        $source=file_get_contents($argv[2]);if($source===false)throw new RuntimeException('Cannot read template');
        $result=iw_auth_layout_patch($source,$argv[1]);
        if(file_put_contents($argv[3],$result)===false)throw new RuntimeException('Cannot write staged template');
    }catch(Throwable $e){fwrite(STDERR,"BLOCK ".$e->getMessage()."\n");exit(3);}
}
