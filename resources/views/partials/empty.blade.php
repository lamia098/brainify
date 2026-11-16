<div class="empty">
  <span class="empty__icon"><svg aria-hidden="true"><use href="#{{ $icon }}"/></svg></span>
  <h3>{{ $title }}</h3>
  <p>{{ $text }}</p>
  @isset($action)<a class="btn" href="{{ $action[1] }}">{{ $action[0] }}</a>@endisset
</div>
