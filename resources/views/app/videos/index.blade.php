@extends('layouts.app')
@section('title', 'فحص المقاطع')
@section('heading', 'فحص المقاطع')

@section('content')
<p class="page-intro">ارفع المقطع قبل نشره واختر المنصة: يقيّم Brainify جودته التسويقية ويفحص شروط المنصة التقنية، ويقترح الوصف والهاشتاقات، ثم تنشره من هنا.</p>

<div class="video-top">
  @if(! $brand)
    <div class="card">@include('partials.empty', ['icon' => 'i-tag', 'title' => 'أضف علامة تجارية أولًا', 'text' => 'يُقيَّم المقطع حسب نبرة علامتك وجمهورها.', 'action' => ['إضافة علامة تجارية', route('brands.index')]])</div>
  @else
  <form class="card upload" method="post" action="{{ route('videos.store') }}" enctype="multipart/form-data" data-upload-form>
    @csrf
    <div class="card__head"><h2>فحص مقطع جديد</h2><span class="badge badge--accent" style="margin-inline-start:auto">{{ $brand->name }}</span></div>
    <div class="card__body stack">
      <input type="hidden" name="brand_id" value="{{ $brand->id }}">
      @if($errors->any())<p class="alert alert--error" role="alert">{{ $errors->first() }}</p>@endif

      <div class="field">
        <span class="field__label">المنصة</span>
        <div class="platform-pick" role="radiogroup" aria-label="المنصة">
          @foreach(\App\Models\Video::PLATFORMS as $key => $p)
            <label class="platform-opt">
              <input type="radio" name="platform" value="{{ $key }}" @checked($loop->first) required>
              <span><svg aria-hidden="true"><use href="#{{ $p['icon'] }}"/></svg><b>{{ $p['label'] }}</b><small>{{ ['tiktok' => '3 ث إلى 10 د — نشر مباشر', 'snapchat' => '5 إلى 60 ث، عمودي — تحميل', 'x' => 'حتى 140 ث — نشر مباشر'][$key] }}</small></span>
            </label>
          @endforeach
        </div>
      </div>

      <label class="dropzone" data-dropzone>
        <input type="file" name="video" accept="video/mp4,video/quicktime,video/webm,.mp4,.mov,.webm" required data-file>
        <span class="dropzone__icon"><svg aria-hidden="true"><use href="#i-upload"/></svg></span>
        <b data-file-name>اسحب المقطع هنا أو اختر ملفًا</b>
        <span data-file-meta>MP4 أو MOV أو WebM، حتى {{ config('brainify.video.max_mb') }} ميجابايت.</span>
        <span class="progress" hidden data-progress><i></i></span>
      </label>
      <div class="grid-2">
        <label class="field"><span class="field__label">هدف المقطع</span>
          <select class="select" name="goal">@foreach(config('brainify.goals') as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach</select>
        </label>
        <label class="field"><span class="field__label">وصف مبدئي <span class="muted">(اختياري)</span></span>
          <input class="input" name="caption" maxlength="2200" placeholder="سيقترح Brainify وصفًا إن تركته فارغًا">
        </label>
      </div>
      <button class="btn btn--lg btn--block" type="submit" data-upload-btn><svg class="i" aria-hidden="true"><use href="#i-gauge"/></svg><span>ارفع وافحص المقطع</span></button>
    </div>
  </form>
  @endif

  <aside class="card">
    <div class="card__head"><h2>حسابات النشر</h2></div>
    <div class="card__body stack">
      @include('partials.connections', ['account' => $account, 'xAccount' => $xAccount])
      @unless(config('brainify.tiktok.audited'))
        <p class="note"><svg class="i" aria-hidden="true"><use href="#i-alert"/></svg>تيك توك: إلى أن تعتمد تيك توك تطبيق Brainify، تُنشر المقاطع بخصوصية «أنا فقط» ويجب أن يكون الحساب خاصًا.</p>
      @endunless
    </div>
  </aside>
</div>

<h2 class="section-title">المقاطع</h2>
@if($videos->isEmpty())
  <div class="card">@include('partials.empty', ['icon' => 'i-video', 'title' => 'لا توجد مقاطع بعد', 'text' => 'ارفع أول مقطع وسيظهر هنا مع درجته وحالة نشره.'])</div>
@else
  <div class="table-wrap">
    <table class="table">
      <thead><tr><th scope="col">المقطع</th><th scope="col">المنصة</th><th scope="col">العلامة</th><th scope="col">الدرجة</th><th scope="col">الحالة</th><th scope="col">التاريخ</th></tr></thead>
      <tbody>
        @foreach($videos as $v)
          <tr>
            <td><a class="video-link" href="{{ route('videos.show', $v) }}"><span class="video-link__icon"><svg aria-hidden="true"><use href="#i-video"/></svg></span><span><b dir="auto">{{ \Illuminate\Support\Str::limit($v->original_name, 40) }}</b><small>{{ $v->duration ? round($v->duration).' ثانية — ' : '' }}{{ number_format($v->size / 1048576, 1) }} م.ب</small></span></a></td>
            <td><span class="platform"><svg class="i" style="width:15px;height:15px" aria-hidden="true"><use href="#{{ $v->platformIcon() }}"/></svg>{{ $v->platformLabel() }}</span></td>
            <td>{{ $v->brand?->name ?? '—' }}</td>
            <td>@if($v->score !== null)<span class="score-pill score-pill--{{ $v->scoreTone() }}">{{ $v->score }}</span>@else<span class="muted">—</span>@endif</td>
            <td><span class="status status--{{ $v->status }}">{{ $v->statusLabel() }}</span></td>
            <td class="muted" style="white-space:nowrap">{{ $v->created_at->locale('ar')->diffForHumans() }}</td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>
  @if($videos->hasPages())
    <nav class="pager" aria-label="الصفحات">
      @if($videos->previousPageUrl())<a class="btn btn--secondary btn--sm" href="{{ $videos->previousPageUrl() }}">السابق</a>@endif
      <span>صفحة {{ $videos->currentPage() }} من {{ $videos->lastPage() }}</span>
      @if($videos->nextPageUrl())<a class="btn btn--secondary btn--sm" href="{{ $videos->nextPageUrl() }}">التالي</a>@endif
    </nav>
  @endif
@endif
@endsection
