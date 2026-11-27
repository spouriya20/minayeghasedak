@isset($pageConfigs)
{!! \App\Helpers\Helpers::updatePageConfig($pageConfigs) !!}
@endisset
@php
$configData = \App\Helpers\Helpers::appClasses();
@endphp

{{-- Simplified: this admin panel only ever uses the vertical layout, so we include it directly
     instead of the original conditional that also handled horizontal/blank/front layouts --}}
@include('admin.layouts.contentNavbarLayout')
