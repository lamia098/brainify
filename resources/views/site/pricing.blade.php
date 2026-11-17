@extends('layouts.site')
@section('title', 'الباقات')

@section('content')
<section class="section pricing-page">
  <div class="container">
    <div class="section__head section__head--center">
      <h1>باقات Brainify</h1>
      <p class="section__lede">ابدأ مجانًا، ورقِّ باقتك متى احتجت فحوصًا ومنشورات أكثر.</p>
    </div>
    @include('partials.pricing', ['plans' => $plans, 'current' => auth()->user()?->currentPlan()])

    <div class="faq">
      <details><summary>ماذا يحدث عند انتهاء باقتي؟</summary><p>يعود حسابك إلى الباقة المجانية تلقائيًا، وتبقى منشوراتك ومقاطعك محفوظة. يمكنك التجديد متى شئت.</p></details>
      <details><summary>هل يتجدد الاشتراك تلقائيًا؟</summary><p>لا. تدفع مرة للشهر أو للسنة، ولا نخصم أي مبلغ إلا عندما تضغط «جدّد» بنفسك.</p></details>
      <details><summary>كيف أدفع؟</summary><p>بمدى أو فيزا وماستركارد أو STC Pay، عبر بوابة ميسر السعودية. لا نحفظ بيانات بطاقتك لدينا.</p></details>
      <details><summary>ما المقصود بـ«فحص مقطع»؟</summary><p>كل مقطع ترفعه ليقيّمه Brainify ويكتب له وصفًا وهاشتاقات يُحسب فحصًا واحدًا. يبدأ العدّاد من جديد أول كل شهر.</p></details>
    </div>
  </div>
</section>
@endsection
