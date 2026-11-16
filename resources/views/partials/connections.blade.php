{{-- Linked publishing accounts: TikTok, X, and Snapchat (manual upload) --}}
@php
  $rows = [
    ['TikTok', 'تيك توك', $account ?? null, 'tiktok', $account?->display_name],
    ['X', 'إكس', $xAccount ?? null, 'x', isset($xAccount) && $xAccount?->username ? '@'.$xAccount->username : null],
  ];
@endphp
<ul class="connections">
  @foreach($rows as [$glyph, $label, $acc, $key, $handle])
    <li class="connection">
      @if($acc && $acc->avatar_url)
        <img class="connection__avatar" src="{{ $acc->avatar_url }}" alt="" width="40" height="40" referrerpolicy="no-referrer">
      @else
        <span class="connection__avatar connection__avatar--ph"><svg aria-hidden="true"><use href="#p-{{ $glyph }}"/></svg></span>
      @endif
      <div class="connection__info">
        <b>{{ $label }}@if($acc && $handle) <span class="muted" dir="ltr">{{ $handle }}</span>@endif</b>
        @if($acc)
          <span><span class="dot dot--ok"></span>متصل{{ $acc->canPublish() ? '، مع صلاحية النشر' : '، بدون صلاحية النشر' }}</span>
        @else
          <span>غير مرتبط</span>
        @endif
      </div>
      @if($acc)
        <form method="post" action="{{ route($key.'.disconnect') }}" data-confirm="إلغاء ربط {{ $label }}؟ لن تُحذف منشوراتك.">
          @csrf @method('delete')
          <button class="btn btn--secondary btn--sm" type="submit">إلغاء الربط</button>
        </form>
      @else
        <a class="btn btn--sm" href="{{ route($key.'.connect') }}">ربط</a>
      @endif
    </li>
  @endforeach
  <li class="connection">
    <span class="connection__avatar connection__avatar--ph"><svg aria-hidden="true"><use href="#p-Snapchat"/></svg></span>
    <div class="connection__info">
      <b>سناب شات</b>
      <span>الفحص متاح. النشر يدوي: حمّل المقطع وانسخ الوصف، لأن سناب لا تفتح النشر المباشر إلا لتطبيقات معتمدة.</span>
    </div>
  </li>
</ul>
