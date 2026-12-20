@extends('layouts.app')
@section('crumb', t('النقاط والعقوبات', 'Points & sanctions'))
@section('content')
@php $max = max(1, (int) $branches->max('active_points')); @endphp
<div class="ph"><div><h1>{{ t('النقاط والعقوبات', 'Points & sanctions') }}</h1><p>{{ t('رصيد النقاط النشطة لكل فرع ومستوى العقوبة الحالي', 'Active points per branch and current sanction level') }}</p></div></div>
<div class="grid c5" style="margin-bottom:18px">
  <div class="card kpi"><div class="ki">{{ icon('scale', 19) }}</div><small>{{ t('إجمالي النقاط النشطة', 'Total active points') }}</small><b>{{ $totalActive }}</b></div>
  <div class="card kpi"><div class="ki">{{ icon('warn', 19) }}</div><small>{{ t('فروع عليها عقوبة', 'Branches under sanction') }}</small><b>{{ $sanctioned }}</b></div>
</div>
<div class="grid c32">
<div class="card"><div class="ch"><h3>{{ t('ترتيب الفروع', 'Branch standings') }}</h3></div>
<table><thead><tr><th>#</th><th>{{ t('الفرع', 'Branch') }}</th><th style="width:200px">{{ t('النقاط النشطة', 'Active points') }}</th><th>{{ t('مستوى العقوبة', 'Sanction level') }}</th></tr></thead><tbody>
@forelse($branches as $b)
@php $p = (int) $b->active_points; @endphp
<tr class="k" onclick="location='{{ route('penalties.branch', $b->id) }}'">
  <td class="mu">{{ $branches->firstItem() + $loop->index }}</td>
  <td><div class="cell">@include('partials.bt', ['c' => $b->company])<div><b>{{ $b->label }}</b><small>{{ $b->company->name }}</small></div></div></td>
  <td><div class="row" style="flex-wrap:nowrap;gap:10px"><div class="bar {{ $p >= 20 ? 'r' : ($p >= 10 ? 'w' : '') }}" style="flex:1"><i style="width:{{ max(0, $p) / $max * 100 }}%"></i></div><b>{{ $p }}</b></div></td>
  <td>@if($b->sanctionLevel)<span class="tag {{ $b->sanctionLevel->refer_hr ? 'hi' : 'md' }}">{{ $b->sanctionLevel->label }}</span>@else<span class="mu">—</span>@endif</td>
</tr>
@empty<tr><td colspan="4"><div class="empty">—</div></td></tr>@endforelse
</tbody></table>{{ $branches->links('partials.pager') }}</div>
<div class="card"><div class="ch"><h3>{{ t('آخر العقوبات', 'Recent sanctions') }}</h3></div>
@forelse($recent as $e)<a href="{{ route('penalties.branch', $e->branch_id) }}" class="qi">@include('partials.bt', ['c' => $e->branch->company])<div style="flex:1"><b>{{ $e->branch->label }}</b><div class="mu" style="font-size:12.5px">{{ $e->level->label }} · {{ $e->points }} {{ t('نقطة', 'pts') }} · {{ $e->triggered_at->format('Y-m-d') }}</div>@if($e->refer_hr)<span class="tag hi" style="margin-top:4px">{{ t('إحالة للموارد البشرية', 'Refer to HR') }}</span>@endif</div></a>
@empty<div class="empty">—</div>@endforelse</div>
</div>
@endsection
