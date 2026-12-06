@extends('layouts.app')
@section('title','Edit website · buildmy.site')
@section('body')
<div class="app-shell">
 @include('partials.sidebar')
 <main class="main-content">
  <header class="topbar">
   <div><a href="{{ route('websites.index') }}" class="breadcrumb-muted">My websites</a><span class="crumb-sep">/</span> Editor</div>
   <div class="topbar-actions">
    <a class="btn btn-outline-secondary btn-sm rounded-pill px-3" href="{{ route('website.preview',$website) }}">Preview ↗</a>
    @if($website->status==='published')<form method="post" action="{{ route('website.unpublish',$website) }}">@csrf<button class="btn btn-outline-secondary btn-sm rounded-pill px-3">Unpublish</button></form>
    @else<form method="post" action="{{ route('website.publish',$website) }}">@csrf<button class="btn btn-primary btn-sm rounded-pill px-3">Publish website →</button></form>@endif
   </div>
  </header>
  <div class="page-wrap narrow">
   @include('partials.alerts')
   <div class="editor-title"><span class="eyebrow">YOUR WEBSITE, YOUR WAY</span><h1>{{ $website->business->name }}</h1><p>Review every claim before publishing.</p></div>
   @if($website->status==='draft')<div class="alert alert-info" role="status">This website is a draft and is not publicly visible. Photos appear on the public website after you publish it.</div>@endif
   <div class="content-panel slug-panel"><div><b>Your public address</b><small>{{ url('/sites/'.$website->slug) }}</small></div><form method="post" action="{{ route('website.slug',$website) }}" class="slug-form">@csrf @method('PATCH')<input class="form-control" name="slug" value="{{ $website->slug }}" required><button class="btn btn-outline-primary rounded-pill">Save link</button></form></div>
   <div class="section-toolbar"><div><h2>Page sections</h2><p>Only reviewed, visible sections can be published.</p></div><a href="{{ route('business.verify',$website->business) }}" class="text-link">Review business facts →</a></div>
   @forelse($website->sections as $section)
    <article class="content-panel edit-section">
     <div class="edit-section-head"><span class="drag-handle">⠿</span><div><strong>{{ Str::headline($section->type) }}</strong><small>{{ $section->content_kind==='suggestion'?'Suggested copy':'Business content' }} · section {{ $section->position+1 }}</small></div><span class="section-visibility {{ $section->owner_reviewed?'':'hidden' }}">{{ $section->owner_reviewed?'Reviewed':'Needs review' }}</span></div>
     <form method="post" action="{{ route('section.update',[$website,$section]) }}" class="edit-form">@csrf @method('PATCH')
      <div class="mb-3"><label class="form-label">Heading</label><input class="form-control" name="title" value="{{ $section->title }}"></div>
      <div class="mb-3"><label class="form-label">Description</label><textarea class="form-control" name="body" rows="4">{{ $section->body }}</textarea></div>
      <div class="mb-3"><label class="form-label">Section image</label><select class="form-select" name="data[image_file_id]"><option value="">No selected image</option>@foreach($website->business->files->where('kind','image') as $photo)<option value="{{ $photo->id }}" @selected(data_get($section->data,'image_file_id')==$photo->id)>{{ $photo->original_name }}</option>@endforeach</select><small class="field-note">Choose from this business’s uploaded photos.</small></div>
      <div class="row align-items-center g-2">
       <div class="col-auto"><label class="form-label mb-0">Position</label></div><div class="col-auto"><input class="form-control position-input" type="number" min="0" max="100" name="position" value="{{ $section->position }}"></div>
       <div class="col-auto"><div class="form-check"><input class="form-check-input" type="checkbox" name="visible" value="1" id="vis{{ $section->id }}" @checked($section->visible)><label class="form-check-label" for="vis{{ $section->id }}">Show section</label></div></div>
       <div class="col-auto"><div class="form-check"><input class="form-check-input" type="checkbox" name="owner_reviewed" value="1" id="review{{ $section->id }}" @checked($section->owner_reviewed)><label class="form-check-label" for="review{{ $section->id }}">I reviewed these claims</label></div></div>
       <div class="col text-end"><button class="btn btn-primary btn-sm rounded-pill px-3">Save changes</button></div>
      </div>
     </form>
     <div class="regenerate-row"><span>✦ &nbsp;Rewrite with verified facts</span><form method="post" action="{{ route('section.regenerate',[$website,$section]) }}">@csrf<button class="btn btn-sm btn-outline-secondary rounded-pill px-3">Regenerate with AI</button></form></div>
    </article>
   @empty
    <div class="content-panel empty-state"><h3>Your draft is waiting to take shape.</h3><p>Confirm business facts, then generate a draft to edit it here.</p><a class="btn btn-primary rounded-pill" href="{{ route('business.verify',$website->business) }}">Review business information →</a></div>
   @endforelse
   @if($website->business->files->where('kind','image')->isNotEmpty())<section class="content-panel gallery-panel"><h2>Uploaded business photos</h2><p>Original files remain private until the site is published.</p><div class="photo-grid">@foreach($website->business->files->where('kind','image') as $file)<img src="{{ route('website.image',[$website,$file]) }}" alt="{{ $file->original_name }}">@endforeach</div></section>@endif
  </div>
 </main>
</div>
@endsection
