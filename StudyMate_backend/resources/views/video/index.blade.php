@extends('layouts.app')
@section('title', __('videos.title'))
@section('content')
<div class="d-flex justify-content-between align-items-center mb-4 gap-3">
    <div><div class="text-muted small">{{ __('videos.description') }}</div><h4 class="mb-0 fw-semibold">{{ __('videos.title') }}</h4></div>
    <button type="button" class="btn btn-warning" data-bs-toggle="modal" data-bs-target="#videoModal" id="videoCreateBtn"><i class="fa fa-plus me-2"></i>{{ __('videos.add') }}</button>
</div>
@if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

<form method="GET" class="admin-filter-bar card border-0 shadow-sm rounded-4 p-3 mb-4">
    <div class="row g-2 align-items-end">
        <div class="col-12 col-md-6"><label class="form-label">{{ __('videos.search_label') }}</label><input class="form-control" name="search" value="{{ request('search') }}" placeholder="{{ __('videos.search_placeholder') }}"></div>
        <div class="col-6 col-md-2"><label class="form-label">{{ __('videos.level') }}</label><select class="form-select" name="jenjang"><option value="">{{ __('common.all') }}</option>@foreach($levels as $level)<option value="{{ $level }}" @selected(request('jenjang') === $level)>{{ in_array($level, ['Universitas', 'Kuliah'], true) ? __('tutoring.college') : $level }}</option>@endforeach</select></div>
        <div class="col-6 col-md-2"><label class="form-label">{{ __('common.status') }}</label><select class="form-select" name="status"><option value="">{{ __('common.all') }}</option><option value="published" @selected(request('status') === 'published')>{{ __('common.published') }}</option><option value="draft" @selected(request('status') === 'draft')>{{ __('common.draft') }}</option></select></div>
        <div class="col-12 col-md-2"><button class="btn btn-outline-primary" type="submit">{{ __('common.filter') }}</button><a class="btn btn-outline-secondary ms-2" href="{{ route('videos') }}">{{ __('common.reset') }}</a></div>
    </div>
</form>
<div class="text-muted small mb-3">{{ __('videos.result_count', ['count' => $items->count(), 'total' => $totalCount]) }}</div>
<div class="row g-4">
@forelse($items as $item)
    <div class="col-12 col-md-6 col-xl-4"><div class="card border-0 rounded-4 shadow-sm h-100 overflow-hidden">
        <img src="{{ $item->thumbnail_url ?: asset('images/video-default.svg') }}" data-fallback="{{ asset('images/video-default.svg') }}" data-video-id="{{ $item->youtube_video_id }}" class="card-img-top" alt="{{ $item->youtube_title }}">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-start gap-2 mb-2"><div><div class="text-muted small">{{ __('videos.internal_label') }}</div><div class="fw-semibold">{{ $item->title }}</div></div><span class="badge text-bg-{{ $item->status === 'published' ? 'success' : 'secondary' }}">{{ $item->status === 'published' ? __('common.published') : __('common.draft') }}</span></div>
            <div class="mb-2"><div class="text-muted small">{{ __('videos.original_title') }}</div><div>{{ $item->youtube_title }}</div></div>
            <div class="text-muted small mb-3">{{ in_array($item->education_level, ['Universitas', 'Kuliah'], true) ? __('tutoring.college') : $item->education_level }} · {{ optional($item->subject)->subject }}</div>
            <div class="d-flex gap-2 flex-wrap"><a href="{{ $item->youtube_url }}" class="btn btn-sm btn-outline-danger" target="_blank" rel="noopener">YouTube</a>
                <button type="button" class="btn btn-sm btn-outline-primary" data-video-edit data-item='@json($item)' data-bs-toggle="modal" data-bs-target="#videoModal">{{ __('common.edit') }}</button>
                <form method="POST" action="{{ route('videos.delete') }}" class="d-inline">@csrf<input type="hidden" name="id" value="{{ $item->id }}"><button type="button" class="btn btn-sm btn-outline-danger" data-delete-trigger data-delete-name="{{ $item->title }}">{{ __('common.delete') }}</button></form>
            </div>
        </div>
    </div></div>
@empty <div class="col-12"><div class="text-center py-5 text-muted">{{ __('common.empty_state') }}</div></div>@endforelse
</div>

<div class="modal fade" id="videoModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-lg modal-dialog-centered"><div class="modal-content border-0 shadow-lg">
<form id="videoForm" method="POST" action="{{ route('videos.add') }}">@csrf<input type="hidden" name="id" id="video_id">
<div class="modal-header border-0"><h5 class="modal-title" id="videoModalTitle">{{ __('videos.create_title') }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
<div class="modal-body"><div class="row g-3">
    <div class="col-12"><label class="form-label">{{ __('videos.headline') }}</label><input class="form-control" name="judul" id="video_judul" required><div class="form-text">{{ __('videos.label_help') }}</div></div>
    <div class="col-md-6"><label class="form-label">{{ __('videos.level') }}</label><select class="form-select" name="jenjang" id="video_jenjang" required>@foreach($levels as $level)<option value="{{ $level }}">{{ in_array($level, ['Universitas', 'Kuliah'], true) ? __('tutoring.college') : $level }}</option>@endforeach</select></div>
    <div class="col-md-6">
        <label class="form-label" for="video_mapel_select">{{ __('videos.subject') }}</label>
        <select class="form-select" name="mapel" id="video_mapel_select" required>
            <option value="">{{ __('videos.choose_subject') }}</option>
            @foreach(__('videos.subject_options') as $subjectValue => $subjectLabel)
                <option value="{{ $subjectValue }}">{{ $subjectLabel }}</option>
            @endforeach
        </select>
        <input class="form-control d-none" id="video_mapel_manual" maxlength="100" disabled>
        <div class="form-text" id="videoSubjectHelp">{{ __('videos.subject_select_help') }}</div>
    </div>
    <div class="col-12"><label class="form-label">{{ __('videos.youtube_url') }}</label><div class="input-group"><input type="url" class="form-control" name="youtube" id="video_youtube" required><button type="button" class="btn btn-outline-primary" id="videoPreviewBtn">{{ __('common.preview') }}</button></div><div class="form-text" id="videoThumbnailStatus"></div><button type="button" class="btn btn-sm btn-outline-warning d-none mt-2" id="videoRetryBtn"><i class="fa fa-rotate-right me-1"></i>{{ __('videos.retry') }}</button></div>
    <div class="col-md-5"><img id="video_image_preview" class="img-fluid rounded-3 d-none" alt="{{ __('common.preview') }} {{ __('videos.thumbnail') }}" data-fallback="{{ asset('images/video-default.svg') }}"><div id="video_image_placeholder" class="border rounded-3 p-5 text-center text-muted">{{ __('videos.default_thumbnail') }}</div></div>
    <div class="col-md-7"><label class="form-label">{{ __('videos.original_title') }}</label><input class="form-control" name="youtube_title" id="video_youtube_title" required><div class="form-text">{{ __('videos.manual_title_help') }}</div><div class="form-text" id="videoTitleStatus"></div></div>
    <div class="col-12"><label class="form-label">{{ __('common.status') }}</label><select class="form-select" name="status" id="video_status"><option value="draft">{{ __('common.draft') }}</option><option value="published">{{ __('common.published') }}</option></select></div>
</div></div>
<div class="modal-footer border-0"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ __('common.cancel') }}</button><button class="btn btn-warning" id="videoSubmit">{{ __('common.save') }}</button></div>
</form></div></div></div>

<script>
document.addEventListener('DOMContentLoaded', function () {
 const text={{ \Illuminate\Support\Js::from([
  'loadingThumbnail'=>__('videos.loading_thumbnail'),
  'thumbnailLoaded'=>__('videos.thumbnail_loaded'),
  'thumbnailFallback'=>__('videos.thumbnail_fallback'),
  'loadingTitle'=>__('videos.loading_title'),
  'titleLoaded'=>__('videos.title_loaded'),
  'titleLoadFailed'=>__('videos.title_load_failed'),
  'invalidUrl'=>__('videos.invalid_url'),
  'requiredError'=>__('videos.required_error'),
  'chooseSubject'=>__('videos.choose_subject'),
  'subjectSelectHelp'=>__('videos.subject_select_help'),
  'subjectManualHelp'=>__('videos.subject_manual_help'),
  'subjectManualPlaceholder'=>__('videos.subject_manual_placeholder'),
  'existingSubjectPrefix'=>__('videos.existing_subject_prefix'),
 ]) }};
 const form=document.getElementById('videoForm'),preview=document.getElementById('video_image_preview'),placeholder=document.getElementById('video_image_placeholder');
 const thumbnailStatus=document.getElementById('videoThumbnailStatus'),titleStatus=document.getElementById('videoTitleStatus'),previewBtn=document.getElementById('videoPreviewBtn'),retryBtn=document.getElementById('videoRetryBtn');
 const subjectSelect=document.getElementById('video_mapel_select'),subjectManual=document.getElementById('video_mapel_manual'),subjectHelp=document.getElementById('videoSubjectHelp');
 const f={id:document.getElementById('video_id'),label:document.getElementById('video_judul'),level:document.getElementById('video_jenjang'),url:document.getElementById('video_youtube'),title:document.getElementById('video_youtube_title'),status:document.getElementById('video_status')};
 function updateSubjectInput(subject='',preserveUnknown=false){
  const manual=['SMK','Kuliah'].includes(f.level.value);
  if(manual){
   subjectSelect.name='';subjectSelect.disabled=true;subjectSelect.required=false;
   subjectManual.name='mapel';subjectManual.disabled=false;subjectManual.required=true;subjectManual.classList.remove('d-none');
   subjectSelect.classList.add('d-none');subjectManual.placeholder=text.subjectManualPlaceholder;subjectManual.value=subject||'';
   subjectHelp.textContent=text.subjectManualHelp;
   return;
  }
  subjectManual.name='';subjectManual.disabled=true;subjectManual.required=false;subjectManual.classList.add('d-none');subjectManual.value='';
  subjectSelect.name='mapel';subjectSelect.disabled=false;subjectSelect.required=true;subjectSelect.classList.remove('d-none');
  let matchingOption=Array.from(subjectSelect.options).find(option=>option.value===subject);
  if(subject&& !matchingOption&&preserveUnknown){
   matchingOption=new Option(text.existingSubjectPrefix.replace(':subject',subject),subject);
   subjectSelect.add(matchingOption);
  }
  subjectSelect.value=matchingOption?subject:'';
  subjectHelp.textContent=text.subjectSelectHelp;
 }
 function selectedSubject(){return ['SMK','Kuliah'].includes(f.level.value)?subjectManual.value:subjectSelect.value}
 let requestId=0,debounceTimer=null,activeController=null,lastUrl='';
 function videoId(value){try{const u=new URL(value),host=u.hostname.toLowerCase(),parts=u.pathname.split('/').filter(Boolean);if(['youtu.be','www.youtu.be'].includes(host))return parts[0]&&/^[A-Za-z0-9_-]{11}$/.test(parts[0])?parts[0]:null;if(!['youtube.com','www.youtube.com','m.youtube.com','music.youtube.com','youtube-nocookie.com','www.youtube-nocookie.com'].includes(host))return null;const id=u.pathname==='/watch'?u.searchParams.get('v'):['embed','shorts','live'].includes(parts[0])?parts[1]:null;return id&&/^[A-Za-z0-9_-]{11}$/.test(id)?id:null}catch(error){return null}}
 function verifyImageUrl(url){return new Promise(resolve=>{const probe=new Image();probe.onload=()=>resolve(true);probe.onerror=()=>resolve(false);probe.src=url})}
 async function renderThumbnail(id,current){
  thumbnailStatus.innerHTML='<span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>'+text.loadingThumbnail;
  const resolutions=['maxresdefault.jpg','sddefault.jpg','hqdefault.jpg','mqdefault.jpg'];
  for(const resolution of resolutions){
   const url='https://i.ytimg.com/vi/'+id+'/'+resolution;
   if(await verifyImageUrl(url)){
    if(current!==requestId)return false;
    preview.src=url;preview.classList.remove('d-none');placeholder.classList.add('d-none');
    thumbnailStatus.textContent=text.thumbnailLoaded;
    retryBtn.classList.add('d-none');
    return true;
   }
  }
  if(current===requestId){preview.onerror=null;preview.src=preview.dataset.fallback;preview.classList.remove('d-none');placeholder.classList.add('d-none');thumbnailStatus.textContent=text.thumbnailFallback;retryBtn.classList.remove('d-none')}
  return false;
 }
 async function fetchTitle(url,current){
  if(activeController)activeController.abort();
  activeController=new AbortController();
  const controller=activeController;
  const timeoutId=setTimeout(()=>controller.abort(),15000);
  titleStatus.innerHTML='<span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>'+text.loadingTitle;
  try{
   const response=await fetch('{{ route('videos.preview') }}',{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-TOKEN':'{{ csrf_token() }}','Accept':'application/json'},body:JSON.stringify({youtube:url}),signal:controller.signal});
   const result=await response.json();
   if(current!==requestId)return;
   if(response.ok&&result.success&&result.title){
    if(f.title.dataset.manual!=='true')f.title.value=result.title;
    f.title.dataset.autoFilled='true';
    titleStatus.textContent=text.titleLoaded;
    retryBtn.classList.add('d-none');
   }else{
    titleStatus.textContent=text.titleLoadFailed;
    retryBtn.classList.remove('d-none');
   }
  }catch(error){
   if(current===requestId){titleStatus.textContent=text.titleLoadFailed;retryBtn.classList.remove('d-none');}
  }finally{clearTimeout(timeoutId);if(activeController===controller)activeController=null}
 }
 async function processUrl(force=false){
  const url=f.url.value.trim(),id=videoId(url),current=++requestId;
  if(!url){if(activeController)activeController.abort();preview.classList.add('d-none');preview.src='';placeholder.classList.remove('d-none');thumbnailStatus.textContent='';titleStatus.textContent='';retryBtn.classList.add('d-none');if(f.title.dataset.autoFilled==='true'){f.title.value='';f.title.dataset.autoFilled='false'}return}
  if(!id){if(activeController)activeController.abort();preview.src=preview.dataset.fallback;preview.classList.remove('d-none');placeholder.classList.add('d-none');thumbnailStatus.textContent=text.invalidUrl;titleStatus.textContent=text.titleLoadFailed;retryBtn.classList.add('d-none');return}
  if(!force&&url===lastUrl)return;
  lastUrl=url;
  if(f.title.dataset.autoFilled==='true'){f.title.value='';f.title.dataset.autoFilled='false'}
  const thumbnailLoaded=await renderThumbnail(id,current);
  if(current===requestId)await fetchTitle(url,current);
  if(current===requestId&&!thumbnailLoaded)retryBtn.classList.remove('d-none');
 }
 function reset(){if(activeController)activeController.abort();requestId++;f.id.value='';f.label.value='';f.level.value='SD';updateSubjectInput();f.url.value='';f.title.value='';delete f.title.dataset.manual;delete f.title.dataset.autoFilled;f.status.value='draft';preview.classList.add('d-none');preview.src='';placeholder.classList.remove('d-none');thumbnailStatus.textContent='';titleStatus.textContent='';retryBtn.classList.add('d-none');lastUrl='';form.action='{{ route('videos.add') }}';document.getElementById('videoModalTitle').textContent=@json(__('videos.create_title'))}
 document.querySelectorAll('img[data-video-id]').forEach(function(image){const id=image.dataset.videoId;const sources=['maxresdefault.jpg','sddefault.jpg','hqdefault.jpg','mqdefault.jpg'];let index=0;image.onerror=function(){if(index<sources.length-1){index++;image.src='https://i.ytimg.com/vi/'+id+'/'+sources[index]}else{image.onerror=null;image.src=image.dataset.fallback}};image.src='https://i.ytimg.com/vi/'+id+'/maxresdefault.jpg'});
 document.getElementById('videoCreateBtn').addEventListener('click',reset);
 f.level.addEventListener('change',function(){updateSubjectInput()});
 f.url.addEventListener('input',function(){clearTimeout(debounceTimer);debounceTimer=setTimeout(function(){processUrl()},650)});
 f.title.addEventListener('input',function(){f.title.dataset.manual='true'});
 previewBtn.addEventListener('click',function(){processUrl(true)});
 retryBtn.addEventListener('click',function(){processUrl(true)});
 form.addEventListener('submit',function(event){if(!f.label.value.trim()||!selectedSubject().trim()||!f.title.value.trim()){event.preventDefault();alert(text.requiredError)}});
 document.querySelectorAll('[data-video-edit]').forEach(button=>button.addEventListener('click',function(){const item=JSON.parse(this.dataset.item||'{}');f.id.value=item.id||'';f.label.value=item.title||'';f.level.value=item.education_level==='Universitas'?'Kuliah':item.education_level||'SD';updateSubjectInput(item.subject?item.subject.subject:'',true);f.url.value=item.youtube_url||'';f.title.value=item.youtube_title||'';f.status.value=item.status||'draft';f.title.dataset.manual='true';lastUrl='';thumbnailStatus.textContent='';titleStatus.textContent='';form.action='{{ route('videos.edit') }}';document.getElementById('videoModalTitle').textContent=@json(__('videos.edit_title'));const id=videoId(f.url.value);if(id){const current=++requestId;renderThumbnail(id,current)}}));
});
</script>
@endsection
