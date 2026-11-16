<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
  @include('partials.head')
  <noscript><meta http-equiv="refresh" content="0;url={{ $next }}"></noscript>
</head>
<body class="splash-body">
  @include('partials.sprite')
  <main class="splash" id="main" data-splash data-next="{{ $next }}" aria-label="Brainify">
    <svg class="spark splash__spark splash__spark--1" aria-hidden="true"><use href="#star4"/></svg>
    <svg class="spark splash__spark splash__spark--2" aria-hidden="true"><use href="#star4"/></svg>
    <svg class="spark splash__spark splash__spark--3" aria-hidden="true"><use href="#star4"/></svg>

    <div class="splash__center">
      @include('partials.folder-mark', ['class' => 'splash__folder'])
      <p class="splash__mark" dir="ltr">Brainify</p>
      <p class="splash__tag">اعرف إن كان مقطعك سيبيع، قبل أن تنشره</p>
    </div>

    <a class="splash__skip" href="{{ $next }}" data-splash-skip>تخطي</a>
  </main>
  <script>
    (() => {
      const el = document.querySelector('[data-splash]');
      const reduced = matchMedia('(prefers-reduced-motion: reduce)').matches;
      let gone = false;
      const go = () => { if (gone) return; gone = true; el.classList.add('is-leaving'); setTimeout(() => location.replace(el.dataset.next), 380); };
      setTimeout(go, reduced ? 900 : 2900);
      el.addEventListener('click', (e) => { e.preventDefault(); go(); });
    })();
  </script>
</body>
</html>
