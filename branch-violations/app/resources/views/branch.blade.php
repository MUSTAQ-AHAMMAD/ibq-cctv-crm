@extends('layouts.app')
@section('crumb', $branch->label)
@section('content')
@php $kind = ['violation' => [t('مخالفة', 'Violation'), 'hi', 'warn'], 'detection' => [t('رصد آلي', 'CCTV'), 'md', 'cam'], 'sanction' => [t('عقوبة', 'Sanction'), 'hi', 'scale']]; @endphp
<div class="row mu" style="margin-bottom:12px"><a href="{{ route('map') }}">{{ icon('chev', 14) }}</a><a href="{{ route('map') }}">{{ t('خريطة الفروع', 'Branch map') }}</a></div>
<div class="ph"><div class="cell">@include('partials.bt', ['c' => $branch->company])<div><h1>{{ $branch->label }}</h1><p>{{ $branch->company->name }} · {{ $branch->region->name }} · <span class="mono">{{ $branch->code }}</span></p></div></div>
  <div class="row">@if($active !== null)<span class="chp gy">{{ t('النقاط النشطة', 'Active points') }}: {{ $active }}</span>@endif @if($branch->sanctionLevel)<span class="chp rd">{{ $branch->sanctionLevel->label }}</span>@endif</div></div>
<div class="vl">
@forelse($events as $e)
  <a class="vr" href="{{ $e['url'] }}"><span class="ei">{{ icon($kind[$e['kind']][2], 20) }}</span>
    <span class="vb"><b>{{ $e['title'] }}</b><small>{{ $e['at']->setTimezone($branch->timezone)->format('Y-m-d H:i') }} · {{ $e['sub'] }}</small></span>
    <span class="tag {{ $kind[$e['kind']][1] }}">{{ $kind[$e['kind']][0] }}</span></a>
@empty<div class="empty">{{ t('لا توجد أحداث', 'No events yet') }}</div>@endforelse
</div>
@endsection
