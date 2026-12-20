@extends('layouts.app')
@section('crumb', $branch->label)
@section('content')
@php $kind = ['violation' => [t('مخالفة', 'Violation'), 'hi'], 'detection' => [t('رصد آلي', 'CCTV'), 'md'], 'sanction' => [t('عقوبة', 'Sanction'), 'hi']]; @endphp
<div class="row mu" style="margin-bottom:12px"><a href="{{ route('map') }}">{{ t('خريطة الفروع', 'Branch map') }}</a><span class="flip">{{ icon('chev', 14) }}</span><b style="color:var(--ink)">{{ $branch->label }}</b></div>
<div class="ph"><div class="cell">@include('partials.bt', ['c' => $branch->company])<div><h1>{{ $branch->label }}</h1><p>{{ $branch->company->name }} · {{ $branch->region->name }} · <span class="mono">{{ $branch->code }}</span></p></div></div>
  <div class="row">@if($active !== null)<span class="tag">{{ t('النقاط النشطة', 'Active points') }}: {{ $active }}</span>@endif @if($branch->sanctionLevel)<span class="tag hi">{{ $branch->sanctionLevel->label }}</span>@endif</div></div>
<div class="card"><div class="ch"><h3>{{ t('السجل الزمني', 'Timeline') }}</h3><small>{{ t('الأحدث أولاً', 'Newest first') }}</small></div>
@forelse($events as $e)<a class="qi" href="{{ $e['url'] }}"><div style="flex:1"><b>{{ $e['title'] }}</b><div class="mu" style="font-size:12.5px">{{ $e['at']->setTimezone($branch->timezone)->format('Y-m-d H:i') }} · {{ $e['sub'] }}</div></div><span class="tag {{ $kind[$e['kind']][1] }}">{{ $kind[$e['kind']][0] }}</span></a>
@empty<div class="empty">{{ t('لا توجد أحداث', 'No events yet') }}</div>@endforelse</div>
@endsection
