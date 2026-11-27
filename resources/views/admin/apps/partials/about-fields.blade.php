{{--
    فیلدهای متنی ساده‌ی فرم «صفحه‌ی درباره ما».
    ورودی‌ها:
      $fields  ⇐ نام فیلد => [برچسب, نوع (input|textarea), حداکثر طول, توضیح, ارتفاع textarea, کلاس ستون]
      $about   ⇐ محتوای فعلی صفحه (از AboutContent::get())
    مقدار هر فیلد: old() اگر ذخیره رد شده بود، وگرنه متن فعلی صفحه (ذخیره‌شده یا پیش‌فرض)
--}}
@foreach ($fields as $field => $meta)
  @php
      $name = 'about_' . $field;
      $value = old($name, $about[$field] ?? '');
      $colClass = $meta[5] ?? 'col-12';
  @endphp
  <div class="{{ $colClass }}">
    <div class="form-floating form-floating-outline">
      @if ($meta[1] === 'input')
        <input type="text" class="form-control" id="{{ $name }}" name="{{ $name }}" maxlength="{{ $meta[2] }}" value="{{ $value }}">
      @else
        <textarea class="form-control" id="{{ $name }}" name="{{ $name }}" maxlength="{{ $meta[2] }}" style="height:{{ ($meta[4] ?? 0) ?: 100 }}px">{{ $value }}</textarea>
      @endif
      <label for="{{ $name }}">{{ $meta[0] }}</label>
    </div>
    @if (($meta[3] ?? '') !== '')
      <div class="form-text">{{ $meta[3] }}</div>
    @endif
    @error($name) <p class="text-danger small mt-1">{{ $message }}</p> @enderror
  </div>
@endforeach
 