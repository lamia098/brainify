@extends('layouts.site')
@section('title', 'الصفحة الرئيسية')

@section('content')
{{-- HERO with a looping demo of the product ------------------------------------ --}}
<section class="hero3" aria-labelledby="hero-title">
  <svg class="spark spark--a" aria-hidden="true"><use href="#star4"/></svg>
  <svg class="spark spark--b" aria-hidden="true"><use href="#star4"/></svg>
  <svg class="spark spark--c" aria-hidden="true"><use href="#star4"/></svg>
  <div class="container hero3__grid">
    <div class="hero3__copy">
      <p class="hero3__kicker">
        <svg class="i" aria-hidden="true"><use href="#p-TikTok"/></svg><svg class="i" aria-hidden="true"><use href="#p-Snapchat"/></svg><svg class="i" aria-hidden="true"><use href="#p-X"/></svg>
        تيك توك وسناب شات وإكس
      </p>
      <h1 id="hero-title">اعرف قوة مقطعك قبل أن تنشره</h1>
      <p class="hero3__lede">ارفع المقطع واختر المنصة، ويقيّمه Brainify على ثمانية معايير تسويقية وشروط المنصة التقنية، ثم يكتب الوصف والهاشتاقات وينشره على حسابك.</p>
      <div class="hero3__cta">
        @auth
          <a class="btn btn--lg" href="{{ route('videos.index') }}">افحص مقطعًا الآن</a>
        @else
          <a class="btn btn--lg" href="{{ route('register') }}">ابدأ الفحص الأول</a>
          <a class="btn btn--lg btn--secondary" href="#review">شاهد مثال تقرير</a>
        @endauth
      </div>
      <dl class="hero3__facts">
        <div><dt>8</dt><dd>معايير تسويقية</dd></div>
        <div><dt>3</dt><dd>منصات للفحص والنشر</dd></div>
        <div><dt>5</dt><dd>منصات لكتابة المنشورات</dd></div>
      </dl>
    </div>

    <figure class="demo" data-demo data-stage="1" aria-label="عرض توضيحي متحرك: رفع مقطع، ثم فحصه، ثم كتابة الوصف، ثم نشره">
      <ol class="demo__steps" aria-hidden="true">
        <li data-step="1">رفع</li><li data-step="2">فحص</li><li data-step="3">كتابة</li><li data-step="4">نشر</li>
      </ol>
      <div class="demo__phone" aria-hidden="true">
        <div class="demo__screen">
          <div class="demo__bar"><svg class="demo__cat"><use href="#cat"/></svg><span dir="ltr">Brainify</span><em>عرض توضيحي</em></div>
          <div class="demo__video">
            <svg class="demo__play"><use href="#i-video"/></svg>
            <span class="demo__scan"></span>
            <span class="demo__progress"><i></i></span>
            <span class="demo__badge"><b data-demo-score>0</b><small>/100</small></span>
            <span class="demo__chip"><svg class="i"><use href="#p-TikTok"/></svg>تيك توك · 0:24</span>
          </div>
          <div class="demo__panel" data-panel="1">
            <p class="demo__title">جاري رفع المقطع</p>
            <p class="demo__muted"><span data-demo-pct>0</span>٪ · 9:16 · 1080p</p>
          </div>
          <div class="demo__panel" data-panel="2">
            <p class="demo__title">يفحص Brainify مقطعك</p>
            <ul class="demo__checks">
              <li><svg class="i"><use href="#i-check"/></svg>بداية تشد في أول ثانيتين</li>
              <li><svg class="i"><use href="#i-check"/></svg>الإضاءة والصوت واضحان</li>
              <li><svg class="i"><use href="#i-check"/></svg>المقاس والدقة مطابقة للمنصة</li>
              <li class="is-warn"><svg class="i"><use href="#i-alert"/></svg>أضف دعوة صريحة في الختام</li>
            </ul>
          </div>
          <div class="demo__panel" data-panel="3">
            <p class="demo__title">الوصف المقترح</p>
            <p class="demo__caption"><span data-demo-type data-text="جرّبته أسبوعًا كاملًا، وهذه النتيجة. التفاصيل في الرابط بالبايو"></span><i class="demo__caret"></i></p>
            <p class="demo__tags"><span>#تجربة</span><span>#منتجات</span><span>#السعودية</span></p>
          </div>
          <div class="demo__panel" data-panel="4">
            <p class="demo__title">النشر</p>
            <ul class="demo__pub">
              <li><svg class="i"><use href="#p-TikTok"/></svg>تيك توك<b>تم النشر</b></li>
              <li><svg class="i"><use href="#p-X"/></svg>إكس<b>تم النشر</b></li>
              <li><svg class="i"><use href="#p-Snapchat"/></svg>سناب شات<b class="is-soft">جاهز للتحميل</b></li>
            </ul>
          </div>
        </div>
      </div>
      <img class="demo__peek" src="{{ asset('img/cat.png') }}" alt="" width="533" height="409">
    </figure>
  </div>
  <div class="wave wave--white" aria-hidden="true"></div>
</section>

{{-- HOW --------------------------------------------------------------------- --}}
<div class="orn-band" aria-hidden="true"></div>

<section class="section section--tight" id="how">
  <div class="container">
    <div class="section__head section__head--center">
      <h2>أربع خطوات وينطلق مقطعك</h2>
    </div>
    <ol class="tcards">
      <li class="tcard"><span class="tcard__no">1</span><h3>أنشئ حسابك</h3><p>واستلم إيصال الترحيب باسمك، ثم أضف علامتك التجارية.</p></li>
      <li class="tcard"><span class="tcard__no">2</span><h3>اربط حساباتك</h3><p>تسجيل دخول آمن من المنصة نفسها، وتلغي الربط متى شئت.</p></li>
      <li class="tcard"><span class="tcard__no">3</span><h3>ارفع وافحص</h3><p>اختر المنصة، واستلم تقريرًا كاملًا مع وصف وهاشتاقات مقترحة.</p></li>
      <li class="tcard"><span class="tcard__no">4</span><h3>انشر وتابع</h3><p>انشر من Brainify وتابع حالة المقطع حتى يظهر على حسابك.</p></li>
    </ol>
  </div>
</section>

<div class="ribbon" dir="ltr" aria-hidden="true">
  <div class="ribbon__track">
    @for($i = 0; $i < 2; $i++)
      <span class="ribbon__script">Brainify</span><svg><use href="#star4"/></svg><span>TikTok</span><svg><use href="#star4"/></svg><span class="ribbon__script">Brainify</span><svg><use href="#star4"/></svg><span>Snapchat</span><svg><use href="#star4"/></svg><span class="ribbon__script">Brainify</span><svg><use href="#star4"/></svg><span>X</span><svg><use href="#star4"/></svg>
    @endfor
  </div>
</div>

{{-- SAMPLE REPORT ------------------------------------------------------------ --}}
<section class="blush" id="review">
  <div class="wave wave--blush-top" aria-hidden="true"></div>
  <div class="container report-demo">
    <div class="section__head">
      <h2>تقييم يقول لك ماذا تغيّر، لا مجرد رقم</h2>
      <p class="section__lede">يشاهد Brainify لقطات من بداية المقطع ووسطه، ويستمع للتعليق الصوتي، ويقارن كل ذلك بهوية علامتك وهدف المقطع.</p>
      <ul class="ticks">
        <li><svg class="i" aria-hidden="true"><use href="#i-check"/></svg>شروط كل منصة الإلزامية: المدة والدقة والاتجاه والصيغة ومعدل الإطارات</li>
        <li><svg class="i" aria-hidden="true"><use href="#i-check"/></svg>قياس الإضاءة والوضوح وحركة أول 3 ثوانٍ ومستوى الصوت</li>
        <li><svg class="i" aria-hidden="true"><use href="#i-check"/></svg>وصف وهاشتاقات مقترحة بلهجة جمهورك وطول المنصة</li>
      </ul>
    </div>

    <figure class="report-sample" aria-label="مثال توضيحي لتقرير">
      <div class="report-sample__head">
        <div class="ring ring--sm" style="--p:72"><span>72</span></div>
        <div><b>جيد مع تحسينات</b><span>مثال توضيحي لشكل التقرير.</span></div>
      </div>
      <div class="report-sample__rows">
        @foreach([['قوة البداية', 54, 'الشعار يظهر وحده في أول ثانيتين. ابدأ بلقطة المنتج وهو يُستخدم.'], ['وضوح الرسالة', 82, 'المنتج والعرض واضحان في الصورة والصوت.'], ['التوافق مع الهوية', 88, 'الألوان والنبرة مطابقة لهوية العلامة المحفوظة.'], ['الدعوة لاتخاذ إجراء', 46, 'لا يوجد طلب صريح. اختم بخطوة واضحة: زُر، اطلب، جرّب.']] as [$label, $score, $note])
          <div class="crit">
            <div class="crit__top"><b>{{ $label }}</b><span class="crit__score crit__score--{{ $score >= 80 ? 'good' : ($score >= 60 ? 'mid' : 'low') }}">{{ $score }}</span></div>
            <div class="bar"><i style="--w: {{ $score }}%"></i></div>
            <p>{{ $note }}</p>
          </div>
        @endforeach
      </div>
      <div class="report-sample__caption">
        <span>الوصف المقترح</span>
        <p>يكتبه Brainify بلهجة جمهورك وحسب طول المنصة: حتى 2200 حرف على تيك توك، وجملة قصيرة على سناب شات، وأقل من 280 حرفًا على إكس.</p>
      </div>
    </figure>
  </div>
  <div class="wave wave--white" aria-hidden="true"></div>
</section>

{{-- FEATURES ---------------------------------------------------------------- --}}
<section class="section section--tight" id="features">
  <div class="container">
    <div class="section__head section__head--center">
      <h2>من الفكرة إلى المنشور، في مكان واحد</h2>
    </div>
    <div class="fcards">
      @foreach([
        ['i-gauge', 'فحص المقاطع', 'درجة من 100 مع ملاحظة لكل معيار، وتنبيه واضح إذا كان في المقطع ما يمنع نشره.'],
        ['i-send', 'نشر من مكان واحد', 'نشر مباشر على تيك توك وإكس مع متابعة الحالة، وتحميل جاهز مع الوصف لسناب شات.'],
        ['i-tag', 'هوية لكل علامة', 'النبرة والجمهور واللهجة والرسالة محفوظة، وكل تقييم ومنشور يُبنى عليها.'],
        ['i-layers', 'منشورات لخمس منصات', 'فكرة واحدة تتحول إلى منشور لانستقرام وتيك توك وإكس ولينكدإن وسناب شات.'],
        ['i-calendar', 'خطط محتوى', 'خطة يومية بالفكرة ونوع المحتوى والنص المقترح، مع متابعة حالة كل يوم.'],
        ['i-library', 'مكتبة وتقارير', 'كل ما كُتب ونُشر محفوظ ومصنّف، وقابل للبحث حسب العلامة والمنصة.'],
      ] as [$icon, $title, $text])
        <article class="fcard frame">
          <span class="fcard__icon"><svg aria-hidden="true"><use href="#{{ $icon }}"/></svg></span>
          <h3>{{ $title }}</h3>
          <p>{{ $text }}</p>
        </article>
      @endforeach
    </div>
  </div>
</section>

<div class="orn-band" aria-hidden="true"></div>

{{-- PLANS ----------------------------------------------------------------- --}}
<section class="section section--tight" id="pricing">
  <div class="container">
    <div class="section__head section__head--center">
      <h2>باقات تناسب حجم شغلك</h2>
      <p class="section__lede">ابدأ مجانًا، ورقِّ باقتك متى احتجت فحوصًا ومنشورات أكثر.</p>
    </div>
    @include('partials.pricing', ['plans' => config('brainify.plans'), 'current' => auth()->user()?->currentPlan()])
  </div>
</section>

{{-- CTA (night, like the identity background) -------------------------------- --}}
<section class="night">
  <div class="container">
    <div class="night-frame">
      <div class="night-frame__in">
        <svg class="spark spark--w1" aria-hidden="true"><use href="#star4"/></svg>
        <svg class="spark spark--w2" aria-hidden="true"><use href="#star4"/></svg>
        <svg class="night__cat" aria-hidden="true"><use href="#cat"/></svg>
        <h2>مقطعك القادم يستحق أن يلمع</h2>
        <p>أنشئ حسابك، واربط منصاتك، وارفع أول مقطع.</p>
        @auth
          <a class="btn btn--lg btn--light" href="{{ route('videos.index') }}">افحص مقطعًا</a>
        @else
          <a class="btn btn--lg btn--light" href="{{ route('register') }}">أنشئ حسابك</a>
        @endauth
      </div>
    </div>
  </div>
</section>
@endsection
