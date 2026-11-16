@extends('layouts.app')
@section('title', 'الاستوديو')
@section('heading', 'الاستوديو')

@section('content')
@if(! $brand)
  <div class="card">
    @include('partials.empty', ['icon' => 'i-tag', 'title' => 'أضف علامة تجارية أولًا', 'text' => 'يكتب Brainify بنبرة علامتك وجمهورها، لذا يحتاج إلى معرفتها قبل البدء.', 'action' => ['إضافة علامة تجارية', route('brands.index')]])
  </div>
@else
<div class="studio">
  <form class="card studio__form" data-studio-form novalidate>
    <div class="card__head"><h2>منشور جديد</h2><span class="badge badge--accent" style="margin-inline-start:auto">{{ $brand->name }}</span></div>
    <div class="card__body stack">
      <input type="hidden" name="brand_id" value="{{ $brand->id }}">

      <label class="field">
        <span class="field__label">المنتج أو الفكرة</span>
        <textarea class="textarea" name="product" required maxlength="1500" placeholder="صف المنتج أو العرض أو المناسبة التي تريد التسويق لها">{{ request('product') }}</textarea>
      </label>

      <div class="field">
        <span class="row-between">
          <span class="field__label">المنصة</span>
          <span class="segmented" role="radiogroup" aria-label="عدد المنصات">
            <label><input type="radio" name="mode" value="single" checked><span>واحدة</span></label>
            <label><input type="radio" name="mode" value="multi"><span>عدة منصات</span></label>
          </span>
        </span>
        <div class="options">
          @foreach(config('brainify.platforms') as $key => $p)
            <label class="option"><input type="radio" name="platform" value="{{ $key }}" @checked($loop->first) data-platform-input><span><svg aria-hidden="true"><use href="#p-{{ $key }}"/></svg>{{ $p['label'] }}</span></label>
          @endforeach
        </div>
      </div>

      <div class="grid-2">
        <label class="field">
          <span class="field__label">الهدف</span>
          <select class="select" name="goal">
            @foreach(config('brainify.goals') as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach
          </select>
        </label>
        <label class="field">
          <span class="field__label">النبرة</span>
          <select class="select" name="tone">
            <option value="">نبرة العلامة</option>
            @foreach(config('brainify.tones') as $tone)<option>{{ $tone }}</option>@endforeach
          </select>
        </label>
      </div>

      <div class="grid-2">
        <div class="field">
          <span class="field__label">اللغة</span>
          <span class="segmented">
            <label><input type="radio" name="language" value="Arabic" checked><span>العربية</span></label>
            <label><input type="radio" name="language" value="English"><span>English</span></label>
          </span>
        </div>
      </div>

      <p class="alert alert--error" data-form-error hidden role="alert"></p>
      <button class="btn btn--lg btn--block" type="submit" data-submit><svg class="i" aria-hidden="true"><use href="#i-sparkles"/></svg><span>كتابة المنشور</span></button>
    </div>
  </form>

  <section class="studio__results" aria-live="polite" aria-label="النتائج" data-results>
    @if($recent->isEmpty())
      <div class="card" data-empty>
        @include('partials.empty', ['icon' => 'i-sparkles', 'title' => 'ستظهر المنشورات هنا', 'text' => 'اكتب الفكرة واختر المنصة. يمكنك بعدها نسخ المنشور أو طلب تعديل عليه.'])
      </div>
    @else
      <p class="results-head" data-empty>آخر المنشورات</p>
      @foreach($recent as $c)
        @include('partials.post-card', ['c' => $c, 'refine' => true])
      @endforeach
    @endif
  </section>
</div>
@endif

<template id="tpl-thinking">
  <div class="thinking"><span class="spinner" aria-hidden="true"></span><div><b>جارٍ كتابة المنشور</b><span>يكتب Brainify المنشور ويفحصه على حدود المنصة</span></div></div>
</template>
@endsection
