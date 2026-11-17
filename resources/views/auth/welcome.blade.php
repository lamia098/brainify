@php
  $isNew = ($ticket['kind'] ?? 'back') === 'new';
  $memberNo = 'BR-'.str_pad((string) $user->id, 6, '0', STR_PAD_LEFT);
  $now = now()->locale('ar');
  // Code 39 barcode of the member number (scannable).
  $c39 = ['0'=>'000110100','1'=>'100100001','2'=>'001100001','3'=>'101100000','4'=>'000110001','5'=>'100110000','6'=>'001110000','7'=>'000100101','8'=>'100100100','9'=>'001100100','B'=>'001001001','R'=>'100000110','-'=>'010000101','*'=>'010010100'];
  $bars = []; $x = 0;
  foreach (str_split('*'.$memberNo.'*') as $ch) {
    foreach (str_split($c39[$ch]) as $i => $wide) {
      $w = $wide === '1' ? 5 : 2;
      if ($i % 2 === 0) { $bars[] = [$x, $w]; }
      $x += $w;
    }
    $x += 2;
  }
  $barW = $x - 2;
@endphp
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>@include('partials.head')</head>
<body class="boarding-body">
  <main class="boarding" id="main">
    <div class="printer printer--vintage" aria-hidden="true">
      <span class="printer__crown"></span>
      <span class="printer__dial"><i></i></span>
      <span class="printer__plate" dir="ltr">Brainify</span>
      <span class="printer__crank"></span>
      <span class="printer__rivet printer__rivet--a"></span><span class="printer__rivet printer__rivet--b"></span>
      <span class="printer__rivet printer__rivet--c"></span><span class="printer__rivet printer__rivet--d"></span>
      <span class="printer__slot"></span>
    </div>
    <div class="receipt-wrap">
      <article class="receipt" aria-label="إيصال الترحيب">
        <header class="receipt__brand">
          <img class="receipt__cat" src="{{ asset('img/cat.png') }}" alt="" width="533" height="409">
          <span class="receipt__mark" dir="ltr">Brainify</span>
        </header>
        <h1 class="receipt__welcome" dir="ltr">
          <span>{{ $isNew ? 'Welcome to Brainify,' : 'Welcome back,' }}</span>
          <b data-user-name dir="auto">{{ $user->name }}</b>
        </h1>

        <svg class="receipt__barcode" viewBox="0 0 {{ $barW }} 60" preserveAspectRatio="none" role="img" aria-label="باركود رقم العضوية {{ $memberNo }}">
          @foreach ($bars as [$bx, $bw])<rect x="{{ $bx }}" width="{{ $bw }}" height="60"/>@endforeach
        </svg>
        <p class="receipt__no" dir="ltr">{{ $memberNo }}</p>
      </article>
    </div>

    <div class="boarding__cta">
      <a class="btn btn--lg" href="{{ $ticket['next'] }}" data-board>{{ $isNew ? 'أضف علامتك التجارية' : 'ادخل إلى Brainify' }}</a>
    </div>
  </main>
  @include('partials.scripts')
</body>
</html>
