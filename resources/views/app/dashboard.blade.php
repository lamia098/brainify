@extends('layouts.app')
@section('title', 'لوحة التحكم')
@section('heading', 'لوحة التحكم')
@section('actions')
  <a class="btn" href="{{ route('studio.index') }}"><svg class="i" aria-hidden="true"><use href="#i-plus"/></svg>منشور جديد</a>
@endsection

@section('content')
@php
  $doneCount = collect($guide)->where('done', true)->count();
@endphp
<section class="hello">
  <div>
    <p class="hello__hi">مرحبًا <span data-user-name>{{ auth()->user()->name }}</span></p>
    <p class="hello__sub">هذي رئيسية Brainify. ابدأ من الخطوات تحت، أو افتح أي أداة مباشرة.</p>
  </div>
  <a class="hello__plan" href="{{ route('billing') }}"><span>باقتك</span><b>{{ $planName }}</b>@if($isFree)<em>رقِّ باقتك</em>@endif</a>
</section>

@if($doneCount < count($guide))
<section class="card guide" aria-labelledby="guide-title">
  <div class="card__head">
    <h2 id="guide-title">ابدأ من هنا</h2>
    <span class="guide__count">{{ $doneCount }} من {{ count($guide) }}</span>
  </div>
  <div class="guide__bar" aria-hidden="true"><i style="width: {{ round($doneCount * 100 / count($guide)) }}%"></i></div>
  <ol class="guide__steps">
    @foreach($guide as $i => $g)
      <li class="guide__step {{ $g['done'] ? 'is-done' : '' }} {{ $g['locked'] ? 'is-locked' : '' }}">
        <span class="guide__no">@if($g['done'])<svg class="i" aria-hidden="true"><use href="#i-check"/></svg>@elseif($g['locked'])<svg class="i" aria-hidden="true"><use href="#i-lock"/></svg>@else{{ $i + 1 }}@endif</span>
        <div class="guide__text"><b>{{ $g['title'] }}</b><span>{{ $g['text'] }}</span></div>
        @if($g['done'])
          <span class="guide__done">تم</span>
        @elseif($g['locked'])
          <a class="btn btn--sm btn--secondary" href="{{ route('billing') }}">برو 🔒</a>
        @else
          <a class="btn btn--sm" href="{{ $g['route'] }}">{{ $g['cta'] }}</a>
        @endif
      </li>
    @endforeach
  </ol>
</section>
@endif

<section class="apps" aria-label="الأدوات">
  @php
    $apps = [
      ['videos.index', 'i-video', 'فحص المقاطع', 'درجة وملاحظات قبل النشر', false],
      ['studio.index', 'i-pen', 'الاستوديو', 'يكتب المنشورات والهاشتاقات', false],
      ['planner.index', 'i-calendar', 'خطة المحتوى', 'خطة يومية لحملتك', ! auth()->user()->allows('planner')],
      ['library.index', 'i-library', 'المكتبة', 'كل ما كتبه Brainify', false],
      ['brands.index', 'i-tag', 'العلامات', 'نبرة وجمهور ولون', false],
    ];
    if (auth()->user()->canSeeDesigner()) { array_splice($apps, 2, 0, [['designer.index', 'i-layers', 'المصمم', 'تصاميم وموشن جرافيكس', false]]); }
  @endphp
  @foreach($apps as [$r, $icon, $name, $desc, $locked])
    <a class="app-tile {{ $locked ? 'is-locked' : '' }}" href="{{ $locked ? route('billing') : route($r) }}">
      <span class="app-tile__icon"><svg aria-hidden="true"><use href="#{{ $icon }}"/></svg></span>
      <b>{{ $name }}@if($locked) <svg class="i app-tile__lock" aria-label="مقفلة"><use href="#i-lock"/></svg>@endif</b>
      <span>{{ $desc }}</span>
    </a>
  @endforeach
</section>

<div class="stats">
  <div class="stat"><span>العلامات التجارية</span><b>{{ $stats['brands'] }}</b></div>
  <div class="stat"><span>المنشورات المحفوظة</span><b>{{ $stats['posts'] }}</b></div>
  <div class="stat"><span>منشورات هذا الأسبوع</span><b>{{ $stats['week'] }}</b></div>
  <div class="stat"><span>منشورات مجدولة</span><b>{{ $stats['scheduled'] }}</b></div>
</div>

@if(! $brand)
  <div class="card">
    @include('partials.empty', ['icon' => 'i-tag', 'title' => 'أضف علامتك التجارية الأولى', 'text' => 'يحتاج Brainify إلى معرفة نبرة علامتك وجمهورها ليكتب بأسلوبها.', 'action' => ['إضافة علامة تجارية', route('brands.index')]])
  </div>
@else
<div class="dash">
  <section class="card">
    <div class="card__head"><h2>أحدث المنشورات</h2><a class="link" href="{{ route('library.index') }}">عرض الكل</a></div>
    @if($recent->isEmpty())
      @include('partials.empty', ['icon' => 'i-pen', 'title' => 'لا توجد منشورات بعد', 'text' => 'المنشورات التي تكتبها في الاستوديو تُحفظ هنا تلقائيًا.', 'action' => ['افتح الاستوديو', route('studio.index')]])
    @else
      <ul class="list">
        @foreach($recent as $c)
          <li>
            <span class="list__icon"><svg aria-hidden="true"><use href="#p-{{ $c->platform }}"/></svg></span>
            <div class="list__main">
              <p>{{ $c->hook ?: $c->body }}</p>
              <div class="list__meta">{{ $c->brand->name }} — {{ config("brainify.platforms.{$c->platform}.label") }} — {{ $c->created_at->locale('ar')->diffForHumans() }}</div>
            </div>
          </li>
        @endforeach
      </ul>
    @endif
  </section>

  <div class="stack">
    <section class="card">
      <div class="card__head"><h2>القادم في الخطة</h2><a class="link" href="{{ route('planner.index') }}">الخطط</a></div>
      @if($upcoming->isEmpty())
        <div class="card__body muted" style="font-size:14px">لا توجد منشورات مجدولة. <a class="link" href="{{ route('planner.index') }}">أنشئ خطة محتوى</a></div>
      @else
        <ul class="list">
          @foreach($upcoming as $p)
            <li>
              <span class="date-chip"><b>{{ $p->publish_date->format('d') }}</b><small>{{ $p->publish_date->locale('ar')->translatedFormat('M') }}</small></span>
              <div class="list__main"><p>{{ $p->content_idea }}</p><div class="list__meta">{{ config("brainify.platforms.{$p->platform}.label") }} — {{ config("brainify.plan_statuses.{$p->status}") }}</div></div>
            </li>
          @endforeach
        </ul>
      @endif
    </section>

  </div>
</div>
@endif
@endsection
