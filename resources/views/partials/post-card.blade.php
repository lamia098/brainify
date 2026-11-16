@php
  $limit = config("brainify.platforms.{$c->platform}.limit", 2200);
  $label = config("brainify.platforms.{$c->platform}.label", $c->platform);
  $pct = min(100, round($c->character_count * 100 / max(1, $limit)));
  $over = $c->character_count > $limit;
@endphp
<article class="post" data-platform="{{ $c->platform }}" data-content-id="{{ $c->id }}">
  <header class="post__head">
    <span class="post__platform"><svg aria-hidden="true"><use href="#p-{{ $c->platform }}"/></svg>{{ $label }}</span>
    <span class="badges">
      <span class="badge {{ $over ? 'badge--warn' : 'badge--ok' }}">{{ $over ? 'يتجاوز الحد' : 'مطابق للمنصة' }}</span>
    </span>
  </header>
  <div class="post__body">
    @if($c->hook)<p class="post__hook">{{ $c->hook }}</p>@endif
    <p class="post__text" data-body>{{ $c->body }}</p>
    @if($c->call_to_action)<p class="post__cta">{{ $c->call_to_action }}</p>@endif
  </div>
  <div class="post__tags" data-tags>
    @foreach(preg_split('/\s+/u', trim((string) $c->hashtags), -1, PREG_SPLIT_NO_EMPTY) as $tag)
      <span class="tag">{{ $tag }}</span>
    @endforeach
  </div>
  @isset($meta)<p class="post__meta">{{ $meta }}</p>@endisset
  <footer class="post__foot">
    <span class="meter {{ $over ? 'is-over' : '' }}" aria-hidden="true"><i style="--w: {{ $pct }}%"></i></span>
    <span class="post__count" data-count>{{ $c->character_count }} / {{ number_format($limit) }} حرف</span>
    <span class="post__actions">
      <button class="btn btn--secondary btn--sm" type="button" data-copy><svg class="i" style="width:15px;height:15px" aria-hidden="true"><use href="#i-copy"/></svg>نسخ</button>
      @if(! empty($library))
        <button class="btn btn--ghost btn--sm" type="button" data-fav="{{ route('library.favorite', $c) }}" aria-pressed="{{ $c->is_favorite ? 'true' : 'false' }}" aria-label="المفضلة" title="المفضلة">
          <svg class="i" style="width:16px;height:16px;color:{{ $c->is_favorite ? 'var(--accent)' : 'currentColor' }}" aria-hidden="true"><use href="#{{ $c->is_favorite ? 'i-star-fill' : 'i-star' }}"/></svg>
        </button>
        <form method="post" action="{{ route('library.destroy', $c) }}" data-confirm="هل تريد حذف هذا المنشور؟">
          @csrf @method('delete')
          <button class="btn btn--ghost btn--sm" type="submit" aria-label="حذف" title="حذف"><svg class="i" style="width:16px;height:16px" aria-hidden="true"><use href="#i-trash"/></svg></button>
        </form>
      @endif
    </span>
  </footer>
  @if(! empty($refine))
  <div class="refine">
    <div class="refine__quick">
      <button type="button" data-quick="اختصر المنشور">اختصار</button>
      <button type="button" data-quick="اجعل النبرة أقوى وأكثر حماسًا">نبرة أقوى</button>
      <button type="button" data-quick="أضف عرض خصم 15% لفترة محدودة">إضافة عرض</button>
      <button type="button" data-quick="Translate it to English and keep the same style">ترجمة للإنجليزية</button>
    </div>
    <form data-refine-form>
      <label class="sr-only" for="refine-{{ $c->id }}">التعديل المطلوب</label>
      <input class="input" id="refine-{{ $c->id }}" name="instruction" placeholder="اكتب التعديل المطلوب" maxlength="600" autocomplete="off">
      <button class="btn btn--sm" type="submit">تعديل</button>
    </form>
  </div>
  @endif
</article>
