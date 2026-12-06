@extends('layouts.app')
@section('title','Create a website · buildmy.site')
@section('body')
<div class="app-shell">
 @include('partials.sidebar')
 <main class="main-content">
  <header class="topbar"><div><a href="{{ route('dashboard') }}" class="breadcrumb-muted">Workspace</a><span class="crumb-sep">/</span> Create website</div></header>
  <div class="page-wrap narrow">
   <div class="form-intro"><span class="eyebrow">LET’S GET TO KNOW YOU</span><h1>Tell us about your business.</h1><p>Share what you know. You can leave anything blank and add more later.</p></div>
   @include('partials.alerts')
   @if(session('duplicate_business_id'))
    @php($duplicate = auth()->user()->businesses()->find(session('duplicate_business_id')))
    @if($duplicate)<div class="mb-3"><a class="btn btn-outline-primary rounded-pill" href="{{ route('business.verify',$duplicate) }}">Open existing {{ $duplicate->name }} project →</a></div>@endif
   @endif
   <div class="wizard-progress"><span class="wizard-step active" data-step-label="1"><b>1</b> Basics</span><i></i><span class="wizard-step" data-step-label="2"><b>2</b> Online presence</span><i></i><span class="wizard-step" data-step-label="3"><b>3</b> Files</span></div>
   <form method="post" action="{{ route('business.store') }}" enctype="multipart/form-data" class="content-panel form-panel" data-multistep>
    @csrf
    <section data-form-step="1">
    <h2 class="form-section-title"><span>01</span> The basics</h2>
    <div class="row g-3">
     <div class="col-md-6"><label class="form-label">Business name <b>*</b></label><input class="form-control" name="name" value="{{ old('name') }}" placeholder="e.g. The Sunday Bakehouse" required maxlength="160"></div>
     <div class="col-md-6"><label class="form-label">Category</label><input class="form-control" name="category" value="{{ old('category') }}" placeholder="e.g. Bakery, salon, consultancy"></div>
     <div class="col-md-6"><label class="form-label">City</label><input class="form-control" name="city" value="{{ old('city') }}" placeholder="Where are you based?"></div>
     <div class="col-md-6"><label class="form-label">Phone number</label><input class="form-control" name="phone" value="{{ old('phone') }}" placeholder="Only if you'd like it on your site"></div>
     <div class="col-md-6"><label class="form-label">Email address</label><input class="form-control" type="email" name="email" value="{{ old('email') }}" placeholder="hello@example.com"></div>
     <div class="col-md-6"><label class="form-label">Street address</label><input class="form-control" name="address" value="{{ old('address') }}" placeholder="Your business address"></div>
     <div class="col-12"><label class="form-label">A little about your business</label><textarea class="form-control" rows="4" name="description" maxlength="4000" placeholder="What do you do? What should people know about you?">{{ old('description') }}</textarea></div>
    </div>
    <div class="form-submit"><button type="button" class="btn btn-primary rounded-pill px-4" data-step-next>Continue to online presence →</button></div>
    </section>
    <section data-form-step="2">
    <hr>
    <h2 class="form-section-title"><span>02</span> Around the web <small>Links are saved; content isn’t fetched from social or Google listings</small></h2>
    <div class="row g-3">@foreach(['website_url'=>'Website','instagram'=>'Instagram','facebook'=>'Facebook','linkedin'=>'LinkedIn','google_url'=>'Google Business or Maps'] as $field=>$label)<div class="col-md-6"><label class="form-label">{{ $label }} link</label><input type="url" class="form-control" name="{{ $field }}" value="{{ old($field) }}" placeholder="https://"></div>@endforeach</div>
    <div class="form-submit"><button type="button" class="btn btn-outline-secondary rounded-pill px-4" data-step-back>← Back</button><button type="button" class="btn btn-primary rounded-pill px-4" data-step-next>Continue to files →</button></div>
    </section>
    <section data-form-step="3">
    <hr>
    <h2 class="form-section-title"><span>03</span> Your files <small>Optional · private documents and original photos</small></h2>
    <label class="form-label">Documents and price lists <small>PDF, up to 10 MB each</small></label><input class="form-control" type="file" name="documents[]" accept="application/pdf,.pdf" multiple data-max-files="10">
    <label class="form-label mt-3">Business photos <small>JPG, PNG or WebP, up to 8 MB each</small></label><input class="form-control" type="file" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple data-max-files="20">
    <p class="field-note mt-2">Uploaded images appear in the photo gallery on your published website.</p>
    <div class="form-submit"><button type="button" class="btn btn-outline-secondary rounded-pill px-4" data-step-back>← Back</button><a href="{{ route('dashboard') }}" class="btn btn-outline-secondary rounded-pill px-4">Cancel</a><button type="submit" class="btn btn-primary rounded-pill px-4">Save and review facts →</button></div>
    </section>
   </form>
  </div>
 </main>
</div>
@endsection
