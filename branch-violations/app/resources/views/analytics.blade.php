@extends('layouts.app')
@section('crumb', t('التحليلات', 'Analytics'))
@section('content')
@php
  $f = fn ($d) => $d->format('Y-m-d');
  // [key, label, lower-is-better, suffix]
  $kpis = [['violations', t('المخالفات', 'Violations'), true, ''], ['closed', t('المغلقة', 'Closed'), false, ''], ['avg_close_days', t('متوسط أيام الإغلاق', 'Avg days to close'), true, ''],
    ['detections', t('رصد آلي مستلم', 'CCTV detections'), null, ''], ['escalated', t('مصعّد', 'Escalated'), null, ''], ['dismissed', t('مستبعد', 'Dismissed'), null, ''], ['points', t('نقاط ممنوحة', 'Points awarded'), true, '']];
@endphp
<div class="ph"><div><h1>{{ t('التحليلات', 'Analytics') }}</h1><p>{{ $f($from) }} → {{ $f($to) }} ({{ $days }} {{ t('يوم', 'days') }}) · {{ t('مقارنة بـ', 'vs') }} {{ $f($pFrom) }} → {{ $f($pTo) }}</p></div>
  <form class="row" method="get" style="gap:8px"><input type="date" name="from" value="{{ $f($from) }}" style="width:150px"><input type="date" name="to" value="{{ $f($to) }}" style="width:150px"><button class="btn s">{{ icon('filt', 16) }} {{ t('تطبيق', 'Apply') }}</button>
    <a class="btn" href="{{ route('analytics.export', ['from' => $f($from), 'to' => $f($to)]) }}">{{ icon('dl', 16) }} {{ t('تصدير CSV', 'Export CSV') }}</a></form></div>
@error('from')<div class="err">{{ $message }}</div>@enderror @error('to')<div class="err">{{ $message }}</div>@enderror
<div class="grid" style="grid-template-columns:repeat(auto-fit,minmax(180px,1fr));margin-bottom:18px">
@foreach($kpis as [$k, $label, $lowGood, $sfx])@continue(! array_key_exists($k, $cur))
  @php $c = $cur[$k]; $p = $prev[$k]; $pct = $p ? round(($c - $p) / $p * 100) : null; $up = $pct !== null && $pct > 0; $good = $lowGood === null || $pct === 0 || $pct === null ? null : ($up !== $lowGood); @endphp
  <div class="card pad"><small class="mu">{{ $label }}</small><b style="font-size:30px;display:block;letter-spacing:-1px">{{ $c ?? '—' }}</b>
    <small style="color:{{ $good === null ? 'var(--mu)' : ($good ? '#15803d' : '#b91c1c') }}">@if($pct === null){{ $p === 0 && $c ? t('جديد', 'new') : '—' }}@else{{ $up ? '▲' : ($pct < 0 ? '▼' : '=') }} {{ abs($pct) }}%@endif <span class="mu">({{ $p ?? '—' }})</span></small></div>
@endforeach</div>
<div class="grid c32">
<div class="card pad"><h3 style="margin:0 0 8px">{{ t('المخالفات يومياً', 'Violations per day') }}</h3>{!! \App\Support\Charts::area($series) !!}@if(count($series) < 2)<div class="empty">—</div>@endif</div>
<div>
<div class="card" style="margin-bottom:18px"><div class="ch"><h3>{{ t('حسب النوع', 'By type') }}</h3></div>@forelse($byType as [$n, $c])<div class="qi" style="cursor:default"><span style="flex:1">{{ $n }}</span><b>{{ $c }}</b></div>@empty<div class="empty">—</div>@endforelse</div>
<div class="card"><div class="ch"><h3>{{ t('أعلى الفروع', 'Top branches') }}</h3></div>@forelse($byBranch as [$n, $c, $id])<a class="qi" href="{{ route('branches.show', $id) }}"><span style="flex:1">{{ $n }}</span><b>{{ $c }}</b></a>@empty<div class="empty">—</div>@endforelse</div>
</div></div>
@endsection
