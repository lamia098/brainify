<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>@include('partials.head')</head>
<body>
  @include('partials.sprite')
  <div class="auth">
    <main class="auth__form" id="main">
      <div class="auth__inner">
        <div class="auth__hero-sm" aria-hidden="true">
          @include('partials.folder-mark', ['class' => 'folder--sm'])
        </div>
        @include('partials.wordmark')
        @yield('content')
      </div>
    </main>
    <aside class="auth__aside" aria-hidden="true">
      <svg class="spark" style="width:40px;top:12%;inset-inline-start:14%"><use href="#star4"/></svg>
      <svg class="spark" style="width:24px;top:30%;inset-inline-end:12%"><use href="#star4"/></svg>
      <svg class="spark" style="width:30px;bottom:14%;inset-inline-end:20%"><use href="#star4"/></svg>
      <div class="auth__stage">
        <div class="auth__brand">
          @include('partials.folder-mark', ['class' => 'folder--lg'])
          <p class="auth__script" dir="ltr">Brainify</p>
        </div>
        <ul class="auth__points">
          <li><svg class="i"><use href="#i-gauge"/></svg>فحص المقاطع قبل نشرها على تيك توك وسناب شات وإكس</li>
          <li><svg class="i"><use href="#i-tag"/></svg>هوية محفوظة لكل علامة: النبرة والجمهور واللهجة</li>
          <li><svg class="i"><use href="#i-calendar"/></svg>منشورات وخطط محتوى بلهجة جمهورك</li>
        </ul>
      </div>
    </aside>
  </div>
  @include('partials.scripts')
</body>
</html>
