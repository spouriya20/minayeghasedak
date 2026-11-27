@extends('admin.layouts.layoutMaster')
 
@section('title', ($post ? 'ویرایش مقاله' : 'افزودن مقاله') . ' - پنل مدیریت')
 
@section('content')
 
<!-- Quill CSS مستقیم اینجا لود می‌شه، نه توی vendor-style،
     تا مطمئن باشیم صرف‌نظر از رفتار لایوت حتماً لود می‌شه -->
<link href="https://cdnjs.cloudflare.com/ajax/libs/quill/1.3.7/quill.snow.min.css" rel="stylesheet">
 
<h4 class="py-3 mb-4">
  <span class="text-muted fw-light">بلاگ /</span> {{ $post ? 'ویرایش مقاله' : 'افزودن مقاله جدید' }}
</h4>
 
@if ($errors->any())
  <div class="alert alert-danger">
    <ul class="mb-0">
      @foreach ($errors->all() as $error)
        <li>{{ $error }}</li>
      @endforeach
    </ul>
  </div>
@endif
 
<form method="POST"
      action="{{ $post ? route('admin.ecommerce.blog.update', $post->id) : route('admin.ecommerce.blog.store') }}"
      enctype="multipart/form-data">
  @csrf
  @if ($post)
    @method('PUT')
  @endif
 
  <div class="row">
    <div class="col-12 col-lg-8">
 
      <!-- عنوان و خلاصه -->
      <div class="card mb-4">
        <div class="card-body">
          <div class="row g-4">
            <div class="col-12">
              <div class="form-floating form-floating-outline">
                <input type="text" class="form-control" id="title" name="title" maxlength="255"
                       value="{{ old('title', $post->title ?? '') }}">
                <label for="title">عنوان مقاله</label>
              </div>
              @error('title') <p class="text-danger small mt-1">{{ $message }}</p> @enderror
            </div>
 
            <div class="col-12">
              <div class="form-floating form-floating-outline">
                <textarea class="form-control" id="excerpt" name="excerpt" maxlength="500" style="height:80px">{{ old('excerpt', $post->excerpt ?? '') }}</textarea>
                <label for="excerpt">خلاصه (زیرعنوان کوتاه، نمایش در کارت مقاله و توضیح گوگل)</label>
              </div>
              @error('excerpt') <p class="text-danger small mt-1">{{ $message }}</p> @enderror
            </div>
          </div>
        </div>
      </div>
 
      <!-- ویرایشگر محتوا -->
      <div class="card mb-4">
        <div class="card-header">
          <h5 class="card-title m-0">متن کامل مقاله</h5>
        </div>
        <div class="card-body">
          <div id="quill-editor" style="height:350px;"></div>
 
          {{-- محتوای فعلی داخل یک textarea «escape‌شده» می‌آید (نه مستقیم در HTML صفحه)، و بعد از طریق
               مبدل امن Quill داخل ویرایشگر گذاشته می‌شود؛ پس حتی اگر متنی مخرب باشد اجرا نمی‌شود. --}}
          <textarea id="content-source" style="display:none;" aria-hidden="true">{{ old('content', $post->content ?? '') }}</textarea>
          <textarea name="content" id="content-hidden-input" style="display:none;"></textarea>
 
          @error('content') <p class="text-danger small mt-1">{{ $message }}</p> @enderror
          <p id="editor-loading-msg" class="text-muted small mt-2">در حال بارگذاری ویرایشگر...</p>
          <p class="text-muted small mt-2 mb-0">برای سئوی بهتر: عنوان‌های میانی را با «عنوان» (H2/H3) بنویسید و برای عکس‌های داخل متن توضیح (alt) بگذارید. کدهای اسکریپت و iframe هنگام ذخیره خودکار حذف می‌شوند.</p>
        </div>
      </div>
 
    </div>
 
    <div class="col-12 col-lg-4">
 
      <!-- انتشار -->
      <div class="card mb-4">
        <div class="card-header">
          <h5 class="card-title m-0">وضعیت انتشار</h5>
        </div>
        <div class="card-body">
          <div class="form-check form-switch">
            <input class="form-check-input" type="checkbox" id="is_published" name="is_published" value="1"
                   @checked(old('is_published', $post->is_published ?? false))>
            <label class="form-check-label" for="is_published">منتشر شود</label>
          </div>
        </div>
      </div>
 
      <!-- دسته -->
      <div class="card mb-4">
        <div class="card-header">
          <h5 class="card-title m-0">دسته (برچسب نمایشی)</h5>
        </div>
        <div class="card-body">
          <div class="form-floating form-floating-outline">
            <input type="text" class="form-control" id="category" name="category" maxlength="100"
                   value="{{ old('category', $post->category ?? '') }}" placeholder="مثال: میناکاری">
            <label for="category">دسته</label>
          </div>
        </div>
      </div>
 
      <!-- تصویر شاخص -->
      <div class="card mb-4">
        <div class="card-header">
          <h5 class="card-title m-0">تصویر شاخص</h5>
        </div>
        <div class="card-body">
          @if (!empty($post->image))
            <img src="{{ asset($post->image) }}" alt="تصویر فعلی" class="mb-3 d-block" style="max-width:100%;border-radius:8px;">
          @endif
          <input type="file" class="form-control" name="image" accept="image/png,image/jpeg,image/webp">
          <div class="form-text">
            هر عکسی با هر اندازه‌ای قابل قبول است (jpg، png یا webp، حداکثر ۲ مگابایت). سایت خودکار آن را به نسبت ۱۶ به ۱۰ (کادر کارت مقاله) درمی‌آورد؛ بدون کشیدگی و بدون بریدن.
          </div>
          @error('image') <p class="text-danger small mt-1">{{ $message }}</p> @enderror
        </div>
      </div>
 
      <div class="d-grid">
        <button type="submit" class="btn btn-primary">{{ $post ? 'ذخیره تغییرات' : 'افزودن مقاله' }}</button>
      </div>
 
    </div>
  </div>
</form>
 
<!-- اسکریپت Quill هم همینجا، بعد از HTML صفحه، تا مطمئن شیم DOM آماده‌ست -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/quill/1.3.7/quill.min.js"></script>
<script>
  var quill = new Quill('#quill-editor', {
    theme: 'snow',
    modules: {
      toolbar: [
        [{ header: [2, 3, false] }],
        ['bold', 'italic', 'underline'],
        [{ list: 'ordered' }, { list: 'bullet' }],
        ['link'],
        ['clean']
      ]
    }
  });
 
  // محتوای قبلی از مسیر امن Quill وارد ویرایشگر می‌شود (اسکریپت و ویژگی‌های ناشناخته حذف می‌شود)
  var source = document.getElementById('content-source');
  if (source && source.value.trim() !== '') {
    quill.clipboard.dangerouslyPasteHTML(source.value);
  }
 
  document.getElementById('editor-loading-msg').remove();
 
  var hiddenInput = document.getElementById('content-hidden-input');
  var form = hiddenInput.closest('form');
 
  form.addEventListener('submit', function () {
    hiddenInput.value = quill.root.innerHTML;
  });
</script>
@endsection
