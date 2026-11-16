@extends('layouts.app')
@section('title', 'العلامات التجارية')
@section('heading', 'العلامات التجارية')
@section('actions')
  @if($brands->isNotEmpty() && ! $creating && ! $editing)
    <a class="btn" href="{{ route('brands.index', ['new' => 1]) }}#brand-form"><svg class="i" aria-hidden="true"><use href="#i-plus"/></svg>علامة جديدة</a>
  @endif
@endsection

@section('content')
@php($b = $editing)
<p class="page-intro">لكل علامة تجارية هوية مستقلة: النبرة والجمهور واللهجة والرسالة. يكتب Brainify على أساسها في كل منشور.</p>

<div class="brands">
  @if($creating || $editing)
  <form class="card" id="brand-form" method="post" action="{{ $b ? route('brands.update', $b) : route('brands.store') }}">
    @csrf
    @if($b) @method('put') @endif
    <div class="card__head"><h2>{{ $b ? 'تعديل '.$b->name : 'علامة تجارية جديدة' }}</h2></div>
    <div class="card__body stack">
      @if($errors->any())<p class="alert alert--error" role="alert">{{ $errors->first() }}</p>@endif
      <label class="field"><span class="field__label">اسم العلامة التجارية</span><input class="input" name="name" required maxlength="120" value="{{ old('name', $b?->name) }}" placeholder="اسم علامتك التجارية"></label>
      <label class="field"><span class="field__label">المجال</span><input class="input" name="industry" maxlength="120" value="{{ old('industry', $b?->industry) }}" placeholder="مجال نشاط العلامة"></label>
      <label class="field"><span class="field__label">نبذة</span><textarea class="textarea" name="description" maxlength="2000" placeholder="ما الذي يميز العلامة؟ وما قصتها؟">{{ old('description', $b?->description) }}</textarea></label>
      <label class="field"><span class="field__label">الجمهور المستهدف</span><input class="input" name="audience" maxlength="500" value="{{ old('audience', $b?->audience) }}" placeholder="من تخاطب؟ العمر والمدينة والاهتمامات"></label>
      <div class="grid-2">
        <label class="field"><span class="field__label">النبرة</span>
          <select class="select" name="tone">@foreach(config('brainify.tones') as $tone)<option @selected(old('tone', $b?->tone) === $tone)>{{ $tone }}</option>@endforeach</select>
        </label>
        <label class="field"><span class="field__label">لهجة المحتوى</span>
          <select class="select" name="dialect">@foreach(config('brainify.dialects') as $key => $label)<option value="{{ $key }}" @selected(old('dialect', $b?->dialect ?? 'najdi') === $key)>{{ $label }}</option>@endforeach</select>
        </label>
      </div>
      <div class="grid-2">
        <label class="field"><span class="field__label">الرسالة الأساسية</span><input class="input" name="key_message" maxlength="300" value="{{ old('key_message', $b?->key_message) }}" placeholder="الفكرة التي تريد أن يتذكرها جمهورك"></label>
        <label class="field"><span class="field__label">الهاشتاق الرئيسي</span><input class="input" name="main_hashtag" maxlength="60" dir="auto" value="{{ old('main_hashtag', $b?->main_hashtag) }}" placeholder="#اسم_علامتك"></label>
      </div>
      <fieldset class="field" style="border:0;padding:0;margin:0">
        <legend class="field__label" style="margin-bottom:6px">لون التمييز</legend>
        <div class="swatches">
          @foreach(['#F9C9DC' => 'وردي', '#D6E8F6' => 'سماوي', '#DCCFF5' => 'بنفسجي', '#CDEDE0' => 'أخضر فاتح', '#FFE9A8' => 'أصفر', '#FFD6C2' => 'خوخي'] as $hex => $name)
            <label><input type="radio" name="color" value="{{ $hex }}" @checked(old('color', $b?->color ?? '#F9C9DC') === $hex)><span style="background: {{ $hex }}" title="{{ $name }}"></span><span class="sr-only">{{ $name }}</span></label>
          @endforeach
        </div>
      </fieldset>
      <div class="row">
        <button class="btn" type="submit">{{ $b ? 'حفظ التعديلات' : 'إضافة العلامة' }}</button>
        @if($brands->isNotEmpty())<a class="btn btn--ghost" href="{{ route('brands.index') }}">إلغاء</a>@endif
      </div>
    </div>
  </form>
  @endif
  <div>
    @if($brands->isEmpty())
      <div class="card">@include('partials.empty', ['icon' => 'i-tag', 'title' => 'لا توجد علامات تجارية بعد', 'text' => 'أضف علامتك الأولى من النموذج، ثم انتقل مباشرة إلى الاستوديو.'])</div>
    @else
      <div class="table-wrap">
        <table class="table brand-table">
          <thead><tr><th scope="col">العلامة</th><th scope="col">النبرة واللهجة</th><th scope="col">المحتوى</th><th scope="col"><span class="sr-only">إجراءات</span></th></tr></thead>
          <tbody>
            @foreach($brands as $item)
              <tr>
                <td>
                  <div class="brand-cell">
                    <span class="brand-mark" style="background: {{ $item->color }}">{{ $item->initials() }}</span>
                    <span><b>{{ $item->name }}</b><small>{{ $item->industry ?: 'بدون مجال' }}</small></span>
                    @if($active?->id === $item->id)<span class="badge badge--accent">الحالية</span>@endif
                  </div>
                </td>
                <td style="white-space:nowrap">{{ $item->tone }}<br><span class="muted" style="font-size:12.5px">{{ config("brainify.dialects.{$item->dialect}") }}</span></td>
                <td style="white-space:nowrap">{{ $item->contents_count }} منشور<br><span class="muted" style="font-size:12.5px">{{ $item->plans_count }} يوم مخطط</span></td>
                <td>
                  <div class="actions">
                    @if($active?->id !== $item->id)
                      <form method="post" action="{{ route('brands.use', $item) }}">@csrf<button class="btn btn--secondary btn--sm" type="submit">تعيين كحالية</button></form>
                    @endif
                    <a class="btn btn--ghost btn--sm" href="{{ route('brands.index', ['edit' => $item->id]) }}#brand-form">تعديل</a>
                    <form method="post" action="{{ route('brands.destroy', $item) }}" data-confirm="سيتم حذف {{ $item->name }} وكل محتواها. هل تريد المتابعة؟">@csrf @method('delete')<button class="btn btn--ghost btn--sm" type="submit" aria-label="حذف {{ $item->name }}"><svg class="i" style="width:16px;height:16px" aria-hidden="true"><use href="#i-trash"/></svg></button></form>
                  </div>
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    @endif
  </div>

</div>
@endsection
