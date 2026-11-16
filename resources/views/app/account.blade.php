@extends('layouts.app')
@section('title', 'الحساب')
@section('heading', 'الحساب')

@section('content')
<div class="settings">
  <form class="card" method="post" action="{{ route('account.profile') }}">
    @csrf @method('put')
    <div class="card__head"><h2>البيانات الشخصية</h2></div>
    <div class="card__body">
      <div class="grid-2">
        <label class="field"><span class="field__label">الاسم</span><input class="input" name="name" data-fill="name" value="{{ old('name', $user->name) }}" required autocomplete="name">@include('partials.field-error', ['name' => 'name'])</label>
        <label class="field"><span class="field__label">البريد الإلكتروني @if($user->phone)<span class="muted">(اختياري)</span>@endif</span><input class="input" type="email" name="email" data-fill="email" value="{{ old('email', $user->email) }}" @unless($user->phone) required @endunless dir="ltr" autocomplete="email">@include('partials.field-error', ['name' => 'email'])</label>
      </div>
      @if($user->phone || $user->google_id || $user->apple_id)
        <p class="muted" style="font-size:13px;margin-top:4px">
          @if($user->phone)رقم الجوال: <span dir="ltr">{{ $user->phone }}</span>@endif
          @if($user->google_id) — مرتبط بحساب Google @endif
          @if($user->apple_id) — مرتبط بحساب Apple @endif
        </p>
      @endif
    </div>
    <div class="card__foot"><button class="btn" type="submit">حفظ</button></div>
  </form>

  <section class="card">
    <div class="card__head"><h2>الحسابات المرتبطة</h2></div>
    <div class="card__body">@include('partials.connections', ['account' => $account, 'xAccount' => $xAccount])</div>
  </section>

  @if(count(config('brainify.providers')) > 1)
  <form class="card" method="post" action="{{ route('account.preferences') }}">
    @csrf @method('put')
    <div class="card__head"><h2>نموذج الذكاء الاصطناعي</h2></div>
    <div class="card__body">
      <p class="muted" style="font-size:14px">يُستخدم في كتابة المنشورات والخطط وتحليل المقاطع.</p>
      <div class="choice-list">
        @foreach(config('brainify.providers') as $key => $p)
          <label class="choice">
            <input type="radio" name="ai_provider" value="{{ $key }}" @checked(($user->ai_provider ?? config('brainify.default_provider')) === $key)>
            <span><b dir="ltr">{{ $p['label'] }}</b><small>{{ $p['hint'] }}</small></span>
          </label>
        @endforeach
      </div>
    </div>
    <div class="card__foot"><button class="btn" type="submit">حفظ</button></div>
  </form>
  @endif

  <form class="card" method="post" action="{{ route('account.password') }}">
    @csrf @method('put')
    <div class="card__head"><h2>{{ $user->password ? 'كلمة المرور' : 'إضافة كلمة مرور' }}</h2></div>
    <div class="card__body">
      @if($user->password)
        <label class="field"><span class="field__label">كلمة المرور الحالية</span><input class="input" type="password" name="current_password" required autocomplete="current-password" dir="ltr">@include('partials.field-error', ['name' => 'current_password'])</label>
      @else
        <p class="muted" style="font-size:13px">تدخل حاليًا برقم الجوال أو عبر Google/Apple. أضف كلمة مرور إن أردت الدخول بالبريد أيضًا.</p>
      @endif
      <div class="grid-2">
        <label class="field"><span class="field__label">كلمة المرور الجديدة</span><input class="input" type="password" name="password" required autocomplete="new-password" dir="ltr">@include('partials.field-error', ['name' => 'password'])</label>
        <label class="field"><span class="field__label">تأكيد كلمة المرور</span><input class="input" type="password" name="password_confirmation" required autocomplete="new-password" dir="ltr"></label>
      </div>
    </div>
    <div class="card__foot"><button class="btn" type="submit">تغيير كلمة المرور</button></div>
  </form>

  <section class="card">
    <div class="card__head"><h2>جولة التعريف</h2></div>
    <div class="card__body"><p class="muted" style="font-size:14px">شاهد جولة التعريف بخانات Brainify مرة أخرى.</p></div>
    <div class="card__foot"><form method="post" action="{{ route('onboarding.restart') }}">@csrf<button class="btn btn--secondary" type="submit">إعادة الجولة</button></form></div>
  </section>

  <form class="card card--danger" method="post" action="{{ route('account.destroy') }}" data-confirm="سيتم حذف حسابك وكل علاماتك ومحتواك نهائيًا. هل تريد المتابعة؟">
    @csrf @method('delete')
    <div class="card__head"><h2 style="color:var(--danger)">حذف الحساب</h2></div>
    <div class="card__body">
      <p class="muted" style="font-size:14px">يحذف حسابك وجميع العلامات التجارية والمنشورات والخطط نهائيًا. لا يمكن التراجع عن هذا الإجراء.</p>
      @if($user->password)
        <label class="field" style="max-width:360px"><span class="field__label">اكتب كلمة المرور للتأكيد</span><input class="input" type="password" name="delete_password" required autocomplete="current-password" dir="ltr">@include('partials.field-error', ['name' => 'delete_password'])</label>
      @else
        <label class="field" style="max-width:360px"><span class="field__label">اكتب «حذف» للتأكيد</span><input class="input" name="delete_confirm" required autocomplete="off">@include('partials.field-error', ['name' => 'delete_confirm'])</label>
      @endif
    </div>
    <div class="card__foot"><button class="btn btn--danger" type="submit">حذف الحساب نهائيًا</button></div>
  </form>
</div>
@endsection
