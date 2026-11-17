@extends('layouts.app')
@section('title', 'المصمم')
@section('heading', 'المصمم')

@section('content')
@if($brands->isEmpty())
  @include('partials.empty', ['icon' => 'i-tag', 'title' => 'أضف علامتك التجارية أولًا', 'text' => 'المصمم يستخدم اسم علامتك ولونها ونبرتها في كل تصميم.', 'action' => ['إضافة علامة تجارية', route('brands.index')]])
@else
<div class="designer" data-designer>
  <section class="card designer__form">
    <div class="designer__tabs" role="tablist" aria-label="نوع التصميم">
      <button type="button" role="tab" aria-selected="true" data-tab="image"><svg class="i" aria-hidden="true"><use href="#i-layers"/></svg>تصميم منشور</button>
      <button type="button" role="tab" aria-selected="false" data-tab="motion"><svg class="i" aria-hidden="true"><use href="#i-sparkles"/></svg>موشن جرافيكس</button>
      <button type="button" role="tab" aria-selected="false" data-tab="sora"><svg class="i" aria-hidden="true"><use href="#i-video"/></svg>فيديو AI @unless($canSora)<svg class="i" aria-label="مقفلة"><use href="#i-lock"/></svg>@endunless</button>
    </div>

    <div class="card__body">
      <label class="field">
        <span class="field__label">العلامة التجارية</span>
        <select class="select" data-d-brand>
          @foreach($brands as $b)
            <option value="{{ $b->id }}" data-color="{{ $b->color }}" @selected($brand && $brand->id === $b->id)>{{ $b->name }}</option>
          @endforeach
        </select>
      </label>

      <label class="field">
        <span class="field__label" data-d-idea-label>فكرة التصميم</span>
        <textarea class="textarea" rows="3" maxlength="1000" data-d-idea placeholder="مثال: عرض نهاية الأسبوع على القهوة المختصة، خصم 20٪"></textarea>
      </label>

      <div data-pane="image">
        <div class="grid-2">
          <div class="field">
            <span class="field__label">المقاس</span>
            <div class="segmented" role="radiogroup" aria-label="المقاس">
              <label><input type="radio" name="d-format" value="square" checked><span>منشور مربع</span></label>
              <label><input type="radio" name="d-format" value="story"><span>ستوري عمودي</span></label>
            </div>
          </div>
          <div class="field">
            <span class="field__label">القالب</span>
            <div class="segmented" role="radiogroup" aria-label="القالب">
              @foreach($templates as $key => $label)
                <label><input type="radio" name="d-template" value="{{ $key }}" @checked($loop->first)><span>{{ $label }}</span></label>
              @endforeach
            </div>
          </div>
        </div>
        <label class="check"><input type="checkbox" data-d-with-image checked> <span>ارسم صورة بالذكاء الاصطناعي (بدون كتابة داخلها)</span></label>
        <button class="btn btn--lg designer__go" type="button" data-d-go="image"><svg class="i" aria-hidden="true"><use href="#i-sparkles"/></svg><span>صمّم</span></button>
      </div>

      <div data-pane="motion" hidden>
        <p class="muted designer__hint">يكتب Brainify مشاهد قصيرة ويحرّكها بألوان علامتك، وتنزّلينها فيديو عمودي جاهز لتيك توك وسناب.</p>
        <button class="btn btn--lg designer__go" type="button" data-d-go="motion"><svg class="i" aria-hidden="true"><use href="#i-sparkles"/></svg><span>اكتب الموشن</span></button>
      </div>

      <div data-pane="sora" hidden>
        @if($canSora)
          <label class="field">
            <span class="field__label">المدة</span>
            <select class="select" data-d-seconds><option value="4">4 ثواني</option><option value="8" selected>8 ثواني</option><option value="12">12 ثانية</option></select>
          </label>
          <p class="muted designer__hint">فيديو كامل يولّده الذكاء الاصطناعي (Sora). ياخذ من دقيقة إلى بضع دقائق، وتقدرين تكملين شغلك وهو يشتغل.</p>
          <button class="btn btn--lg designer__go" type="button" data-d-go="sora"><svg class="i" aria-hidden="true"><use href="#i-video"/></svg><span>ولّد الفيديو</span></button>
        @else
          @include('partials.locked', ['title' => 'فيديو AI 🔒', 'text' => 'فيديو كامل يولّده الذكاء الاصطناعي من فكرتك. متاح في باقة بزنس.'])
        @endif
      </div>

      <p class="designer__error" role="alert" data-d-error hidden></p>
    </div>
  </section>

  <section class="card designer__stage" aria-live="polite">
    <div class="designer__canvas" data-d-stage>
      <div class="designer__empty" data-d-empty>
        <svg class="i" aria-hidden="true"><use href="#i-layers"/></svg>
        <p>اكتبي فكرة واضغطي «صمّم»، ويطلع التصميم هنا.</p>
      </div>
      <div class="designer__busy" data-d-busy hidden><span class="spinner"></span><p data-d-busy-text>يصمّم Brainify…</p></div>
      <canvas data-d-canvas hidden></canvas>
      <video data-d-video controls playsinline hidden></video>
    </div>
    <div class="designer__actions" data-d-actions hidden>
      <button class="btn" type="button" data-d-download><svg class="i" aria-hidden="true"><use href="#i-upload"/></svg><span>تحميل</span></button>
      <button class="btn btn--secondary" type="button" data-d-replay hidden><span>إعادة التشغيل</span></button>
      <button class="btn btn--secondary" type="button" data-d-export hidden><span>تصدير الفيديو</span></button>
    </div>
  </section>

  <section class="designer__gallery">
    <h2 class="section-title">تصاميمك</h2>
    <ul class="designer__grid" data-d-gallery></ul>
    <p class="muted" data-d-gallery-empty @if($designs->isNotEmpty()) hidden @endif>ما فيه تصاميم للحين.</p>
  </section>
</div>

<script type="application/json" id="designer-data">@json(['designs' => $designs, 'urls' => ['image' => route('designer.design'), 'motion' => route('designer.motion'), 'sora' => route('designer.sora')]], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)</script>
@endif
@endsection
