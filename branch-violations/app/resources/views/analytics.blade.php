@extends('layouts.app')
@section('crumb', t('التحليلات', 'Analytics'))
@section('content')
@php
  $f = fn ($d) => $d->format('Y-m-d');
  // [label, lower-is-better]; the first group gets the big cards
  $main = ['violations' => [t('المخالفات', 'Violations'), true], 'closed' => [t('المغلقة', 'Closed'), false], 'avg_close_days' => [t('متوسط أيام الإغلاق', 'Avg days to close'), true], 'points' => [t('نقاط ممنوحة', 'Points awarded'), true]];
  $cctv = ['detections' => [t('رصد آلي مستلم', 'CCTV detections'), null], 'escalated' => [t('مصعّد', 'Escalated'), null], 'dismissed' => [t('مستبعد', 'Dismissed'), null]];
  $delta = function ($k, $lowGood) use ($cur, $prev) {
      $c = $cur[$k]; $p = $prev[$k]; $pct = $p ? round(($c - $p) / $p * 100) : null;
      $text = $pct === null ? ($p === 0 && $c ? t('جديد', 'new') : '—') : ($pct > 0 ? '▲' : ($pct < 0 ? '▼' : '=')).' '.abs($pct).'%';
      $cls = $lowGood === null || ! $pct ? '' : (($pct > 0) !== $lowGood ? 'up' : 'dn');
      return [$text, $cls, $p ?? '—'];
  };
  $preset = $f($to) === now()->toDateString() ? $days : null;
@endphp
<div class="ph"><div><h1>{{ t('التحليلات', 'Analytics') }}</h1><p>{{ $f($from) }} → {{ $f($to) }} · {{ t('مقارنة بالفترة السابقة', 'compared with the previous period') }}</p></div>
  <a class="btn s" href="{{ route('analytics.export', ['from' => $f($from), 'to' => $f($to)]) }}">{{ icon('dl', 16) }} {{ t('تصدير CSV', 'Export CSV') }}</a></div>
<div class="bar2">
  <div class="pills">@foreach([7, 30, 90] as $d)<a class="{{ $preset === $d ? 'on' : '' }}" href="{{ route('analytics', ['from' => now()->subDays($d - 1)->toDateString(), 'to' => now()->toDateString()]) }}">{{ $d }} {{ t('يوم', 'days') }}</a>@endforeach</div>
  <details class="flt" @if($errors->any()) open @endif><summary class="btn s">{{ icon('filt', 16) }} {{ t('فترة مخصصة', 'Custom range') }}</summary>
    <form class="card pad" method="get">
      <label for="from">{{ t('من', 'From') }}</label><input id="from" type="date" name="from" value="{{ $f($from) }}">
      <label for="to" style="margin-top:10px">{{ t('إلى', 'To') }}</label><input id="to" type="date" name="to" value="{{ $f($to) }}">
      <button class="btn blk" style="margin-top:12px">{{ t('تطبيق', 'Apply') }}</button></form></details>
</div>
@error('from')<div class="err">{{ $message }}</div>@enderror @error('to')<div class="err">{{ $message }}</div>@enderror
<div class="stats">
@foreach($main as $k => [$label, $lowGood])@continue(! array_key_exists($k, $cur))
  @php [$text, $cls, $was] = $delta($k, $lowGood); @endphp
  <div class="stat"><small>{{ $label }}</small><b>{{ $cur[$k] ?? '—' }}</b><span class="dl {{ $cls }}">{{ $text }}</span> <small>{{ t('السابق', 'was') }} {{ $was }}</small></div>
@endforeach
</div>
@if(array_key_exists('detections', $cur))
<div class="stat strip">
@foreach($cctv as $k => [$label, $lowGood])
  @php [$text, $cls, $was] = $delta($k, $lowGood); @endphp
  <div><small>{{ $label }}</small> <b>{{ $cur[$k] }}</b> <span class="dl">{{ $text }}</span></div>
@endforeach
</div>
@endif
<div class="card pad soft"><h3>{{ t('المخالفات يومياً', 'Violations per day') }}</h3>{!! \App\Support\Charts::area($series, '#e8702a', 1100, 240) !!}@if(count($series) < 2)<div class="empty">—</div>@endif</div>
<div class="grid c2">
  <div class="card pad soft"><h3>{{ t('حسب النوع', 'By type') }}</h3>
  @forelse($byType as [$n, $c])<div class="rank"><span>{{ $n }}</span><b>{{ $c }}</b><div class="bar"><i style="width:{{ round($c / $byType[0][1] * 100) }}%"></i></div></div>@empty<div class="empty">—</div>@endforelse</div>
  <div class="card pad soft"><h3>{{ t('أعلى الفروع', 'Top branches') }}</h3>
  @forelse($byBranch as [$n, $c, $id])<a class="rank" href="{{ route('branches.show', $id) }}"><span>{{ $n }}</span><b>{{ $c }}</b><div class="bar"><i style="width:{{ round($c / $byBranch[0][1] * 100) }}%"></i></div></a>@empty<div class="empty">—</div>@endforelse</div>
</div>
@endsection
