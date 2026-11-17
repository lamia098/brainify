<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>@include('partials.head')</head>
<body>
  @include('partials.sprite')
  @php
    $current = request()->route()?->getName() ?? '';
    $user = auth()->user();
    $navBrands = $user->brands()->orderBy('name')->get(['id', 'name']);
    $navActive = session('brand_id') ?? $navBrands->first()?->id;
    $designer = $user->canSeeDesigner();
    $nav = [
      ['dashboard', 'لوحة التحكم', 'i-dashboard', 'dashboard'],
      ['videos.index', 'فحص المقاطع', 'i-video', 'videos'],
      ['studio.index', 'الاستوديو', 'i-pen', 'studio'],
      ...($designer ? [['designer.index', 'المصمم', 'i-layers', 'designer']] : []),
      ['planner.index', 'خطة المحتوى', 'i-calendar', 'planner'],
      ['library.index', 'المكتبة', 'i-library', 'library'],
    ];
    $tabs = [
      ['dashboard', 'الرئيسية', 'i-dashboard', 'dashboard'],
      ['videos.index', 'الفحص', 'i-video', 'videos'],
      ['studio.index', 'الاستوديو', 'i-pen', 'studio'],
      $designer ? ['designer.index', 'المصمم', 'i-layers', 'designer'] : ['planner.index', 'الخطة', 'i-calendar', 'planner'],
    ];
    $firstName = trim(explode(' ', trim($user->name))[0] ?? '');
    $tour = [
      ['target' => null, 'title' => $firstName ? 'أهلًا '.$firstName.'، هذا Brainify' : 'أهلًا بك في Brainify', 'text' => 'جولة قصيرة تعرّفك على كل خانة. تقدر تتخطاها الحين وتشوفها لاحقًا من صفحة الحساب.'],
      ['target' => 'dashboard', 'title' => 'لوحة التحكم', 'text' => 'نظرة سريعة على علاماتك ومنشوراتك، والقادم في خطة المحتوى.'],
      ['target' => 'videos', 'title' => 'فحص المقاطع', 'text' => 'ارفع مقطعك واختر المنصة: تيك توك أو سناب شات أو إكس. تحصل على درجة وملاحظات ووصف مقترح، ثم تنشر من هنا.'],
      ['target' => 'studio', 'title' => 'الاستوديو', 'text' => 'اكتب فكرة أو اسم منتج، ويكتب لك منشورًا جاهزًا لكل منصة بلهجة جمهورك. وتقدر تعدّله بكلمة.'],
      ['target' => 'planner', 'title' => 'خطة المحتوى', 'text' => 'خطة يومية لحملتك: فكرة ونوع محتوى ونص مقترح لكل يوم، وتتابع حالة كل منشور.'],
      ['target' => 'library', 'title' => 'المكتبة', 'text' => 'كل ما كتبه Brainify محفوظ هنا. ابحث، صفِّ حسب المنصة، وانسخ متى احتجت.'],
      ['target' => 'brands', 'title' => 'العلامات التجارية', 'text' => 'ابدأ من هنا: عرّف Brainify على علامتك، نبرتها وجمهورها ولهجتها، ليكتب ويقيّم على أساسها.'],
      ['target' => 'account', 'title' => 'الحساب', 'text' => 'اربط تيك توك وإكس، وعدّل بياناتك وطريقة دخولك.'],
    ];
  @endphp
  <div class="app">
    <aside class="sidebar" id="sidebar" data-sidebar>
      <div class="diamond-strip sidebar__strip" aria-hidden="true"></div>
      @include('partials.wordmark', ['href' => route('dashboard')])
      <p class="dots-rule sidebar__rule" aria-hidden="true"></p>

      @if($navBrands->isNotEmpty())
        <form class="brand-switch" method="post" data-brand-switch>
          @csrf
          <label class="brand-switch__label" for="brand-switch">العلامة التجارية</label>
          <select class="select" id="brand-switch" data-brand-select>
            @foreach($navBrands as $nb)
              <option value="{{ route('brands.use', $nb) }}" @selected($nb->id == $navActive)>{{ $nb->name }}</option>
            @endforeach
          </select>
        </form>
      @endif

      <nav class="side-nav" aria-label="القائمة الرئيسية">
        @foreach($nav as [$route, $label, $icon, $prefix])
          <a href="{{ route($route) }}" data-tour="{{ $prefix }}" @if(str_starts_with($current, $prefix)) aria-current="page" @endif><svg class="i" aria-hidden="true"><use href="#{{ $icon }}"/></svg>{{ $label }}@if($prefix === 'planner' && ! $user->allows('planner'))<svg class="i side-nav__lock" aria-label="مقفلة"><use href="#i-lock"/></svg>@endif</a>
        @endforeach
        <span class="side-nav__group">الإعدادات</span>
        <a href="{{ route('brands.index') }}" data-tour="brands" @if(str_starts_with($current, 'brands')) aria-current="page" @endif><svg class="i" aria-hidden="true"><use href="#i-tag"/></svg>العلامات التجارية</a>
        <a href="{{ route('billing') }}" @if(str_starts_with($current, 'billing')) aria-current="page" @endif><svg class="i" aria-hidden="true"><use href="#i-star"/></svg>الاشتراك</a>
        <a href="{{ route('account') }}" data-tour="account" @if(str_starts_with($current, 'account')) aria-current="page" @endif><svg class="i" aria-hidden="true"><use href="#i-user"/></svg>الحساب</a>
      </nav>

      <div class="sidebar__user">
        <span class="avatar" data-user-initial>{{ $user->initials() }}</span>
        <span class="sidebar__user-info"><b data-user-name>{{ $user->name }}</b><small data-user-email>{{ $user->contact() }}</small></span>
        <form method="post" action="{{ route('logout') }}">
          @csrf
          <button class="icon-btn" type="submit" title="تسجيل الخروج" aria-label="تسجيل الخروج"><svg class="i" aria-hidden="true"><use href="#i-logout"/></svg></button>
        </form>
      </div>
    </aside>

    <div class="main">
      <header class="topbar">
        <button class="icon-btn sidebar-toggle" type="button" aria-controls="sidebar" aria-expanded="false" aria-label="القائمة" data-sidebar-toggle><svg class="i" aria-hidden="true"><use href="#i-menu"/></svg></button>
        <h1>@yield('heading')</h1>
        <div class="topbar__actions">@yield('actions')</div>
      </header>
      <div class="content" id="main">
        @yield('content')
      </div>
    </div>
  </div>
  <nav class="tabbar" aria-label="التنقل السريع">
    @foreach($tabs as [$route, $label, $icon, $prefix])
      <a href="{{ route($route) }}" data-tour="{{ $prefix }}" @if(str_starts_with($current, $prefix)) aria-current="page" @endif><svg aria-hidden="true"><use href="#{{ $icon }}"/></svg><span>{{ $label }}</span></a>
    @endforeach
    <button type="button" data-tour="more" data-sidebar-toggle aria-controls="sidebar" aria-expanded="false"><svg aria-hidden="true"><use href="#i-menu"/></svg><span>المزيد</span></button>
  </nav>

  @unless($user->onboarded_at)
    <script type="application/json" id="tour-steps">@json($tour, JSON_UNESCAPED_UNICODE)</script>
    <script>window.BrainifyTour = { done: @json(route('onboarding.done')) };</script>
  @endunless
  @include('partials.scripts')
</body>
</html>
