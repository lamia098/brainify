@extends('layouts.auth')
@section('title', 'أكمل حسابك')

@section('content')
<div class="auth__intro">
  <h1>خطوة أخيرة</h1>
  <p>تم التحقق من <b dir="ltr" data-masked-phone>{{ \App\Services\Phone::mask($phone) }}</b>. بماذا نناديك؟ سنطبع اسمك على إيصال الترحيب.</p>
</div>

<form class="stack" method="post" action="{{ route('auth.profile.store') }}" novalidate>
  @csrf
  <label class="field">
    <span class="field__label">الاسم</span>
    <input class="input @error('name') is-invalid @enderror" name="name" value="{{ old('name') }}" required autofocus autocomplete="name">
    @include('partials.field-error', ['name' => 'name'])
  </label>
  <label class="field">
    <span class="field__label">البريد الإلكتروني <span class="muted">(اختياري)</span></span>
    <input class="input @error('email') is-invalid @enderror" type="email" name="email" value="{{ old('email') }}" autocomplete="email" dir="ltr">
    @include('partials.field-error', ['name' => 'email'])
  </label>
  <label class="check"><input type="checkbox" name="terms" value="1" @checked(old('terms'))> <span>أوافق على <a class="link" href="{{ route('terms') }}">الشروط وسياسة الخصوصية</a></span></label>
  @include('partials.field-error', ['name' => 'terms'])
  <button class="btn btn--lg btn--block" type="submit">إنشاء الحساب</button>
</form>
@endsection
