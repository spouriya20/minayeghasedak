{{--
    نمایش وضعیت سفارش به فارسی روشن.
    استفاده:
      @include('partials.order-status', ['order' => $order])                    ← فقط برچسب رنگی کوتاه (برای جدول/لیست)
      @include('partials.order-status', ['order' => $order, 'mode' => 'full'])  ← توضیح کامل + مراحل پیشرفت
--}}
@php
    $mode = $mode ?? 'badge';
    $os = \App\Support\OrderStatus::for($order);
@endphp

@once
<style>
    .mq-os-badge { display: inline-flex; align-items: center; gap: 5px; padding: 3px 12px; border-radius: 999px; font-size: 12.5px; font-weight: 700; line-height: 1.8; white-space: nowrap; }
    .mq-os-badge.is-success { background: #e4f5ec; color: #1d7a4b; }
    .mq-os-badge.is-info    { background: #e3f1f6; color: #076c83; }
    .mq-os-badge.is-warning { background: #fff3d9; color: #8a6100; }
    .mq-os-badge.is-danger  { background: #fdeae7; color: #a8392b; }

    .mq-os-box { border-radius: 16px; padding: 18px 20px; border: 1px solid; }
    .mq-os-box.is-success { background: #f2fbf6; border-color: #bfe3cd; }
    .mq-os-box.is-info    { background: #f1f8fb; border-color: #c4e0ea; }
    .mq-os-box.is-warning { background: #fffaf0; border-color: #ecd49b; }
    .mq-os-box.is-danger  { background: #fef6f5; border-color: #f0c4bd; }
    .mq-os-head { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; }
    .mq-os-head > i { font-size: 30px; }
    .mq-os-box.is-success .mq-os-head > i { color: #1d7a4b; }
    .mq-os-box.is-info .mq-os-head > i { color: #076c83; }
    .mq-os-box.is-warning .mq-os-head > i { color: #b5842a; }
    .mq-os-box.is-danger .mq-os-head > i { color: #b3432f; }
    .mq-os-head strong { font-size: 15.5px; color: #241C58; }
    .mq-os-text { margin: 10px 0 0; font-size: 13.5px; line-height: 2.05; color: #3d3a58; }
    .mq-os-track { margin: 8px 0 0; font-size: 13.5px; }
    .mq-os-track b { background: #fff; border: 1px dashed #b9b4cf; border-radius: 8px; padding: 2px 10px; }

    .mq-os-steps { list-style: none; margin: 16px 0 0; padding: 0; display: flex; gap: 6px; }
    .mq-os-steps li { flex: 1; text-align: center; font-size: 12px; color: #8b88a2; position: relative; }
    .mq-os-steps li span { display: flex; width: 26px; height: 26px; margin: 0 auto 4px; border-radius: 50%; align-items: center; justify-content: center; background: #e6e3eb; color: #6d6a85; font-weight: 700; font-size: 12px; }
    .mq-os-steps li.is-done { color: #1d7a4b; }
    .mq-os-steps li.is-done span { background: #1d7a4b; color: #fff; }
    .mq-os-steps li.is-current { color: #076c83; font-weight: 700; }
    .mq-os-steps li.is-current span { background: #076c83; color: #fff; box-shadow: 0 0 0 4px rgba(7, 108, 131, .18); }
    .mq-os-steps li.is-failed { color: #b3432f; font-weight: 700; }
    .mq-os-steps li.is-failed span { background: #b3432f; color: #fff; }
    @media (max-width: 560px) { .mq-os-steps li { font-size: 10.5px; } }
</style>
@endonce

@if ($mode === 'badge')
    <span class="mq-os-badge is-{{ $os['tone'] }}"><i class="{{ $os['icon'] }}"></i>{{ $os['label'] }}</span>
@else
    <div class="mq-os-box is-{{ $os['tone'] }}">
        <div class="mq-os-head">
            <i class="{{ $os['icon'] }}"></i>
            <strong>{{ $os['headline'] }}</strong>
            <span class="mq-os-badge is-{{ $os['tone'] }}">{{ $os['label'] }}</span>
        </div>
        <p class="mq-os-text">{{ $os['text'] }}</p>
        @if ($os['tracking'])
            <p class="mq-os-track">کد رهگیری پست: <b dir="ltr">{{ $os['tracking'] }}</b></p>
        @endif
        <ol class="mq-os-steps">
            @foreach ($os['steps'] as $step)
                <li class="is-{{ $step['state'] }}"><span>{{ $step['state'] === 'failed' ? '✕' : ($step['state'] === 'done' ? '✓' : $loop->iteration) }}</span>{{ $step['label'] }}</li>
            @endforeach
        </ol>
    </div>
@endif
