@extends('layouts.app')
@section('title', 'الاشتراك')
@section('heading', 'الاشتراك')

@section('content')
<div class="billing">
  <section class="card billing__now">
    <div class="card__body">
      <p class="muted">باقتك الحالية</p>
      <h2 class="billing__plan">{{ $plans[$current]['name'] }}</h2>
      @if($user->isOwner())
        <p class="muted">حساب صاحبة المشروع: كل المزايا مفتوحة.</p>
      @elseif($current !== 'free' && $user->plan_ends_at)
        <p class="muted">سارية حتى <b dir="ltr">{{ $user->plan_ends_at->format('Y/m/d') }}</b> ({{ $user->plan_period === 'yearly' ? 'اشتراك سنوي' : 'اشتراك شهري' }}). بعدها ترجع للمجانية لو ما جدّدت.</p>
      @else
        <p class="muted">مجانية دائمًا. رقِّ باقتك متى احتجت أكثر.</p>
      @endif

      <ul class="usage">
        @foreach($usage as $key => $u)
          @php
            $pct = $u['limit'] ? min(100, round($u['used'] * 100 / max(1, $u['limit']))) : 0;
          @endphp
          <li class="usage__row {{ $u['limit'] && $u['used'] >= $u['limit'] ? 'is-full' : '' }}">
            <span class="usage__label">{{ $u['label'] }}</span>
            <span class="usage__count" dir="ltr">{{ $u['used'] }} / {{ $u['limit'] ?? 'بلا حد' }}</span>
            @if($u['limit'])<span class="usage__bar" style="--w: {{ $pct }}%"><i></i></span>@endif
          </li>
        @endforeach
      </ul>
    </div>
  </section>

  @unless($live)
    <p class="notice">الدفع الإلكتروني يتفعّل قريبًا. تقدر تشوف الباقات الحين، والاشتراك يفتح أول ما نربط بوابة الدفع.</p>
  @endunless

  @include('partials.pricing', ['plans' => $plans, 'current' => $current])

  @if($payments->isNotEmpty())
    <section class="card">
      <div class="card__head"><h2>المدفوعات</h2></div>
      <div class="card__body">
        <table class="table">
          <thead><tr><th>التاريخ</th><th>الباقة</th><th>المبلغ</th></tr></thead>
          <tbody>
            @foreach($payments as $p)
              <tr><td dir="ltr">{{ $p->paid_at?->format('Y/m/d') }}</td><td>{{ $plans[$p->plan]['name'] ?? $p->plan }} — {{ $p->period === 'yearly' ? 'سنوي' : 'شهري' }}</td><td>{{ $p->riyals() }} ريال</td></tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </section>
  @endif
</div>
@endsection
