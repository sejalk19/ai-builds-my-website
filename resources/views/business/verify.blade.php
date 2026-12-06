@extends('layouts.app')
@section('title','Review business information · buildmy.site')
@section('body')
<div class="app-shell">
 @include('partials.sidebar')
 <main class="main-content">
  <header class="topbar"><div><a href="{{ route('dashboard') }}" class="breadcrumb-muted">Workspace</a><span class="crumb-sep">/</span> Review information</div></header>
  <div class="page-wrap narrow">
   @include('partials.alerts')
   <div class="form-intro"><span class="eyebrow">CHECK BEFORE YOU BUILD</span><h1>{{ $business->name }}</h1><p>Review what we know and where it came from. Only owner-confirmed or verified facts are sent to AI generation.</p></div>
   <div class="content-panel">
    <div class="panel-heading"><div><h2>Business facts</h2><p>Accept, edit, reject or leave each candidate unverified.</p></div><span class="status-pill draft"><i></i>{{ $business->facts->whereIn('status',['owner_confirmed','verified'])->count() }} confirmed</span></div>
    @if($conflicts->isNotEmpty())<div class="conflict-box"><b>Conflicting information detected.</b> Confirm the correct value and reject the other candidate to resolve each conflict.</div>@endif
    @forelse($business->facts as $fact)
     <form class="fact-row" data-status="{{ $fact->status }}" method="post" action="{{ route('facts.update',[$business,$fact]) }}">
      @csrf @method('PATCH')
      <div class="fact-source"><b>{{ Str::headline($fact->field) }}</b><small>{{ $fact->source_label }}{{ $fact->confidence!==null?' · '.round($fact->confidence*100).'% confidence':'' }}</small>@if($fact->source_url)<a class="fact-source-link" href="{{ $fact->source_url }}" target="_blank" rel="noopener noreferrer">Open source ↗</a>@endif</div>
      <input class="form-control" name="value" value="{{ $fact->value }}" required>
      <select class="form-select fact-status" name="decision"><option value="owner_confirmed" @selected($fact->status==='owner_confirmed')>Confirm</option><option value="verified" @selected($fact->status==='verified')>Verified</option><option value="unverified" @selected($fact->status==='unverified')>Unverified</option><option value="rejected" @selected($fact->status==='rejected')>Reject</option></select>
      <button class="btn btn-sm btn-outline-primary rounded-pill">Save</button>
     </form>
    @empty
     <div class="empty-state compact"><h3>No extracted facts yet</h3><p>Add business facts in the business details form or upload a readable PDF.</p></div>
    @endforelse
   </div>
   <div class="content-panel mt-3">
    <div class="panel-heading"><div><h2>Sources and files</h2><p>Links and search snippets are evidence leads; they are not verified facts until you review them.</p></div></div>
    <div class="research-bar"><div><b>Search the web for this business</b><small>Uses the business name and available city, category, phone and website details.</small></div><form method="post" action="{{ route('business.research',$business) }}">@csrf<button class="btn btn-outline-primary rounded-pill">Search again</button></form></div>
    @forelse($business->sources->sortByDesc('created_at') as $source)
     @if($source->type==='web_result')
      <article class="search-result"><div class="source-result-head"><span class="source-icon">↗</span><div><a href="{{ $source->url }}" target="_blank" rel="noopener noreferrer"><b>{{ $source->label }}</b></a><small>{{ $source->url }}</small></div><span class="status-pill draft"><i></i>Search result · unverified</span></div>
       @if(data_get($source->metadata,'snippet'))<p class="search-snippet">{{ data_get($source->metadata,'snippet') }}</p>@endif
       <details><summary>Add a candidate fact for review</summary><form class="search-fact-form" method="post" action="{{ route('business.source-fact',[$business,$source]) }}">@csrf<select class="form-select" name="field" required><option value="">Information type</option>@foreach(['business_name','category','city','description','phone','email','address','services','products','prices','hours','other'] as $field)<option value="{{ $field }}">{{ Str::headline($field) }}</option>@endforeach</select><textarea class="form-control" name="value" rows="2" maxlength="4000" placeholder="Enter the exact detail you found on this page" required></textarea><button class="btn btn-sm btn-outline-primary rounded-pill">Save as unverified</button></form></details>
      </article>
     @elseif($source->type==='web_search_run')
      <div class="source-row"><span class="source-icon">⌕</span><div><b>Web search</b><small>Query: {{ data_get($source->metadata,'query') }} · {{ data_get($source->metadata,'result_count',0) }} results · {{ $source->status==='not_configured'?'Provider not configured':($source->status==='unavailable'?'Provider unavailable':'Search completed') }}{{ data_get($source->metadata,'message')?' — '.data_get($source->metadata,'message'):'' }}</small></div></div>
     @else
      <div class="source-row"><span class="source-icon">↗</span><div><b>{{ $source->label ?: Str::headline($source->type) }}</b><small>@if($source->url)<a href="{{ $source->url }}" target="_blank" rel="noopener noreferrer">{{ $source->url }}</a>@endif @if($source->type==='google_business')Google Business link saved; listing data was not fetched.@elseif($source->type==='online')Link saved; social or website content was not fetched.@else{{ Str::headline($source->status) }}@endif</small></div><span class="status-pill draft"><i></i>{{ $source->type==='google_business'||$source->type==='online'?'Link saved':Str::headline($source->status) }}</span></div>
     @endif
    @empty<div class="empty-state compact"><p>No external links or search references have been saved.</p></div>@endforelse
    @foreach($business->files as $file)
     <div class="source-row"><span class="source-icon">{{ $file->kind==='image'?'▧':'▤' }}</span><div><b>{{ $file->original_name }}</b><small>{{ $file->kind==='pdf'?'PDF text '.($file->extracted_text?'extracted':'could not be extracted'):'Original image stored privately' }}</small></div></div>
    @endforeach
   </div>
   <div class="generate-bar"><div><b>Ready to shape your website?</b><small>AI generation needs at least one confirmed fact and a Gemini API key.</small></div><form method="post" action="{{ route('website.generate',$business) }}">@csrf<button class="btn btn-primary rounded-pill px-4">Generate website draft →</button></form></div>
  </div>
 </main>
</div>
@endsection
