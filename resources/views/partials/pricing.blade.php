{{-- Plans: dark glass cards over a huge blurred word. Vars: $plans, $current (plan key or null for guests). --}}
@php
  $current = $current ?? null;
  $m = config('brainify.billing.methods', []);
@endphp
<div class="plans" data-plans>
  <p class="plans__bigword" aria-hidden="true">الباقات</p>

  <ul class="plans__grid">
    @foreach($plans as $key => $p)
      @php
        $isCurrent = $current === $key;
        $featured = !empty($p['featured']);
      @endphp
      <li class="plan {{ $featured ? 'plan--featured' : '' }} {{ $isCurrent ? 'plan--current' : '' }}">
        <div class="plan__top">
          <p class="plan__label">باقة {{ $p['name'] }}
            @if($isCurrent)<span class="plan__flag">باقتك الحالية</span>@elseif($featured)<span class="plan__flag">الأكثر طلبًا</span>@endif
          </p>
          <p class="plan__price">
            @if($p['monthly'] == 0)
              <b>مجانًا</b>
            @else
              <span class="plan__amount plan__amount--monthly"><b>{{ $p['monthly'] }}</b><i>ر.س / شهر</i></span>
              <span class="plan__amount plan__amount--yearly"><b>{{ $p['yearly'] }}</b><i>ر.س / سنة</i></span>
            @endif
          </p>
          <p class="plan__tag">{{ $p['tagline'] }}</p>
        </div>

        <ul class="plan__features">
          @foreach($p['features'] as $f)
            <li><span class="plan__tick" aria-hidden="true"><svg class="i"><use href="#i-check"/></svg></span>{{ $f }}</li>
          @endforeach
        </ul>

        <div class="plan__cta">
          @if($current === null)
            <a class="btn {{ $featured ? '' : 'btn--ghost' }}" href="{{ route('register') }}">{{ $p['monthly'] == 0 ? 'ابدأ مجانًا' : 'اشترك' }}</a>
          @elseif($key === 'free')
            <span class="btn btn--ghost is-static">{{ $isCurrent ? 'باقتك الحالية' : 'متاحة دائمًا' }}</span>
          @else
            <a class="btn plan__go plan__go--monthly {{ $featured ? '' : 'btn--ghost' }}" href="{{ route('billing.checkout', [$key, 'monthly']) }}">{{ $isCurrent ? 'جدّد شهرًا' : 'اشترك' }}</a>
            <a class="btn plan__go plan__go--yearly {{ $featured ? '' : 'btn--ghost' }}" href="{{ route('billing.checkout', [$key, 'yearly']) }}">{{ $isCurrent ? 'جدّد سنة' : 'اشترك' }}</a>
          @endif
        </div>
      </li>
    @endforeach
  </ul>

  <div class="plans__foot">
    <label class="switch">
      <input type="checkbox" id="plans-yearly">
      <span class="switch__track" aria-hidden="true"><span></span></span>
      <span>الدفع سنويًا <small>شهرين مجانًا</small></span>
    </label>
    <p class="plans__pay">
      <span>ادفع بـ</span>
      <span class="paychip">مدى</span><span class="paychip" dir="ltr">Visa</span><span class="paychip" dir="ltr">Mastercard</span>@if(in_array('applepay', $m, true))<span class="paychip" dir="ltr">Apple Pay</span>@endif @if(in_array('stcpay', $m, true))<span class="paychip" dir="ltr">STC Pay</span>@endif
    </p>
  </div>
</div>
