@extends('layouts.app')
@section('title', 'الدفع')
@section('heading', 'إتمام الاشتراك')

@section('content')
<div class="checkout">
  <section class="card checkout__summary">
    <div class="card__body">
      <p class="muted">أنت تشترك في</p>
      <h2 class="billing__plan">باقة {{ $info['name'] }}</h2>
      <p class="checkout__price"><b>{{ $price }}</b> ريال {{ $period === 'yearly' ? 'لمدة سنة' : 'لمدة شهر' }}</p>
      <ul class="plan__features">
        @foreach($info['features'] as $f)
          <li><svg class="i" aria-hidden="true"><use href="#i-check"/></svg>{{ $f }}</li>
        @endforeach
      </ul>
      <p class="muted checkout__note">دفعة واحدة، بلا تجديد تلقائي. <a href="{{ route('billing') }}">غيّر الباقة</a></p>
    </div>
  </section>

  <section class="card checkout__pay">
    <div class="card__body">
      @if($live && $payment)
        @if($testMode)<p class="notice">وضع التجربة: استخدم بطاقة اختبار من ميسر، ولن يُخصم أي مبلغ حقيقي.</p>@endif
        <div class="mysr-form"></div>
        <p class="muted checkout__secure"><svg class="i" aria-hidden="true"><use href="#i-shield"/></svg>الدفع عبر ميسر. لا تمر بيانات بطاقتك على خوادم Brainify.</p>
      @else
        <p class="notice">الدفع الإلكتروني يتفعّل قريبًا. لم يُخصم أي مبلغ.</p>
        <a class="btn btn--secondary" href="{{ route('billing') }}">رجوع للباقات</a>
      @endif
    </div>
  </section>
</div>

@if($live && $payment)
  <link rel="stylesheet" href="https://cdn.moyasar.com/mpf/1.15.0/moyasar.css">
  <script src="https://cdn.moyasar.com/mpf/1.15.0/moyasar.js"></script>
  <script>
    Moyasar.init({
      element: '.mysr-form',
      language: 'ar',
      amount: @json($payment->amount),
      currency: 'SAR',
      description: @json('Brainify '.$plan.' ('.$period.')'),
      publishable_api_key: @json($publishableKey),
      callback_url: @json(route('billing.callback')),
      methods: @json($methods),
      supported_networks: ['mada', 'visa', 'mastercard'],
      metadata: { ref: @json($payment->ref) },
      @if(in_array('applepay', $methods, true))
      apple_pay: { country: 'SA', label: 'Brainify', validate_merchant_url: 'https://api.moyasar.com/v1/applepay/initiate' },
      @endif
    });
  </script>
@endif
@endsection
