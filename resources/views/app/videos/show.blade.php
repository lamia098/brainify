@extends('layouts.app')
@section('title', 'تقرير المقطع')
@section('heading', 'تقرير المقطع')
@section('actions')
  <span class="badge"><svg class="i" style="width:14px;height:14px" aria-hidden="true"><use href="#{{ $video->platformIcon() }}"/></svg>{{ $video->platformLabel() }}</span>
  <a class="btn btn--ghost" href="{{ route('videos.index') }}">كل المقاطع</a>
@endsection

@php
  $r = $video->report ?? [];
  $tone = fn ($s) => $s >= 80 ? 'good' : ($s >= 60 ? 'mid' : 'low');
  $blocked = data_get($r, 'verdict.level') === 'blocked';
  $suggested = trim((data_get($r, 'suggested_caption') ?? '').(empty($r['suggested_hashtags']) ? '' : "\n\n".collect($r['suggested_hashtags'])->map(fn ($h) => '#'.$h)->implode(' ')));
  $privacyLabels = config('brainify.privacy_labels');
@endphp

@section('content')
@if(session('error'))<p class="alert alert--error" role="alert" style="margin-bottom:18px">{{ session('error') }}</p>@endif

<div class="vshow">
  {{-- ================= main column ================= --}}
  <div class="vshow__main">

    @if($video->status === 'uploaded')
      {{-- review runs right after upload --}}
      <section class="card analyzing" data-review="{{ route('videos.review', $video) }}">
        <div class="analyzing__head">
          <span class="spinner" aria-hidden="true"></span>
          <div><h2>جارٍ فحص المقطع</h2><p class="muted">يستغرق عادة أقل من دقيقة. لا تغلق الصفحة.</p></div>
        </div>
        <ol class="analyzing__steps" data-steps>
          <li class="is-on">قراءة الملف وفحص شروط {{ $video->platformLabel() }}</li>
          <li>استخراج لقطات من البداية والوسط</li>
          <li>الاستماع للتعليق الصوتي</li>
          <li>تقييم المعايير التسويقية الثمانية</li>
          <li>كتابة الوصف والهاشتاقات المقترحة</li>
        </ol>
        <p class="alert alert--error" hidden data-review-error role="alert"></p>
        <button class="btn btn--secondary" type="button" hidden data-review-retry>إعادة المحاولة</button>
      </section>
    @else
      {{-- ---------- score header ---------- --}}
      <section class="card verdict verdict--{{ data_get($r, 'verdict.level', 'improve') }}">
        <div class="ring ring--lg" style="--p: {{ (int) $video->score }}"><span>{{ (int) $video->score }}</span><small>/100</small></div>
        <div class="verdict__text">
          <span class="verdict__label">{{ data_get($r, 'verdict.label') }}</span>
          <h2>{{ data_get($r, 'summary') }}</h2>
          <p class="muted">{{ data_get($r, 'verdict.text') }}</p>
          <div class="verdict__subs">
            <span>التسويق <b>{{ data_get($r, 'creative_score') }}</b></span>
            <span>التقنية <b>{{ data_get($r, 'technical_score') }}</b></span>
            <span>{{ data_get($r, 'media.duration') }} ثانية — {{ data_get($r, 'media.width') }}×{{ data_get($r, 'media.height') }}</span>
          </div>
        </div>
      </section>

      {{-- ---------- marketing criteria ---------- --}}
      <section class="card">
        <div class="card__head"><h2>المعايير التسويقية</h2></div>
        <div class="crit-grid">
          @foreach(data_get($r, 'criteria', []) as $c)
            <div class="crit">
              <div class="crit__top"><b>{{ $c['label'] }}</b><span class="crit__score crit__score--{{ $tone($c['score']) }}">{{ $c['score'] }}</span></div>
              <div class="bar"><i style="--w: {{ $c['score'] }}%"></i></div>
              <p>{{ $c['note'] }}</p>
            </div>
          @endforeach
        </div>
      </section>

      <div class="two-col">
        <section class="card">
          <div class="card__head"><h2>أهم التحسينات</h2></div>
          <ol class="improve">
            @foreach(data_get($r, 'improvements', []) as $tip)<li>{{ $tip }}</li>@endforeach
          </ol>
        </section>
        <section class="card">
          <div class="card__head"><h2>نقاط القوة</h2></div>
          <ul class="ticks ticks--card">
            @foreach(data_get($r, 'strengths', []) as $s)<li><svg class="i" aria-hidden="true"><use href="#i-check"/></svg>{{ $s }}</li>@endforeach
          </ul>
        </section>
      </div>

      {{-- ---------- technical checks ---------- --}}
      <section class="card">
        <div class="card__head"><h2>شروط {{ $video->platformLabel() }} التقنية</h2></div>
        <ul class="checks">
          @foreach(data_get($r, 'checks', []) as $chk)
            <li class="check-row check-row--{{ $chk['status'] }}">
              <span class="check-row__icon"><svg aria-hidden="true"><use href="#{{ $chk['status'] === 'pass' ? 'i-check' : ($chk['status'] === 'fail' ? 'i-x' : 'i-alert') }}"/></svg></span>
              <b>{{ $chk['label'] }}</b><span>{{ $chk['detail'] }}</span>
            </li>
          @endforeach
        </ul>
      </section>

      @if(data_get($r, 'transcript'))
        <details class="card transcript">
          <summary>النص المنطوق في المقطع</summary>
          <p>{{ $r['transcript'] }}</p>
        </details>
      @endif
    @endif
  </div>

  {{-- ================= side column ================= --}}
  <aside class="vshow__side">
    <div class="preview">
      <video src="{{ route('videos.file', $video) }}" controls playsinline preload="metadata"></video>
    </div>
    <p class="preview__meta"><span dir="auto">{{ $video->original_name }}</span><span>{{ $video->brand?->name }}</span></p>

    @if(in_array($video->status, ['publishing', 'processing', 'published'], true) || ($video->status === 'failed' && $video->publish_id))
      {{-- ---------- publishing tracker ---------- --}}
      <section class="card tracker" data-status="{{ $video->status }}" data-tracker="{{ route('videos.status', $video) }}" data-done="{{ in_array($video->status, ['published', 'failed'], true) ? '1' : '0' }}">
        <div class="card__head"><h2>النشر على {{ $video->platformLabel() }}</h2></div>
        <ol class="tracker__steps">
          <li class="is-done">تم إرسال الطلب</li>
          <li class="{{ in_array($video->status, ['processing', 'published'], true) ? 'is-done' : 'is-on' }}" data-t="upload">رفع الملف إلى {{ $video->platformLabel() }}</li>
          <li class="{{ $video->status === 'published' ? 'is-done' : ($video->status === 'processing' ? 'is-on' : '') }}" data-t="process">معالجة {{ $video->platformLabel() }} للمقطع</li>
          <li class="{{ $video->status === 'published' ? 'is-done' : '' }}" data-t="live">منشور على الحساب</li>
        </ol>
        <p class="alert alert--error" @if($video->status !== 'failed') hidden @endif data-tracker-error role="alert">{{ $video->error }}</p>
        <p class="alert alert--ok" @if($video->status !== 'published') hidden @endif data-tracker-ok role="status">
          @if($video->platform === 'x')نُشر المقطع على حسابك في إكس.@else نُشر المقطع على حسابك بخصوصية «{{ $privacyLabels[$video->privacy_level] ?? $video->privacy_level }}». قد يستغرق ظهوره بضع دقائق.@endif
        </p>
        @if($video->status === 'published' && $video->post_url)
          <p style="padding:0 20px 18px"><a class="btn btn--secondary btn--block" href="{{ $video->post_url }}" target="_blank" rel="noopener"><svg class="i" aria-hidden="true"><use href="#i-external"/></svg>عرض المنشور</a></p>
        @endif
        @if($video->status === 'failed')
          <p style="padding:0 20px 18px"><a class="btn btn--secondary btn--block" href="{{ route('videos.show', $video) }}">المحاولة مجددًا</a></p>
        @endif
      </section>
    @elseif($video->status !== 'uploaded' && in_array($video->platform, ['tiktok', 'x'], true) && ! auth()->user()->allows('publish'))
      @include('partials.locked', ['title' => 'النشر المباشر 🔒', 'text' => 'النشر من Brainify على تيك توك وإكس متاح في باقة برو وبزنس. تقدرين تنسخين الوصف وتنزّلين المقطع وتنشرينه بنفسك.'])
    @elseif($video->status !== 'uploaded' && $video->platform === 'tiktok')
      {{-- ---------- TikTok: panel built from creator info (TikTok UX guidelines) ---------- --}}
      <section class="card publish">
        <div class="card__head"><h2>النشر على تيك توك</h2></div>
        <div class="card__body">
          @if(! $account)
            <div class="connection">
              <span class="connection__avatar connection__avatar--ph"><svg aria-hidden="true"><use href="#p-TikTok"/></svg></span>
              <div class="connection__info"><b>تيك توك</b><span>اربط حسابك لنشر المقطع مباشرة.</span></div>
              <a class="btn btn--sm" href="{{ route('tiktok.connect') }}">ربط</a>
            </div>
          @elseif($creatorError)
            <p class="alert alert--error" role="alert">{{ $creatorError }}</p>
          @elseif($creator)
            @if($video->status === 'failed' && $video->error)<p class="alert alert--error" role="alert" style="margin-bottom:14px">{{ $video->error }}</p>@endif
            <form class="stack" method="post" action="{{ route('videos.publish', $video) }}" data-publish-form>
              @csrf
              <div class="creator">
                @if(! empty($creator['creator_avatar_url']))<img src="{{ $creator['creator_avatar_url'] }}" alt="" width="36" height="36" referrerpolicy="no-referrer">@endif
                <span>سيُنشر على حساب <b>{{ $creator['creator_nickname'] ?? $creator['creator_username'] ?? $account->display_name }}</b></span>
              </div>

              <label class="field">
                <span class="row-between"><span class="field__label">الوصف</span><span class="field__hint" data-count-for="caption">0 / 2200</span></span>
                <textarea class="textarea" name="caption" id="caption" maxlength="2200" rows="6" data-counted>{{ old('caption', $video->caption ?: $suggested) }}</textarea>
                @if($suggested && $video->caption)<button class="link-btn" type="button" style="color:var(--accent);justify-self:start" data-use-suggested="{{ $suggested }}">استخدم الوصف المقترح</button>@endif
              </label>

              <label class="field">
                <span class="field__label">من يمكنه المشاهدة؟</span>
                <select class="select" name="privacy_level" required>
                  <option value="" disabled @selected(! old('privacy_level'))>اختر مستوى الخصوصية</option>
                  @foreach($creator['privacy_level_options'] ?? [] as $opt)
                    <option value="{{ $opt }}" @selected(old('privacy_level') === $opt)>{{ $privacyLabels[$opt] ?? $opt }}</option>
                  @endforeach
                </select>
              </label>

              <fieldset class="field" style="border:0;padding:0;margin:0">
                <legend class="field__label" style="margin-bottom:6px">السماح للمشاهدين بـ</legend>
                <div class="toggles">
                  @foreach(['allow_comment' => ['التعليق', 'comment_disabled'], 'allow_duet' => ['الديو', 'duet_disabled'], 'allow_stitch' => ['الستيتش', 'stitch_disabled']] as $name => [$label, $flag])
                    @php($off = ! empty($creator[$flag]))
                    <label class="check {{ $off ? 'is-disabled' : '' }}"><input type="checkbox" name="{{ $name }}" value="1" @disabled($off) @checked(old($name))> {{ $label }}@if($off)<small class="muted"> (معطّل في إعدادات حسابك)</small>@endif</label>
                  @endforeach
                </div>
              </fieldset>

              <div class="disclose">
                <label class="switch-row">
                  <span><b>الإفصاح عن محتوى تجاري</b><small>فعّله إذا كان المقطع يروّج لعلامة أو منتج أو خدمة.</small></span>
                  <input type="checkbox" class="switch" name="disclose" value="1" @checked(old('disclose')) data-disclose>
                </label>
                <div class="disclose__body" @if(! old('disclose')) hidden @endif data-disclose-body>
                  <label class="check"><input type="checkbox" name="brand_organic" value="1" @checked(old('brand_organic'))> <span><b>علامتك التجارية</b><br><small class="muted">تروّج لنفسك أو لعملك. سيُوسم المقطع بـ «محتوى ترويجي».</small></span></label>
                  <label class="check"><input type="checkbox" name="brand_content" value="1" @checked(old('brand_content')) data-branded> <span><b>محتوى ممول</b><br><small class="muted">تروّج لجهة أخرى مقابل أجر. سيُوسم بـ «شراكة مدفوعة» ولا يمكن أن يكون خاصًا.</small></span></label>
                </div>
              </div>

              <label class="check"><input type="checkbox" name="is_aigc" value="1" @checked(old('is_aigc'))> المقطع مُنشأ بالذكاء الاصطناعي</label>

              <label class="check consent">
                <input type="checkbox" name="consent" value="1" required>
                <span>بالنشر، أوافق على <a class="link" href="https://www.tiktok.com/legal/page/global/music-usage-confirmation/en" target="_blank" rel="noopener">تأكيد استخدام الموسيقى</a> في تيك توك<span data-bc-consent hidden> و<a class="link" href="https://www.tiktok.com/legal/page/global/bc-policy/en" target="_blank" rel="noopener">سياسة المحتوى الممول</a></span>.</span>
              </label>

              @if($blocked)
                <p class="alert alert--error">أصلح المشاكل التقنية المعلّمة في التقرير قبل النشر.</p>
              @endif
              <button class="btn btn--lg btn--block" type="submit" @disabled($blocked) data-publish-btn><svg class="i" aria-hidden="true"><use href="#i-send"/></svg>انشر على تيك توك</button>
              <p class="field__hint" style="text-align:center">قد يستغرق ظهور المقطع على حسابك بضع دقائق بعد النشر.</p>
            </form>
          @endif
        </div>
      </section>
    @elseif($video->status !== 'uploaded' && $video->platform === 'x')
      {{-- ---------- X ---------- --}}
      <section class="card publish">
        <div class="card__head"><h2>النشر على إكس</h2></div>
        <div class="card__body">
          @if(! $account)
            <div class="connection">
              <span class="connection__avatar connection__avatar--ph"><svg aria-hidden="true"><use href="#p-X"/></svg></span>
              <div class="connection__info"><b>إكس</b><span>اربط حسابك لنشر المقطع مباشرة.</span></div>
              <a class="btn btn--sm" href="{{ route('x.connect') }}">ربط</a>
            </div>
          @else
            @if($video->status === 'failed' && $video->error)<p class="alert alert--error" role="alert" style="margin-bottom:14px">{{ $video->error }}</p>@endif
            <form class="stack" method="post" action="{{ route('videos.publish', $video) }}" data-publish-form>
              @csrf
              <div class="creator"><span>سيُنشر على حساب <b dir="ltr">{{ '@'.$account->username }}</b></span></div>
              <label class="field">
                <span class="row-between"><span class="field__label">نص المنشور</span><span class="field__hint" data-count-for="caption" data-max="280">0 / 280</span></span>
                <textarea class="textarea" name="caption" id="caption" maxlength="280" rows="5" required data-counted data-max="280">{{ old('caption', mb_substr($video->caption ?: $suggested, 0, 280)) }}</textarea>
                @if($suggested && $video->caption)<button class="link-btn" type="button" style="color:var(--accent);justify-self:start" data-use-suggested="{{ mb_substr($suggested, 0, 280) }}">استخدم الوصف المقترح</button>@endif
              </label>
              @if($blocked)<p class="alert alert--error">أصلح المشاكل التقنية المعلّمة في التقرير قبل النشر.</p>@endif
              <button class="btn btn--lg btn--block" type="submit" @disabled($blocked) data-publish-btn><svg class="i" aria-hidden="true"><use href="#i-send"/></svg>انشر على إكس</button>
            </form>
          @endif
        </div>
      </section>
    @elseif($video->status !== 'uploaded')
      {{-- ---------- Snapchat: no open publishing API, so download + copy ---------- --}}
      <section class="card publish">
        <div class="card__head"><h2>النشر على سناب شات</h2></div>
        <div class="card__body stack">
          <p class="note"><svg class="i" aria-hidden="true"><use href="#i-alert"/></svg>سناب شات لا تسمح بالنشر المباشر إلا للتطبيقات المعتمدة لديها. حمّل المقطع وانسخ الوصف، ثم انشره من تطبيق سناب في Spotlight.</p>
          <label class="field">
            <span class="field__label">الوصف المقترح</span>
            <textarea class="textarea" id="caption" rows="4" readonly>{{ $video->caption ?: $suggested }}</textarea>
          </label>
          <div class="row">
            <a class="btn" href="{{ route('videos.file', ['video' => $video, 'download' => 1]) }}"><svg class="i" aria-hidden="true"><use href="#i-upload" style="transform:rotate(180deg);transform-origin:center"/></svg>تحميل المقطع</a>
            <button class="btn btn--secondary" type="button" data-copy-text="#caption"><svg class="i" aria-hidden="true"><use href="#i-copy"/></svg>نسخ الوصف</button>
          </div>
        </div>
      </section>
    @endif

    @unless($video->isLocked())
      <form method="post" action="{{ route('videos.destroy', $video) }}" data-confirm="حذف المقطع وتقريره من Brainify؟" style="text-align:center;margin-top:14px">
        @csrf @method('delete')
        <button class="link-btn" type="submit">حذف المقطع</button>
      </form>
    @endunless
  </aside>
</div>
@endsection
