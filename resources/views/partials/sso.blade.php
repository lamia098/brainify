{{-- Google / Apple. Drop the official marks in public/img/sso/apple.svg and google.svg (from Apple's and Google's brand resources) and they appear here. --}}
<div class="sso">
  <a class="sso__btn sso__btn--apple" href="{{ route('social.redirect', 'apple') }}">
    @if(file_exists(public_path('img/sso/apple.svg')))<img src="{{ asset('img/sso/apple.svg') }}" alt="" width="18" height="18">@endif
    <span>المتابعة باستخدام Apple</span>
  </a>
  <a class="sso__btn sso__btn--google" href="{{ route('social.redirect', 'google') }}">
    @if(file_exists(public_path('img/sso/google.svg')))<img src="{{ asset('img/sso/google.svg') }}" alt="" width="18" height="18">@endif
    <span>المتابعة باستخدام Google</span>
  </a>
</div>
<p class="or"><span>أو</span></p>
