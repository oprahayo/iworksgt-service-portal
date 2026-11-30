<?php
require_once __DIR__.'/partials/admin-media-picker.php';
$editingPost=is_array($editBlogPost??null)?$editBlogPost:null;
$formPost=$editingPost??['id'=>0,'title'=>'','slug'=>'','tag'=>'','excerpt'=>'','body_html'=>'','status'=>'draft','featured_image_id'=>0];
$editorMode=$editingPost!==null||($blogAction??'')==='new';
$blogReturnUrl=url('blog',$editingPost?['action'=>'edit','id'=>(int)$formPost['id']]:['action'=>'new']);
$blogPosts=is_array($blogPosts??null)?$blogPosts:[];
$mediaAssets=is_array($mediaAssets??null)?$mediaAssets:[];
?>
<div class="iw-insights-admin">
<?php if(!($blogSchemaReady??true)): ?>
<header class="iw-insight-head"><h1>Insights</h1></header>
<div class="alert alert-warning">Insights database not installed. The <code>blog_posts</code> table is missing. <?php if(has_role(['admin'])): ?><a href="<?= e(url('system_health')) ?>">Open System Health</a><?php else: ?>Contact your administrator.<?php endif; ?></div>
<?php elseif(!$editorMode): ?>
<header class="iw-insight-head"><div><h1>Insights</h1><p><?= $isAdminBlog?'Manage all articles.':'Write and manage your articles.' ?></p></div><div class="iw-insight-actions"><a class="btn btn-outline-secondary" href="<?= e(public_url('blog')) ?>" target="_blank" rel="noopener"><i class="bi bi-box-arrow-up-right"></i> View website</a><a class="btn btn-primary" href="<?= e(url('blog',['action'=>'new'])) ?>"><i class="bi bi-plus-lg"></i> Add new</a></div></header>
<div class="iw-insight-list-tools"><div class="iw-insight-filters" aria-label="Filter articles">
<?php $publishedCount=count(array_filter($blogPosts,static fn($p)=>($p['status']??'')==='published')); foreach(['all'=>'All ('.count($blogPosts).')','published'=>'Published ('.$publishedCount.')','draft'=>'Drafts ('.(count($blogPosts)-$publishedCount).')'] as $status=>$label): ?><button type="button" class="btn btn-sm btn-outline-secondary" data-post-filter="<?= e($status) ?>" aria-pressed="<?= $status==='all'?'true':'false' ?>"><?= e($label) ?></button><?php endforeach; ?>
</div><input type="search" class="form-control" id="iwInsightSearch" placeholder="Search articles" aria-label="Search articles"></div>
<div class="iw-insight-list" id="iwInsightList"><div class="iw-insight-list-head"><span>Title</span><span>Status</span><span>Last updated</span><span>Actions</span></div>
<?php foreach($blogPosts as $post): $published=($post['status']??'')==='published';$editUrl=url('blog',['action'=>'edit','id'=>(int)$post['id']]); ?>
<article class="iw-insight-row" data-post-row data-status="<?= $published?'published':'draft' ?>" data-search="<?= e((string)($post['title']??'').' '.(string)($post['tag']??'').' '.(string)($post['author_name']??'')) ?>">
<div class="iw-insight-identity"><?php if(!empty($post['featured_image']['url'])): ?><img src="<?= e((string)$post['featured_image']['url']) ?>" alt="" loading="lazy"><?php else: ?><span><i class="bi bi-file-earmark-text"></i></span><?php endif; ?><div><a href="<?= e($editUrl) ?>"><?= e((string)($post['title']??'Untitled')) ?></a><small><?= e(implode(' · ',array_filter([(string)($post['author_name']??''),(string)($post['tag']??'')]))) ?></small></div></div>
<div class="iw-insight-status" data-published="<?= $published?'1':'0' ?>"><?= $published?'Published':'Draft' ?></div><small class="iw-insight-date"><?= e(substr((string)($post['updated_at']??$post['created_at']??''),0,10)) ?></small>
<div class="iw-insight-row-actions"><a class="btn btn-sm btn-outline-primary" href="<?= e($editUrl) ?>">Edit</a><details class="iw-insight-more"><summary aria-label="More article actions"><i class="bi bi-three-dots"></i></summary><div>
<?php if($published): ?><a class="btn btn-sm btn-outline-secondary" href="<?= e((string)($post['url']??public_url('blog'))) ?>" target="_blank" rel="noopener">View article</a><?php endif; ?>
<form method="post" action="<?= e(url('blog')) ?>" onsubmit="return confirm('Delete this insight permanently?');"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="form_action" value="delete_blog_post"><input type="hidden" name="post_id" value="<?= (int)$post['id'] ?>"><button class="btn btn-sm btn-outline-danger" type="submit">Delete</button></form></div></details></div>
</article>
<?php endforeach; ?><p id="iwInsightEmpty" <?= $blogPosts?'hidden':'' ?> class="iw-insight-empty">No articles found.</p></div>
<script>
(function(){const search=document.getElementById('iwInsightSearch'),rows=[...document.querySelectorAll('[data-post-row]')],filters=[...document.querySelectorAll('[data-post-filter]')];let status='all';function update(){let n=0;rows.forEach(row=>{row.hidden=!(status==='all'||row.dataset.status===status)||!row.dataset.search.toLowerCase().includes(search.value.trim().toLowerCase());if(!row.hidden)n++;});document.getElementById('iwInsightEmpty').hidden=n!==0;}search.addEventListener('input',update);filters.forEach(b=>b.addEventListener('click',()=>{status=b.dataset.postFilter;filters.forEach(x=>x.setAttribute('aria-pressed',String(x===b)));update();}));document.addEventListener('click',e=>document.querySelectorAll('.iw-insight-more[open]').forEach(x=>{if(!x.contains(e.target))x.open=false;}));})();
</script>
<?php else: ?>
<header class="iw-insight-head"><div><a class="iw-insight-back" href="<?= e(url('blog')) ?>"><i class="bi bi-arrow-left"></i> All insights</a><h1><?= $editingPost?'Edit insight':'New insight' ?></h1></div><div class="iw-insight-actions"><button type="button" class="btn btn-outline-secondary" data-iw-blog-preview-toggle><i class="bi bi-eye"></i> Preview</button></div></header>
<form id="iwInsightForm" method="post" action="<?= e(url('blog')) ?>" enctype="multipart/form-data">
<input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="form_action" value="save_blog_post"><input type="hidden" name="post_id" value="<?= (int)$formPost['id'] ?>"><input type="hidden" name="status" id="iwInsightStatus" value="<?= e((string)$formPost['status']) ?>">
<div class="iw-insight-editor-layout"><section class="iw-insight-writing">
<label for="iwInsightTitle" class="visually-hidden">Article title</label><input id="iwInsightTitle" class="iw-insight-title" name="title" value="<?= e((string)$formPost['title']) ?>" placeholder="Add title" required>
<div class="iw-insight-editor">
<div class="iw-insight-editor-tools" role="toolbar" aria-label="Article formatting"><select id="iwInsightFormat" aria-label="Paragraph style"><option value="p">Paragraph</option><option value="h3">Heading</option><option value="h4">Subheading</option><option value="blockquote">Quote</option></select>
<button type="button" data-edit-command="bold" aria-label="Bold" title="Bold"><strong>B</strong></button><button type="button" data-edit-command="italic" aria-label="Italic" title="Italic"><em>I</em></button><button type="button" data-edit-command="insertUnorderedList" aria-label="Bulleted list" title="Bulleted list"><i class="bi bi-list-ul"></i></button><button type="button" data-edit-command="insertOrderedList" aria-label="Numbered list" title="Numbered list"><i class="bi bi-list-ol"></i></button><button type="button" data-iw-blog-link aria-label="Insert link" title="Insert link"><i class="bi bi-link-45deg"></i></button><button type="button" data-edit-command="undo" aria-label="Undo" title="Undo"><i class="bi bi-arrow-counterclockwise"></i></button><button type="button" id="iwInsightSource">HTML</button></div>
<div id="iwInsightVisual" class="iw-insight-visual" contenteditable="true" role="textbox" aria-multiline="true" aria-label="Article content" data-placeholder="Start writing your insight..." hidden></div>
<textarea id="iwBlogEditor" name="body_html" class="form-control" rows="16" placeholder="Start writing your insight..." required><?= e((string)$formPost['body_html']) ?></textarea>
<p class="iw-insight-wordcount" id="iwInsightWords" aria-live="polite"></p>
</div></section>
<aside class="iw-insight-settings">
<section class="iw-insight-panel"><h2>Publish</h2><p class="iw-insight-current">Status: <?= ($formPost['status']??'')==='published'?'Published':'Draft' ?></p>
<div class="iw-insight-publish-actions"><button class="btn btn-outline-secondary" type="submit" data-post-status="draft"><?= ($formPost['status']??'')==='published'?'Move to draft':'Save draft' ?></button><button class="btn btn-primary" type="submit" data-post-status="published"><?= ($formPost['status']??'')==='published'?'Update':'Publish' ?></button></div>
<?php if(($formPost['status']??'')==='published'): ?><a href="<?= e((string)($formPost['url']??public_url('blog'))) ?>" target="_blank" rel="noopener" class="small">View published article</a><?php endif; ?></section>
<details class="iw-insight-panel" open><summary>Featured image <i class="bi bi-chevron-down"></i></summary><div class="iw-insight-panel-body"><?php render_admin_media_picker($mediaAssets,'featured_image_id',(int)$formPost['featured_image_id'],'No featured image selected.','Choose image'); ?><small>Landscape image, recommended 1200 × 630 px.</small></div></details>
<details class="iw-insight-panel"><summary>Article settings <i class="bi bi-chevron-down"></i></summary><div class="iw-insight-panel-body"><label for="iwInsightTag">Tag</label><input id="iwInsightTag" class="form-control" name="tag" value="<?= e((string)$formPost['tag']) ?>" placeholder="Business setup"><label for="iwInsightSlug">Permalink slug</label><input id="iwInsightSlug" class="form-control" name="slug" value="<?= e((string)$formPost['slug']) ?>" placeholder="Generated from title"><label for="iwInsightExcerpt">Excerpt</label><textarea id="iwInsightExcerpt" class="form-control" name="excerpt" rows="3" placeholder="Optional short summary"><?= e((string)$formPost['excerpt']) ?></textarea></div></details>
</aside></div>
</form>
<dialog class="iw-insight-preview-dialog" id="iwInsightPreview" aria-labelledby="iwInsightPreviewTitle"><header><h2 id="iwInsightPreviewTitle">Article preview</h2><button type="button" class="btn btn-outline-secondary btn-sm" data-preview-close aria-label="Close preview"><i class="bi bi-x-lg"></i></button></header><iframe data-iw-blog-preview sandbox="" title="Article preview"></iframe></dialog>
<?php render_admin_media_modal($mediaAssets,['return_to'=>$blogReturnUrl,'upload_action'=>url('blog')]); ?>
<script>
(function(){
const form=document.getElementById('iwInsightForm'),source=document.getElementById('iwBlogEditor'),visual=document.getElementById('iwInsightVisual'),title=document.getElementById('iwInsightTitle'),status=document.getElementById('iwInsightStatus'),dialog=document.getElementById('iwInsightPreview'),words=document.getElementById('iwInsightWords');
let sourceMode=false,range=null;
function safeHtml(value){const template=document.createElement('template');template.innerHTML=value;const clean=document.createElement('div');const allowed=new Set(['P','BR','STRONG','B','EM','I','U','UL','OL','LI','A','H3','H4','BLOCKQUOTE','CODE','DIV','H2']);const blocked=new Set(['SCRIPT','STYLE','IFRAME','OBJECT','EMBED','SVG','MATH','TEMPLATE','IMG','LINK','META']);
function walk(node,parent){if(node.nodeType===3){parent.append(document.createTextNode(node.textContent));return;}if(node.nodeType!==1||blocked.has(node.tagName))return;let dest=parent;if(allowed.has(node.tagName)){const tag=node.tagName==='DIV'?'p':node.tagName==='H2'?'h3':node.tagName.toLowerCase();dest=document.createElement(tag);if(tag==='a'){try{const u=new URL(node.getAttribute('href')||'',location.origin);if(['http:','https:'].includes(u.protocol))dest.setAttribute('href',u.href);}catch(e){}}parent.append(dest);}node.childNodes.forEach(child=>walk(child,dest));}template.content.childNodes.forEach(n=>walk(n,clean));return clean.innerHTML;}
function update(){if(!sourceMode)source.value=safeHtml(visual.innerHTML);const t=document.createElement('template');t.innerHTML=safeHtml(source.value);words.textContent=(t.content.textContent.trim().match(/\S+/g)||[]).length+' words';}
visual.innerHTML=safeHtml(source.value);visual.hidden=false;source.hidden=true;source.required=false;visual.addEventListener('input',update);source.addEventListener('input',update);
document.addEventListener('selectionchange',()=>{const s=window.getSelection();if(s.rangeCount&&visual.contains(s.anchorNode)&&visual.contains(s.focusNode))range=s.getRangeAt(0).cloneRange();});
function command(cmd,value=null){if(sourceMode)return;visual.focus();if(range){const s=window.getSelection();s.removeAllRanges();s.addRange(range);}document.execCommand(cmd,false,value);update();}
document.querySelectorAll('[data-edit-command]').forEach(b=>{b.addEventListener('mousedown',e=>e.preventDefault());b.addEventListener('click',()=>command(b.dataset.editCommand));});
document.getElementById('iwInsightFormat').addEventListener('change',e=>command('formatBlock',e.target.value));
document.querySelector('[data-iw-blog-link]').addEventListener('click',()=>{const href=prompt('Enter the link URL (https://)');if(!href)return;try{const u=new URL(href);if(!['http:','https:'].includes(u.protocol))throw Error();command('createLink',u.href);}catch(e){alert('Enter a valid website URL.');}});
visual.addEventListener('paste',e=>{e.preventDefault();document.execCommand('insertText',false,e.clipboardData.getData('text/plain'));update();});
visual.addEventListener('drop',e=>e.preventDefault());
document.getElementById('iwInsightSource').addEventListener('click',e=>{update();sourceMode=!sourceMode;if(!sourceMode){visual.innerHTML=safeHtml(source.value);range=null;}visual.hidden=sourceMode;source.hidden=!sourceMode;e.target.textContent=sourceMode?'Visual':'HTML';document.querySelectorAll('[data-edit-command],#iwInsightFormat,[data-iw-blog-link]').forEach(b=>b.disabled=sourceMode);update();});
document.querySelectorAll('[data-post-status]').forEach(b=>b.addEventListener('click',()=>{status.value=b.dataset.postStatus;}));
form.addEventListener('submit',e=>{update();source.value=safeHtml(source.value);const t=document.createElement('template');t.innerHTML=source.value;if(!t.content.textContent.trim()){e.preventDefault();alert('Write some article content before saving.');(sourceMode?source:visual).focus();}});
document.querySelector('[data-iw-blog-preview-toggle]').addEventListener('click',()=>{update();const h=document.createElement('h1');h.textContent=title.value||'Untitled';dialog.querySelector('iframe').srcdoc='<!doctype html><meta charset="utf-8"><meta http-equiv="Content-Security-Policy" content="default-src \x27none\x27; style-src \x27unsafe-inline\x27"><style>body{font:17px/1.8 system-ui;color:#24313e;max-width:720px;margin:auto;padding:28px}h1,h3,h4{line-height:1.3}a{color:#d65d13}</style>'+h.outerHTML+safeHtml(source.value);dialog.showModal();});dialog.querySelector('[data-preview-close]').addEventListener('click',()=>dialog.close());dialog.addEventListener('click',e=>{if(e.target===dialog)dialog.close();});update();
})();
</script>
<?php endif; ?>
</div>
