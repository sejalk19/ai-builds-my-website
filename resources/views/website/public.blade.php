@extends('layouts.app')
@section('title',$website->business->name.' · Website')
@section('body')
<div class="public-site" data-category="{{ Str::slug($website->business->category ?: 'local-business') }}">
 <nav class="public-nav">
  <a href="#top" class="public-brand">{{ $confirmedFacts->get('business_name',$confirmedFacts->get('name')) }}</a>
  <div>@foreach($website->sections->where('visible',true) as $section)<a href="#section-{{ $section->id }}">{{ $section->title ?: Str::headline($section->type) }}</a>@endforeach</div>
  @if($confirmedFacts->get('phone'))<a class="public-contact" href="tel:{{ $confirmedFacts->get('phone') }}">Get in touch ↗</a>@endif
 </nav>
 <div id="top">
  @forelse($website->sections->where('visible',true) as $section)
   @php($sectionImage = $website->business->files->firstWhere('id',data_get($section->data,'image_file_id')))
   <section class="public-section public-{{ $section->type }}" id="section-{{ $section->id }}">
    <div class="public-inner">
     <span class="eyebrow">{{ $section->type==='hero'?'WELCOME':Str::upper(Str::headline($section->type)) }}</span>
     @if($section->title)<h1>{{ $section->title }}</h1>@endif
     @if($section->body)<p>{{ $section->body }}</p>@endif
     @if($sectionImage)<img class="public-section-image" src="{{ route('site.image',[$website->slug,$sectionImage]) }}" alt="{{ $sectionImage->original_name }}">@endif
     @if($section->type==='contact')
      <div class="contact-lines">
       @if($confirmedFacts->get('phone'))<div>Phone <a href="tel:{{ $confirmedFacts->get('phone') }}">{{ $confirmedFacts->get('phone') }}</a></div>@endif
       @if($confirmedFacts->get('email'))<div>Email <a href="mailto:{{ $confirmedFacts->get('email') }}">{{ $confirmedFacts->get('email') }}</a></div>@endif
       @if($confirmedFacts->get('address'))<div>Address {{ $confirmedFacts->get('address') }}</div>@endif
       @if($confirmedFacts->get('city'))<div>Location {{ $confirmedFacts->get('city') }}</div>@endif
      </div>
     @endif
    </div>
   </section>
  @empty
   <section class="public-section"><div class="public-inner"><h1>{{ $website->business->name }}</h1></div></section>
  @endforelse
 </div>
 @if($website->business->files->where('kind','image')->isNotEmpty())
  <section class="public-gallery"><div class="public-inner"><span class="eyebrow">A LOOK AROUND</span><h2>From our business</h2><div class="photo-grid">@foreach($website->business->files->where('kind','image') as $file)<img src="{{ route('site.image',[$website->slug,$file]) }}" alt="{{ $file->original_name }}">@endforeach</div></div></section>
 @endif
 <footer class="public-footer"><b>{{ $confirmedFacts->get('business_name',$confirmedFacts->get('name')) }}</b><span>{{ $confirmedFacts->get('city') }}</span></footer>
</div>
@endsection
