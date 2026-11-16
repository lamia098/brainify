@extends('layouts.app')
@section('title', 'لوحة التحكم')
@section('heading', 'لوحة التحكم')
@section('actions')
  <a class="btn" href="{{ route('studio.index') }}"><svg class="i" aria-hidden="true"><use href="#i-plus"/></svg>منشور جديد</a>
@endsection

@section('content')
<p class="page-intro">مرحبًا <span data-user-name>{{ auth()->user()->name }}</span>. هذه نظرة عامة على محتوى علاماتك التجارية.</p>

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

    <section class="quick" aria-label="اختصارات">
      <a href="{{ route('videos.index') }}"><span class="list__icon"><svg aria-hidden="true"><use href="#i-video"/></svg></span><span><b>فحص مقطع</b><span>لتيك توك وسناب شات وإكس</span></span></a>
      <a href="{{ route('studio.index') }}"><span class="list__icon"><svg aria-hidden="true"><use href="#i-pen"/></svg></span><span><b>كتابة منشور</b><span>لمنصة واحدة أو عدة منصات</span></span></a>
      <a href="{{ route('planner.index') }}"><span class="list__icon"><svg aria-hidden="true"><use href="#i-calendar"/></svg></span><span><b>خطة محتوى</b><span>حملة من 3 إلى 30 يومًا</span></span></a>
      <a href="{{ route('brands.index', ['new' => 1]) }}"><span class="list__icon"><svg aria-hidden="true"><use href="#i-tag"/></svg></span><span><b>علامة تجارية جديدة</b><span>بنبرة وجمهور ولهجة مختلفة</span></span></a>
    </section>
  </div>
</div>
@endif
@endsection
