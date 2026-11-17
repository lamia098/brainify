{{-- A paid feature, shown locked. Vars: $title, $text --}}
<section class="card locked">
  <div class="card__body">
    <span class="locked__icon"><svg aria-hidden="true"><use href="#i-lock"/></svg></span>
    <h2>{{ $title }}</h2>
    <p>{{ $text }}</p>
    <a class="btn" href="{{ route('billing') }}">شوفي الباقات</a>
  </div>
</section>
