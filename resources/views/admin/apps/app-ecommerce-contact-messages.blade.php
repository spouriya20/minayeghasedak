@extends('admin.layouts.layoutMaster')
 
@section('title', 'پیام‌های تماس - پنل مدیریت')
 
@section('content')
<h4 class="py-3 mb-4">
  <span class="text-muted fw-light">فروشگاه /</span> پیام‌های تماس
</h4>
 
@if (session('success'))
  <div class="alert alert-success">{{ session('success') }}</div>
@endif
 
<p class="text-muted mb-4">
  {{ $messages->total() }} پیام
  @if (count($newIds) > 0)
    — <span class="text-primary fw-bold">{{ count($newIds) }} پیام جدید</span>
  @endif
</p>
 
@forelse ($messages as $message)
  @php $isNew = in_array($message->id, $newIds); @endphp
 
  <div class="card mb-3 {{ $isNew ? 'border border-primary' : '' }}">
    <div class="card-body">
 
      <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-3">
        <div>
          <h6 class="mb-1">
            {{ $message->name }}
            {{-- «جدید» یعنی پیامی که قبل از باز شدن همین صفحه خوانده نشده بود؛ با بازدید بعدی برداشته می‌شود --}}
            @if ($isNew)
              <span class="badge bg-primary ms-2">جدید</span>
            @endif
          </h6>
          <div class="small text-muted">
            {{ \Morilog\Jalali\Jalalian::fromCarbon($message->created_at)->format('Y/m/d H:i') }}
          </div>
        </div>
 
        <form method="POST" action="{{ route('admin.ecommerce.contact.messages.destroy', $message) }}"
              onsubmit="return confirm('این پیام برای همیشه حذف شود؟');">
          @csrf
          @method('DELETE')
          <button type="submit" class="btn btn-sm btn-outline-danger">حذف</button>
        </form>
      </div>
 
      <div class="d-flex flex-wrap gap-4 mb-3 small">
        @if ($message->phone)
          <a href="tel:{{ $message->phone }}" dir="ltr"><i class="mdi mdi-phone-outline me-1"></i>{{ $message->phone }}</a>
        @endif
        @if ($message->email)
          <a href="mailto:{{ $message->email }}" dir="ltr"><i class="mdi mdi-email-outline me-1"></i>{{ $message->email }}</a>
        @endif
      </div>
 
      @if ($message->subject)
        <p class="fw-bold mb-2">{{ $message->subject }}</p>
      @endif
 
      {{-- متن پیام از بیرون می‌آید؛ همیشه با e() امن می‌شود و فقط خط‌های جدیدش حفظ می‌شود --}}
      <p class="mb-0" style="line-height:2;">{!! nl2br(e($message->message)) !!}</p>
 
    </div>
  </div>
@empty
  <div class="card">
    <div class="card-body text-center text-muted py-5">
      هنوز پیامی از فرم تماس با ما ثبت نشده است.
    </div>
  </div>
@endforelse
 
<div class="mt-4">
  {{ $messages->links('pagination::bootstrap-5') }}
</div>
 
@endsection
 ContactMessage.php