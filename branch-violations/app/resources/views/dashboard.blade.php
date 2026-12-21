@extends('layouts.app')
@section('crumb', t('الرئيسية', 'Home'))
@section('content')
@php
  $u = auth()->user();
  $cards = array_values(array_filter([
    [route('triage.index'), 'eye', t('الرصد الآلي', 'Tickets'), t('راجع الرصدات واحدة تلو الأخرى', 'Review detections one at a time'), $triage ? $triage.' '.t('بانتظار الفرز', 'waiting in triage') : null, 'or', $triage !== null],
    [route('violations.index'), 'list', t('المخالفات', 'Violations'), t('الإصدار والإفادة والاعتماد', 'Issue, respond and approve'), $overdue ? $overdue.' '.t('متأخرة', 'overdue') : $open.' '.t('مفتوحة', 'open'), $overdue ? 'rd' : 'gy', true],
    [route('live'), 'cam', t('البث المباشر', 'Live feed'), t('شاهد الكاميرات مباشرة', 'Watch your cameras live'), null, null, $u->hasRole('monitor', 'reviewer', 'manager', 'admin')],
    [route('analytics'), 'chart', t('التحليلات', 'Analyze'), t('الاتجاهات والمقارنة والتصدير', 'Trends, compare periods, export'), null, null, true],
    [route('map'), 'globe', t('خريطة الفروع', 'Branch map'), t('أين تتركز المخالفات', 'Where violations cluster'), null, null, true],
    [route('penalties.index'), 'scale', t('النقاط والعقوبات', 'Points & sanctions'), t('حالة كل فرع', 'Where each branch stands'), null, null, ! $u->hasRole('monitor')],
    [route('admin.users.index'), 'org', t('الإعدادات', 'Settings'), t('المستخدمون والكاميرات وسير العمل', 'Users, cameras and workflow'), null, null, $u->hasRole('admin')],
  ], fn ($c) => $c[6]));
@endphp
<div class="ph"><div><h1>{{ t('مرحبًا', 'Hello') }}, {{ \Illuminate\Support\Str::before($u->name, ' ') }}</h1><p>{{ $u->company?->name ?? t('كل العلامات', 'All brands') }}</p></div></div>
<div class="hc">@foreach($cards as [$url, $ico, $title, $desc, $chip, $tone])
  <a class="card hk" href="{{ $url }}"><i>{{ icon($ico, 26) }}</i><div><h3>{{ $title }}</h3><p>{{ $desc }}</p>@if($chip)<span class="chp {{ $tone }}">{{ $chip }}</span>@endif</div><span class="flip">{{ icon('chev', 18) }}</span></a>
@endforeach</div>
@endsection
