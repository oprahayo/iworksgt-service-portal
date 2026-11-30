<?php
require_once __DIR__.'/partials/admin-media-picker.php';
$mediaAssets=is_array($mediaAssets??null)?$mediaAssets:[];
$assets=admin_media_picker_assets($mediaAssets);
$admin=has_role(['admin']);
?>
<section class="iw-media-library">
 <header class="iw-media-heading"><div><h1>Media Library</h1><p>Upload and manage your website images.</p></div><button type="button" class="btn btn-primary" id="iwMediaAdd"><i class="bi bi-plus-lg"></i> Add new</button></header>
 <form method="post" action="<?= e(url('media')) ?>" enctype="multipart/form-data" class="iw-media-upload" id="iwMediaUpload">
   <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="form_action" value="upload_media"><input type="hidden" name="return_to" value="<?= e(url('media')) ?>">
   <div class="iw-media-drop" data-iw-media-drop><i class="bi bi-cloud-arrow-up"></i><strong>Drop images here</strong><span>or select files from your device</span>
   <label class="btn btn-outline-primary iw-media-choose">Select files<input class="visually-hidden" type="file" name="media_files[]" accept=".jpg,.jpeg,.png,.webp,.gif" multiple></label>
   <small>JPG, PNG, WebP, GIF · Maximum 5 MB each</small></div>
   <p data-iw-upload-status role="status" aria-live="polite" class="small mb-0"></p>
   <noscript><button class="btn btn-primary" type="submit">Upload images</button></noscript>
 </form>
 <div class="iw-media-toolbar"><div class="iw-media-search"><i class="bi bi-search"></i><input type="search" id="iwMediaSearch" class="form-control" placeholder="Search media" aria-label="Search media"></div>
 <button class="btn btn-outline-secondary" type="button" id="iwMediaBulk" aria-pressed="false">Bulk select</button><small id="iwMediaCount" aria-live="polite"></small></div>
 <div id="iwMediaSelection" class="iw-media-selection" hidden><span data-selected-count>0 selected</span><button type="button" class="btn btn-sm btn-outline-secondary" data-copy-selected-urls>Copy URLs</button><button type="button" class="btn btn-sm btn-outline-secondary" data-copy-selected-ids>Copy IDs</button><button type="button" class="btn btn-sm btn-outline-secondary" id="iwMediaCancel">Cancel</button></div>
 <div class="iw-media-grid" id="iwMediaGrid"></div>
 <p class="iw-media-empty" id="iwMediaEmpty" hidden>No matching images.</p>
 <p class="small text-muted mt-3" id="iwMediaFeedback" role="status" aria-live="polite"></p>
 <noscript><p>Enable JavaScript to preview and select media.</p><?php foreach($assets as $asset): ?><p><a href="<?= e($asset['url']) ?>"><?= e($asset['label']) ?></a></p><?php endforeach; ?></noscript>
 <dialog class="iw-media-dialog" id="iwMediaDetails" aria-labelledby="iwMediaDetailTitle">
   <div class="iw-media-dialog-head"><h2 id="iwMediaDetailTitle">Attachment details</h2><div><button class="btn btn-sm btn-outline-secondary" type="button" id="iwMediaPrev" aria-label="Previous image"><i class="bi bi-chevron-left"></i></button><button class="btn btn-sm btn-outline-secondary" type="button" id="iwMediaNext" aria-label="Next image"><i class="bi bi-chevron-right"></i></button><button class="btn btn-sm btn-outline-secondary" type="button" id="iwMediaClose" aria-label="Close preview"><i class="bi bi-x-lg"></i></button></div></div>
   <div class="iw-media-detail-body"><div class="iw-media-preview"><img id="iwMediaImage" alt=""></div><aside>
    <h3 id="iwMediaName"></h3><p id="iwMediaMeta" class="small text-muted"></p>
    <label for="iwMediaUrl">File URL</label><input id="iwMediaUrl" class="form-control" readonly>
    <div class="iw-media-detail-actions"><button class="btn btn-sm btn-outline-secondary" type="button" id="iwMediaCopy">Copy URL</button><button class="btn btn-sm btn-outline-secondary" type="button" id="iwMediaCopyId">Copy ID</button><a class="btn btn-sm btn-outline-secondary" id="iwMediaOpen" target="_blank" rel="noopener">Open original</a></div>
    <?php if($admin): ?>
    <form method="post" action="<?= e(url('media')) ?>" class="iw-media-rename"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="form_action" value="rename_media"><input type="hidden" name="media_id"><input type="hidden" name="return_to" value="<?= e(url('media')) ?>"><label for="iwMediaLabel">Title</label><input id="iwMediaLabel" name="media_label" class="form-control" maxlength="255" required><button class="btn btn-primary btn-sm" type="submit">Save title</button></form>
    <form method="post" action="<?= e(url('media')) ?>" onsubmit="return confirm('Delete this image permanently? Existing pages using it may lose the image.');"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="form_action" value="delete_media"><input type="hidden" name="media_id"><input type="hidden" name="return_to" value="<?= e(url('media')) ?>"><button class="btn btn-sm btn-outline-danger" type="submit">Delete permanently</button></form>
    <?php endif; ?><p id="iwMediaDialogFeedback" role="status" class="small text-muted mt-2"></p>
   </aside></div>
 </dialog>
</section>
<?php render_iw_media_upload_script(); ?>
<script>
(function(){
 const root=document.querySelector('.iw-media-library'),grid=document.getElementById('iwMediaGrid'),search=document.getElementById('iwMediaSearch'),dialog=document.getElementById('iwMediaDetails');
 let assets=<?= json_encode($assets,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_INVALID_UTF8_SUBSTITUTE) ?>,selected=new Set(),bulk=false,current=null,visible=[];
 const byId=id=>document.getElementById(id);
 function render(){
  const q=search.value.trim().toLowerCase();visible=assets.filter(a=>(a.label+' '+a.mime).toLowerCase().includes(q));
  grid.replaceChildren();visible.forEach(a=>{const tile=document.createElement('button');tile.type='button';tile.className='iw-media-tile';tile.dataset.mediaId=a.id;tile.setAttribute('aria-label',a.label);if(bulk)tile.setAttribute('aria-pressed',String(selected.has(a.id)));
  const img=document.createElement('img');img.src=a.url;img.alt=a.label;img.loading='lazy';tile.append(img);const check=document.createElement('span');check.className='iw-media-check';check.textContent=selected.has(a.id)?'✓':'';tile.append(check);
  tile.classList.toggle('is-selected',selected.has(a.id));tile.addEventListener('click',()=>{if(bulk){selected.has(a.id)?selected.delete(a.id):selected.add(a.id);tile.classList.toggle('is-selected',selected.has(a.id));tile.setAttribute('aria-pressed',String(selected.has(a.id)));check.textContent=selected.has(a.id)?'✓':'';sync();}else open(a);});grid.append(tile);});
  byId('iwMediaEmpty').hidden=visible.length!==0;byId('iwMediaCount').textContent=visible.length+' / '+assets.length+' images';sync();
 }
 function sync(){byId('iwMediaSelection').hidden=!bulk;byId('iwMediaBulk').setAttribute('aria-pressed',String(bulk));grid.classList.toggle('is-bulk',bulk);root.querySelector('[data-selected-count]').textContent=selected.size+' selected';root.querySelectorAll('[data-copy-selected-urls],[data-copy-selected-ids]').forEach(b=>b.disabled=!selected.size);}
 function open(a){current=a;byId('iwMediaImage').src=a.url;byId('iwMediaImage').alt=a.label;byId('iwMediaName').textContent=a.label;byId('iwMediaMeta').textContent=[a.mime,a.size_bytes?Math.round(a.size_bytes/1024)+' KB':'',a.width&&a.height?a.width+' × '+a.height+' px':'',a.created_at].filter(Boolean).join(' · ');byId('iwMediaUrl').value=a.url;byId('iwMediaOpen').href=a.url;dialog.querySelectorAll('[name=media_id]').forEach(i=>i.value=a.id);if(byId('iwMediaLabel'))byId('iwMediaLabel').value=a.label;byId('iwMediaDialogFeedback').textContent='';const i=visible.findIndex(x=>x.id===a.id);byId('iwMediaPrev').disabled=i<=0;byId('iwMediaNext').disabled=i>=visible.length-1;if(!dialog.open)dialog.showModal();}
 function move(step){const i=visible.findIndex(x=>x.id===current?.id);if(visible[i+step])open(visible[i+step]);}
 async function copy(text,target){try{await navigator.clipboard.writeText(text);target.textContent='Copied to clipboard.';}catch(e){target.textContent='Copy unavailable. Select the file URL manually.';}}
 byId('iwMediaCopy').onclick=()=>copy(current.url,byId('iwMediaDialogFeedback'));byId('iwMediaCopyId').onclick=()=>copy(String(current.id),byId('iwMediaDialogFeedback'));
 root.querySelector('[data-copy-selected-urls]').onclick=()=>copy(assets.filter(a=>selected.has(a.id)).map(a=>a.url).join('\n'),byId('iwMediaFeedback'));
 root.querySelector('[data-copy-selected-ids]').onclick=()=>copy([...selected].join('\n'),byId('iwMediaFeedback'));
 byId('iwMediaBulk').onclick=()=>{bulk=!bulk;selected.clear();render();};byId('iwMediaCancel').onclick=()=>{bulk=false;selected.clear();render();};
 byId('iwMediaPrev').onclick=()=>move(-1);byId('iwMediaNext').onclick=()=>move(1);byId('iwMediaClose').onclick=()=>dialog.close();dialog.addEventListener('click',e=>{if(e.target===dialog)dialog.close();});
 search.addEventListener('input',render);
 const upload=byId('iwMediaUpload');upload.hidden=true;byId('iwMediaAdd').onclick=()=>{upload.hidden=!upload.hidden;if(!upload.hidden)upload.querySelector('[type=file]').focus();};
 window.IwMediaUpload.bind(upload,newAssets=>{assets=[...newAssets,...assets.filter(a=>!newAssets.some(n=>n.id===a.id))];search.value='';render();});render();
})();
</script>
