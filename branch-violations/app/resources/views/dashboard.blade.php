@extends('layouts.app')
@section('crumb', t('لوحة المتابعة', 'Dashboard'))
@section('content')
@php
  use App\Support\Charts; use App\Support\Workflow;
  $col = Workflow::statuses()->map->color->all();
  [$qr, $qw, $qc] = [Workflow::queue('review'), Workflow::queue('response'), Workflow::closedKey()];
  $kpis = [
    ['list', t('إجمالي المخالفات', 'Total violations'), $total, route('violations.index')],
    ['eye', t('بانتظار المراجعة', 'Awaiting review'), $byStatus[$qr] ?? 0, route('violations.index', ['status' => $qr])],
    ['msg', t('بانتظار إفادة الفرع', 'Awaiting branch'), $byStatus[$qw] ?? 0, route('violations.index', ['status' => $qw])],
    ['warn', t('متأخرة عن المدة', 'Overdue'), $overdue, route('violations.index', ['overdue' => 1])],
    ['ok', t('مغلقة', 'Closed'), $byStatus[$qc] ?? 0, route('violations.index', ['status' => $qc])],
  ];
  $maxC = max(1, $byCompany->max(fn ($r) => $r[1]) ?? 1); $maxT = max(1, $byType->max(fn ($r) => $r[1]) ?? 1);
@endphp
<div class="ph"><div><h1>{{ t('لوحة المتابعة', 'Dashboard') }}</h1><p>{{ t('نظرة شاملة على المخالفات ضمن نطاقك', 'Overview of violations within your scope') }}</p></div></div>
<div class="grid c5" style="margin-bottom:18px">
@foreach ($kpis as [$ico, $label, $n, $url])
  <a href="{{ $url }}" class="card kpi"><div class="ki">{{ icon($ico, 19) }}</div><small>{{ $label }}</small><b>{{ $n }}</b></a>
@endforeach
</div>
<div class="grid c32" style="margin-bottom:18px">
  <div class="card"><div class="ch"><div><h3>{{ t('المخالفات المرصودة', 'Observations logged') }}</h3><small>{{ t('يوميًا — آخر ٣٠ يومًا', 'Daily — last 30 days') }}</small></div></div><div class="pad">{{ Charts::area($trend) }}</div></div>
  <div class="card"><div class="ch"><h3>{{ t('حسب الحالة', 'By status') }}</h3></div><div class="pad row" style="gap:24px;flex-wrap:nowrap">
    {{ Charts::donut(collect($col)->map(fn ($c, $s) => ['v' => $byStatus[$s] ?? 0, 'c' => $c])->values()->all(), (string) $total, t('مخالفة', 'total')) }}
    <div class="leg" style="flex:1">@foreach ($col as $s => $c)<div><span><i style="background:{{ $c }}"></i>{{ Workflow::label($s) }}</span><b>{{ $byStatus[$s] ?? 0 }}</b></div>@endforeach</div>
  </div></div>
</div>
<div class="grid c2" style="margin-bottom:18px">
  <div class="card"><div class="ch"><h3>{{ t('حسب الشركة', 'By company') }}</h3></div><div class="pad">
    @forelse ($byCompany as [$c, $n])<div class="hb"><span>{{ $c->name }}</span><div class="bar"><i style="width:{{ $n / $maxC * 100 }}%"></i></div><b>{{ $n }}</b></div>@empty<div class="empty">—</div>@endforelse
  </div></div>
  <div class="card"><div class="ch"><h3>{{ t('حسب نوع المخالفة', 'By violation type') }}</h3></div><div class="pad">
    @foreach ($byType as [$tp, $n])<div class="hb"><span>{{ $tp->name }}</span><div class="bar"><i style="width:{{ $n / $maxT * 100 }}%"></i></div><b>{{ $n }}</b></div>@endforeach
  </div></div>
</div>
<div class="card"><div class="ch"><h3>{{ t('أحدث المخالفات', 'Recent violations') }}</h3><a style="color:var(--g);font-weight:600" href="{{ route('violations.index') }}">{{ t('عرض الكل', 'View all') }}</a></div>
@include('violations._table', ['violations' => $recent])</div>
@endsection
