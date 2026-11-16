<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>@include('partials.head')</head>
<body class="boarding-body">
  @include('partials.sprite')
  <main class="offline" id="main">
    <svg class="offline__cat" aria-hidden="true"><use href="#cat"/></svg>
    <h1>لا يوجد اتصال بالإنترنت</h1>
    <p>تحقق من اتصالك ثم أعد المحاولة. محتواك محفوظ ولن يضيع.</p>
    <button class="btn btn--lg" type="button" onclick="location.reload()">إعادة المحاولة</button>
  </main>
</body>
</html>
