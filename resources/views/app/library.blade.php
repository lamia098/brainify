@extends('layouts.app')
@section('title', 'المكتبة')
@section('heading', 'المكتبة')

@section('content')
<div class="stats">
  <div class="stat"><span>إجمالي المنشورات</span><b>{{ $report['total'] }}</b></div>
  <div class="stat"><span>في المفضلة</span><b>{{ $report['favorites'] }}</b></div>
  @php($top = collect($report['by_platform'])->sortDesc())
  <div class="stat"><span>المنصة الأكثر استخدامًا</span><b style="font-size:22px;margin-top:8px">{{ $top->keys()->first() ? config('brainify.platforms.'.$top->keys()->first().'.label') : '—' }}</b></div>
  <div class="stat"><span>المنصات المستخدمة</span><b>{{ count($report['by_platform']) }}</b></div>
</div>

<form class="filters" method="get" role="search">
  <label class="field"><span class="field__label">بحث</span><input class="input" type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="كلمة أو هاشتاق أو منتج"></label>
  <label class="field"><span class="field__label">المنصة</span>
    <select class="select" name="platform"><option value="">جميع المنصات</option>
      @foreach(config('brainify.platforms') as $key => $p)<option value="{{ $key }}" @selected(($filters['platform'] ?? '') === $key)>{{ $p['label'] }}</option>@endforeach
    </select>
  </label>
  <label class="field"><span class="field__label">العلامة التجارية</span>
    <select class="select" name="brand"><option value="">جميع العلامات</option>
      @foreach($brands as $b)<option value="{{ $b->id }}" @selected((int) ($filters['brand'] ?? 0) === $b->id)>{{ $b->name }}</option>@endforeach
    </select>
  </label>
  <label class="option"><input type="checkbox" name="fav" value="1" @checked($filters['fav'] ?? false)><span><svg aria-hidden="true"><use href="#i-star"/></svg>المفضلة</span></label>
  <button class="btn" type="submit">تطبيق</button>
</form>

@if($contents->isEmpty())
  <div class="card">
    @if($report['total'])
      @include('partials.empty', ['icon' => 'i-library', 'title' => 'لا توجد نتائج مطابقة', 'text' => 'جرّب كلمة أخرى أو أزل بعض عوامل التصفية.'])
    @else
      @include('partials.empty', ['icon' => 'i-library', 'title' => 'المكتبة فارغة', 'text' => 'كل منشور تكتبه في الاستوديو يُحفظ هنا تلقائيًا.', 'action' => ['افتح الاستوديو', route('studio.index')]])
    @endif
  </div>
@else
  <div class="lib-grid">
    @foreach($contents as $c)
      @include('partials.post-card', ['c' => $c, 'library' => true, 'meta' => $c->brand->name.' — '.$c->created_at->locale('ar')->diffForHumans()])
    @endforeach
  </div>
  @if($contents->hasPages())
    <nav class="pager" aria-label="الصفحات">
      @if($contents->previousPageUrl())<a class="btn btn--secondary btn--sm" href="{{ $contents->previousPageUrl() }}">السابق</a>@endif
      <span>صفحة {{ $contents->currentPage() }} من {{ $contents->lastPage() }}</span>
      @if($contents->nextPageUrl())<a class="btn btn--secondary btn--sm" href="{{ $contents->nextPageUrl() }}">التالي</a>@endif
    </nav>
  @endif
@endif
@endsection
