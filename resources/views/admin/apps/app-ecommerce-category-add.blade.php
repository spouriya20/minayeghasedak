@extends('admin.layouts.layoutMaster')
 
@section('title', ($category ? 'ویرایش دسته‌بندی' : 'افزودن دسته‌بندی') . ' - پنل مدیریت')
 
@section('content')
<h4 class="py-3 mb-4">
  <span class="text-muted fw-light">فروشگاه /</span>
  <span>{{ $category ? 'ویرایش دسته‌بندی' : 'افزودن دسته‌بندی' }}</span>
</h4>
 
<form action="{{ $category ? route('admin.ecommerce.category.update', $category->id) : route('admin.ecommerce.category.store') }}" method="POST" enctype="multipart/form-data">
  @csrf
  @if($category)
    @method('PUT')
  @endif
 
  <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center mb-3">
    <div class="d-flex flex-column justify-content-center">
      <h4 class="mb-1 mt-3">{{ $category ? 'ویرایش دسته‌بندی' : 'افزودن دسته‌بندی جدید' }}</h4>
    </div>
    <div class="d-flex align-content-center flex-wrap gap-3">
      <a href="{{ route('admin.ecommerce.category.list') }}" class="btn btn-outline-secondary">انصراف</a>
      <button type="submit" class="btn btn-primary">{{ $category ? 'ذخیره تغییرات' : 'افزودن' }}</button>
    </div>
  </div>
 
  @if ($errors->any())
    <div class="alert alert-danger">
      <ul class="mb-0">
        @foreach ($errors->all() as $error)
          <li>{{ $error }}</li>
        @endforeach
      </ul>
    </div>
  @endif
 
  <div class="row">
    <div class="col-12 col-lg-8">
      <div class="card mb-4">
        <div class="card-header">
          <h5 class="card-title mb-0">اطلاعات دسته‌بندی</h5>
        </div>
        <div class="card-body">
          <div class="form-floating form-floating-outline mb-4">
            <input type="text" class="form-control" id="name" name="name" value="{{ old('name', $category->name ?? '') }}" placeholder="عنوان دسته‌بندی">
            <label for="name">عنوان دسته‌بندی</label>
          </div>
 
          <div class="form-floating form-floating-outline">
            <select id="parent_id" name="parent_id" class="form-select">
              <option value="">— بدون والد (دسته‌بندی اصلی) —</option>
              @foreach($categoryOptions as $id => $label)
                <option value="{{ $id }}" @selected(old('parent_id', $category->parent_id ?? '') == $id)>
                  {{ $label }}
                </option>
              @endforeach
            </select>
            <label for="parent_id">دسته‌بندی والد</label>
          </div>
        </div>
      </div>
    </div>
 
    <div class="col-12 col-lg-4">
      <div class="card mb-4">
        <div class="card-header">
          <h5 class="card-title mb-0">تصویر</h5>
        </div>
        <div class="card-body">
          @if($category && $category->image)
            <img src="{{ asset($category->image) }}" alt="تصویر فعلی" class="rounded mb-3" style="width:100px;height:100px;object-fit:cover;">
            <p class="text-muted small">آپلود عکس جدید، عکس فعلی رو جایگزین می‌کنه.</p>
          @endif
          <input type="file" class="form-control" name="image" accept="image/*">
        </div>
      </div>
    </div>
  </div>
</form>
@endsection