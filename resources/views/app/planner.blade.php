@extends('layouts.app')
@section('title', 'خطة المحتوى')
@section('heading', 'خطة المحتوى')

@section('content')
@if(! $brand)
  <div class="card">
    @include('partials.empty', ['icon' => 'i-calendar', 'title' => 'أضف علامة تجارية للتخطيط لها', 'text' => 'تُبنى الخطة على نبرة علامتك وجمهورها.', 'action' => ['إضافة علامة تجارية', route('brands.index')]])
  </div>
@elseif(! auth()->user()->allows('planner'))
  @include('partials.locked', ['title' => 'خطة المحتوى 🔒', 'text' => 'يكتب Brainify خطة يومية لحملتك: فكرة ونوع محتوى ونص مقترح لكل يوم. متاحة في باقة برو وبزنس.'])
@else
<form class="card" method="post" action="{{ route('planner.generate') }}" data-busy-form>
  @csrf
  <input type="hidden" name="brand_id" value="{{ $brand->id }}">
  <div class="card__head"><h2>خطة جديدة</h2><span class="badge badge--accent" style="margin-inline-start:auto">{{ $brand->name }}</span></div>
  <div class="card__body stack">
    @if(session('error'))<p class="alert alert--error" role="alert">{{ session('error') }}</p>@endif
    @if($errors->any())<p class="alert alert--error" role="alert">{{ $errors->first() }}</p>@endif
    <div class="grid-2" style="grid-template-columns: 2fr 1fr">
      <label class="field">
        <span class="field__label">الحملة أو المنتج</span>
        <input class="input" name="product" required maxlength="1500" value="{{ old('product') }}" placeholder="اسم الحملة أو المنتج وتفاصيل العرض">
      </label>
      <label class="field">
        <span class="field__label">المدة</span>
        <select class="select" name="days">
          @foreach([3, 5, 7, 10, 14, 30] as $d)<option value="{{ $d }}" @selected(old('days', 7) == $d)>{{ $d }} أيام</option>@endforeach
        </select>
      </label>
    </div>
    <div class="field">
      <span class="field__label">المنصات</span>
      <div class="options">
        @foreach(config('brainify.platforms') as $key => $p)
          <label class="option"><input type="checkbox" name="platforms[]" value="{{ $key }}" @checked(in_array($key, old('platforms', ['Instagram', 'TikTok'])))><span><svg aria-hidden="true"><use href="#p-{{ $key }}"/></svg>{{ $p['label'] }}</span></label>
        @endforeach
      </div>
    </div>
    <div class="row-between" style="flex-wrap:wrap">
      <div class="row">
        <span class="segmented">
          <label><input type="radio" name="language" value="Arabic" checked><span>العربية</span></label>
          <label><input type="radio" name="language" value="English"><span>English</span></label>
        </span>
      </div>
      <button class="btn" type="submit" data-busy-text="جارٍ إعداد الخطة..."><svg class="i" aria-hidden="true"><use href="#i-sparkles"/></svg>إنشاء الخطة</button>
    </div>
  </div>
</form>

@forelse($plans as $name => $items)
  <section class="plan">
    <div class="plan__head">
      <h2>{{ $name }}</h2>
      <span class="badge">{{ $items->where('status', 'published')->count() }} من {{ $items->count() }} منشورة</span>
      <form method="post" action="{{ route('planner.destroy', $items->first()) }}" data-confirm="هل تريد حذف الخطة كاملة؟">
        @csrf @method('delete')
        <button class="link-btn" type="submit">حذف الخطة</button>
      </form>
    </div>
    <div class="table-wrap">
      <table class="table">
        <thead><tr><th scope="col">التاريخ</th><th scope="col">المنصة</th><th scope="col">الفكرة والنص المقترح</th><th scope="col">الحالة</th><th scope="col"><span class="sr-only">إجراء</span></th></tr></thead>
        <tbody>
          @foreach($items as $item)
            <tr>
              <td class="cell-date">{{ $item->publish_date->locale('ar')->translatedFormat('j M') }}</td>
              <td><span class="platform"><svg aria-hidden="true"><use href="#p-{{ $item->platform }}"/></svg>{{ config("brainify.platforms.{$item->platform}.label", $item->platform) }}</span>@if($item->content_type)<br><span class="muted" style="font-size:12.5px">{{ $item->content_type }}</span>@endif</td>
              <td class="cell-idea"><b>{{ $item->content_idea }}</b><p>{{ $item->suggested_text }}</p></td>
              <td>
                <label class="sr-only" for="st-{{ $item->id }}">الحالة</label>
                <select class="status-select" id="st-{{ $item->id }}" data-v="{{ $item->status }}" data-status-url="{{ route('planner.status', $item) }}">
                  @foreach(config('brainify.plan_statuses') as $key => $label)<option value="{{ $key }}" @selected($item->status === $key)>{{ $label }}</option>@endforeach
                </select>
              </td>
              <td><a class="link" style="white-space:nowrap;font-size:13px" href="{{ route('studio.index', ['product' => $item->content_idea]) }}">اكتبه في الاستوديو</a></td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  </section>
@empty
  <div class="card" style="margin-top:22px">
    @include('partials.empty', ['icon' => 'i-calendar', 'title' => 'لا توجد خطط بعد', 'text' => 'اكتب اسم الحملة، واختر المنصات والمدة، وسيُعدّ Brainify خطة يومية.'])
  </div>
@endforelse
@endif
@endsection
