{{-- Plans: clear glass cards with navy lines over the scallop background. Vars: $plans, $current (plan key or null for guests). --}}
@php
  $current = $current ?? null;
  $m = config('brainify.billing.methods', []);
@endphp
<div class="plans" data-plans>
  <div class="plans__period" role="radiogroup" aria-label="مدة الاشتراك">
    <input type="radio" name="plans-period" id="plans-monthly" value="monthly" checked>
    <label for="plans-monthly">شهري</label>
    <input type="radio" name="plans-period" id="plans-yearly" value="yearly">
    <label for="plans-yearly">سنوي <small>شهرين مجانًا</small></label>
  </div>

  <ul class="plans__grid">
    @foreach($plans as $key => $p)
      @php
        $isCurrent = $current === $key;
        $featured = !empty($p['featured']);
      @endphp
      <li class="plan {{ $featured ? 'plan--featured' : '' }} {{ $isCurrent ? 'plan--current' : '' }}">
        @if($isCurrent)
          <span class="plan__flag">باقتك الحالية</span>
        @elseif($featured)
          <span class="plan__flag">الأكثر طلبًا</span>
        @endif
        <h3 class="plan__name">{{ $p['name'] }}</h3>
        <p class="plan__tag">{{ $p['tagline'] }}</p>

        <p class="plan__price">
          @if($p['monthly'] == 0)
            <b>0</b><span>مجانًا دائمًا</span>
          @else
            <span class="plan__amount plan__amount--monthly"><b>{{ $p['monthly'] }}</b><span>ريال بالشهر</span></span>
            <span class="plan__amount plan__amount--yearly"><b>{{ $p['yearly'] }}</b><span>ريال بالسنة</span></span>
          @endif
        </p>

        <ul class="plan__features">
          @foreach($p['features'] as $f)
            <li>{{ $f }}</li>
          @endforeach
        </ul>

        <div class="plan__cta">
          @if($current === null)
            <a class="btn {{ $featured ? '' : 'btn--ghost' }}" href="{{ route('register') }}">{{ $p['monthly'] == 0 ? 'ابدأ مجانًا' : 'اشترك في '.$p['name'] }}</a>
          @elseif($key === 'free')
            <span class="btn btn--ghost is-static">{{ $isCurrent ? 'باقتك الحالية' : 'متاحة دائمًا' }}</span>
          @else
            <a class="btn plan__go plan__go--monthly {{ $featured ? '' : 'btn--ghost' }}" href="{{ route('billing.checkout', [$key, 'monthly']) }}">{{ $isCurrent ? 'جدّد شهرًا' : 'اشترك في '.$p['name'] }}</a>
            <a class="btn plan__go plan__go--yearly {{ $featured ? '' : 'btn--ghost' }}" href="{{ route('billing.checkout', [$key, 'yearly']) }}">{{ $isCurrent ? 'جدّد سنة' : 'اشترك في '.$p['name'] }}</a>
          @endif
        </div>
      </li>
    @endforeach
  </ul>

  <p class="plans__pay">
    <span>ادفع بـ</span>
    <span class="paychip">مدى</span><span class="paychip" dir="ltr">Visa</span><span class="paychip" dir="ltr">Mastercard</span>@if(in_array('applepay', $m, true))<span class="paychip" dir="ltr">Apple Pay</span>@endif @if(in_array('stcpay', $m, true))<span class="paychip" dir="ltr">STC Pay</span>@endif
  </p>
</div>
