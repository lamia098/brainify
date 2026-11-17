<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>@include('partials.head')</head>
<body>
  @include('partials.sprite')
  <header class="site-header" data-site-header>
    <div class="container site-header__in">
      @include('partials.wordmark')
      <nav class="site-nav" id="site-nav" aria-label="التنقل الرئيسي">
        <a href="{{ route('home') }}#review">تحليل المقاطع</a>
        <a href="{{ route('home') }}#features">المزايا</a>
        <a href="{{ route('home') }}#how">طريقة العمل</a>
        <a href="{{ route('pricing') }}">الباقات</a>
        @auth
          <form method="post" action="{{ route('logout') }}" class="site-nav__logout">@csrf<button class="linklike" type="submit">تسجيل الخروج</button></form>
        @endauth
      </nav>
      <div class="site-header__actions">
        @auth
          <form method="post" action="{{ route('logout') }}" class="site-header__logout">
            @csrf
            <button class="btn btn--secondary" type="submit">تسجيل الخروج</button>
          </form>
          <a class="btn" href="{{ route('dashboard') }}">لوحة التحكم</a>
        @else
          <a class="btn btn--secondary" href="{{ route('login') }}">تسجيل الدخول</a>
          <a class="btn" href="{{ route('register') }}">إنشاء حساب</a>
        @endauth
        <button class="icon-btn menu-toggle" type="button" aria-expanded="false" aria-controls="site-nav" aria-label="القائمة" data-site-menu><svg class="i" aria-hidden="true"><use href="#i-menu"/></svg></button>
      </div>
    </div>
  </header>

  <main id="main">@yield('content')</main>

  <footer class="site-footer">
    <div class="container">
      <div class="site-footer__grid">
        <div>
          @include('partials.wordmark')
          <p class="dots-rule" aria-hidden="true" style="margin-top:14px;color:var(--candy)"></p>
          <p class="site-footer__about">منصة تساعد فرق التسويق على تقييم المحتوى وكتابته ونشره، من الفكرة إلى تيك توك وسناب شات وإكس.</p>
        </div>
        <div>
          <h4>المنصة</h4>
          <ul>
            <li><a href="{{ route('home') }}#review">تحليل المقاطع</a></li>
            <li><a href="{{ route('home') }}#features">المزايا</a></li>
            <li><a href="{{ route('home') }}#how">طريقة العمل</a></li>
            <li><a href="{{ route('pricing') }}">الباقات</a></li>
          </ul>
        </div>
        <div>
          <h4>الحساب</h4>
          <ul>
            @auth
              <li><a href="{{ route('dashboard') }}">لوحة التحكم</a></li>
              <li><form method="post" action="{{ route('logout') }}">@csrf<button class="linklike" type="submit">تسجيل الخروج</button></form></li>
            @else
              <li><a href="{{ route('login') }}">تسجيل الدخول</a></li>
              <li><a href="{{ route('register') }}">إنشاء حساب</a></li>
            @endauth
          </ul>
        </div>
        <div>
          <h4>تواصل</h4>
          <ul>
            <li><a href="mailto:lamia16160@gmail.com" dir="ltr">lamia16160@gmail.com</a></li>
            <li><a href="https://wa.me/966558016160" rel="noopener">واتساب</a></li>
            <li><a href="https://github.com/lamia098" rel="noopener">GitHub</a></li>
            <li><a href="https://x.com/UUAAEU" rel="noopener">X</a></li>
            <li><a href="{{ route('terms') }}">الشروط والخصوصية</a></li>
          </ul>
        </div>
      </div>
      <div class="site-footer__bottom">
        <span dir="ltr">© {{ date('Y') }} BRAINIFY</span>
        <span class="site-footer__credit" dir="ltr">Designed by <b>Lamia Alrashedi</b></span>
      </div>
    </div>
  </footer>
  @include('partials.scripts')
</body>
</html>
