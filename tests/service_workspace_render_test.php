<?php
declare(strict_types=1);
// Synthetic view fixtures only. Never read a configured site's database.
if (PHP_SAPI !== 'cli' || is_file(__DIR__.'/../app/config.php')) exit(2);
require __DIR__.'/../app/bootstrap.php';
set_error_handler(static function(int $level,string $message,string $file,int $line):never {
    throw new ErrorException($message,0,$level,$file,$line);
});
$GLOBALS['__current_user_cache']=['id'=>1,'role'=>'admin','full_name'=>'Demo Administrator','country'=>'Nigeria','email'=>'admin@example.invalid'];
$__settings_cache=['service_usd_scuml-document-support'=>'99','trademark_price_ngn_per_class'=>'60000'];
$user=current_user();
$service=['id'=>5,'slug'=>'scuml-document-support','name'=>'SCUML Registration Support','price'=>60000,
    'currency'=>'NGN','description'=>'Document review and filing support.','short_description'=>'Prepare and track your registration.',
    'category'=>'compliance','is_active'=>1,'is_public'=>1,'is_featured'=>0,'commission_percent'=>0,'tax_percent'=>0];
$job=['id'=>7,'job_code'=>'JOB-DEMO-007','title'=>'SCUML registration','service_name'=>$service['name'],
    'client_id'=>3,'client_name'=>'Demo Customer','agent_id'=>2,'agent_name'=>'Demo Staff','managed_by_admin_id'=>null,'managed_by_admin_name'=>null,
    'description'=>"Business name: Example Trading\nContact email: customer@example.invalid\nRequirements submitted before payment.",
    'status'=>'in_progress','payment_status'=>'paid','amount'=>60000,'currency'=>'NGN','commission_percent'=>0,'commission_amount'=>0,
    'created_at'=>'2026-11-30 09:00:00','updated_at'=>'2026-11-30 10:00:00'];
$comments=[['id'=>1,'comment_type'=>'system','comment'=>'[Service update: review] Application under review',
    'full_name'=>'Demo Staff','role'=>'agent','created_at'=>'2026-11-30 10:00:00']];
$files=[['id'=>4,'file_name'=>'Reviewed-documents-with-a-very-long-original-filename-which-must-wrap-on-mobile-without-horizontal-scrolling.pdf','user_id'=>2,'uploader_role'=>'agent','full_name'=>'Demo Staff','created_at'=>'2026-11-30 10:00:00']];
$agentOptions=[['id'=>2,'full_name'=>'Demo Staff']];
$logs=[];$invoice=null;$cacLinked=null;$intakeSubmissions=[];$clientOrderReview=null;
$stats=['clients'=>12,'agents'=>2,'jobs_open'=>4];$dashboardOrders=[$job];$transactionOverview=['activity'=>[['day'=>'2026-11-30','total'=>2]]];$agentSummary=null;$blockingAnnouncement=null;
$services=[$service,array_replace($service,['id'=>8,'slug'=>'website-design','name'=>'Website design','is_active'=>0,'is_public'=>0])];$serviceFormMode=false;$editService=null;$mediaAssets=[];$cacUnifiedCompany=['id'=>6,'price'=>75000,'currency'=>'NGN'];
$render=static function(string $view,array $vars):string {extract($vars);ob_start();try{require __DIR__.'/../views/'.$view;return (string)ob_get_clean();}catch(Throwable $e){ob_end_clean();throw $e;}};
$html=[];
$html['dashboard']=$render('dashboard.php',get_defined_vars());
$html['job']=$render('job.php',get_defined_vars());
$originalJob=$job;$job=array_replace($job,['status'=>'delivered','delivered_at'=>'2026-11-30 10:00:00']);$html['job-delivered']=$render('job.php',get_defined_vars());$job=$originalJob;
$trademarkSubmitted=['id'=>8,'data'=>['mark_name'=>'Example Brand','owner_email'=>'trademark-owner@example.invalid','owner_address'=>'Registered owner address','classes'=>[9,35]],'logo_filename'=>'fixture.png'];
$trademarkJobHtml=$render('job.php',get_defined_vars());
$trademarkSubmitted=null;
$mediaAssets=[['id'=>11,'url'=>'data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7','label'=>'Sample logo','mime'=>'image/gif','size_bytes'=>40,'width'=>1,'height'=>1,'created_at'=>'2026-11-30'],['id'=>12,'url'=>'data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7','label'=>'Sample banner','mime'=>'image/gif','size_bytes'=>40,'width'=>1,'height'=>1,'created_at'=>'2026-11-30']];
$html['media']=$render('media-library.php',get_defined_vars());
$blogSchemaReady=true;$isAdminBlog=true;$blogAction='';$editBlogPost=null;
$blogPosts=[['id'=>21,'title'=>'Sample insight','status'=>'draft','tag'=>'Business','author_name'=>'Demo Administrator','updated_at'=>'2026-11-30'],['id'=>22,'title'=>'Published insight','status'=>'published','url'=>'/insights/example','updated_at'=>'2026-11-30']];
$html['insights']=$render('blog.php',get_defined_vars());
$blogAction='new';$html['insight-editor']=$render('blog.php',get_defined_vars());
$isAdminBlog=false;$GLOBALS['__current_user_cache']=['id'=>4,'role'=>'author','full_name'=>'Demo Author','email'=>'author@example.invalid'];
$html['author-editor']=$render('blog.php',get_defined_vars());
$GLOBALS['__current_user_cache']=['id'=>1,'role'=>'admin','full_name'=>'Demo Administrator','email'=>'admin@example.invalid'];$isAdminBlog=true;
$layout=[];$publicTrackResult=null;$html['tracking']=$render('public-track-clean.php',get_defined_vars());
$html['business-launch']=$render('public-business-launch.php',get_defined_vars());
$html['services']=$render('services.php',get_defined_vars());
$serviceFormMode=true;$editService=$service;
$html['service-edit']=$render('services.php',get_defined_vars());
$editService=array_replace($service,['id'=>6,'slug'=>'company-registration','name'=>'Company Registration']);
$html['registration-edit']=$render('services.php',get_defined_vars());
$editService=array_replace($service,['id'=>9,'slug'=>'trademark','name'=>'Trademark']);$html['trademark-edit']=$render('services.php',get_defined_vars());
$GLOBALS['__current_user_cache']=['id'=>3,'role'=>'client','full_name'=>'Demo Customer','country'=>'Nigeria','email'=>'customer@example.invalid'];
$trademarkApplication=null;$trademarkData=['classes'=>[9,35]];$trademarkStage='details';$trademarkPricingError='';
$trademarkQuote=trademark_market_quote([9,35],'NGN',1600);$trademarkUnit=$trademarkQuote['unit_price'];$trademarkFxRate=1600;
$html['trademark']=$render('client-trademark.php',get_defined_vars());
function workspace_assert(bool $condition,string $message):void{if(!$condition)throw new RuntimeException($message);}
workspace_assert(str_contains($html['media'],'id="iwMediaDetails"')&&str_contains($html['media'],'name="media_files[]"')&&str_contains($html['media'],'value="delete_media"'),'Media library retains authorized upload and detail actions.');
workspace_assert(!str_contains($html['insights'],'name="body_html"')&&str_contains($html['insight-editor'],'name="body_html"')&&str_contains($html['author-editor'],'data-media-open'),'List and editor are separate and author has a media picker.');
workspace_assert(str_contains($html['job-delivered'],'Mark completed and close')&&str_contains($html['job-delivered'],'Request customer review')&&str_contains($html['job-delivered'],'Work completed'),'Already delivered paid jobs expose completion and feedback actions.');
workspace_assert(str_contains($html['job'],'class="iw-job-documents"')&&str_contains($html['job'],'data-file-preview'),'Job files render as a responsive list with the existing preview links.');
workspace_assert(role_label('agent')==='Staff','Stored role must be presented as Staff.');
workspace_assert(str_contains($html['dashboard'],'Recent paid orders')&&!str_contains($html['dashboard'],'Manage iWorks'),'Dashboard must prioritise service work.');
workspace_assert(str_contains($html['services'],'id="iwServiceSearch"')&&str_contains($html['services'],'data-iw-service'),'Catalogue has searchable compact service rows.');
workspace_assert(str_contains($html['service-edit'],'name="description"')&&str_contains($html['service-edit'],'name="is_public"')&&str_contains($html['service-edit'],'name="featured_image_id"'),'Editing retains content, publication, and image fields.');
workspace_assert(str_contains($html['trademark-edit'],'name="trademark_price_ngn_per_class"'),'Trademark retains dedicated pricing.');
workspace_assert(!str_contains($html['services'],'name="cac_business_base_ngn"'),'Catalogue must not open unrelated pricing forms.');
workspace_assert(str_contains($html['service-edit'],'name="usd_price"')&&str_contains($html['service-edit'],'value="99"'),'Standard service editor must show its independent USD tariff.');
workspace_assert(str_contains($html['registration-edit'],'name="cac_diaspora_office_usd"'),'Office USD add-on belongs with the registration service.');
workspace_assert(str_contains($html['job'],'customer@example.invalid')&&str_contains($html['job'],'value="service_progress"'),'Submitted data and general progress updates must remain available.');
workspace_assert(str_contains($trademarkJobHtml,'trademark-owner@example.invalid')&&str_contains($trademarkJobHtml,'Registered owner address')&&str_contains($trademarkJobHtml,'View submitted trademark artwork'),'Staff see original submitted trademark details and artwork.');
workspace_assert(str_contains($html['trademark'],'NGN 60,000.00')&&!str_contains($html['trademark'],'<select id="tmCurrency"'),'Trademark uses a fixed domestic price and locked currency.');
if(($argv[1]??'')==='--visual'){
    $out=__DIR__.'/../test-results/services';if(!is_dir($out))mkdir($out,0700,true);
    foreach($html as $name=>$body){
        $head='<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><link rel="stylesheet" href="bootstrap.css">';
        foreach(['app','admin-workspace-refresh','job-workspace','cac-registration','client-portal','client-checkout','dashboard-transactions','service-admin','media-admin','insights-admin','public-inner-clean','tracking-form','portal-mobile-workspace'] as $sheet){
            $css=__DIR__.'/../assets/css/'.$sheet.'.css';if(is_file($css))$head.='<style>'.file_get_contents($css).'</style>';
        }
        file_put_contents($out.'/'.$name.'.html','<!doctype html><html><head>'.$head.'</head><body class="page-'.$name.'"><main style="max-width:1120px;margin:24px auto;padding:0 16px">'.$body.'</main></body></html>');
    }
}
echo "PASS service dashboard, job, pricing editors and trademark render fixtures.\n";
