@extends('layouts.app')
@section('crumb', t('النقاط والعقوبات', 'Points & sanctions'))
@section('content')
@php $max = max(1, (int) $branches->max('active_points')); @endphp
<div class="ph"><div><h1>{{ t('النقاط والعقوبات', 'Points & sanctions') }}</h1><p>{{ t('رصيد النقاط النشطة لكل فرع ومستوى العقوبة الحالي', 'Active points per branch and current sanction level') }}</p></div></div>
<div class="stats">
  <div class="stat"><small>{{ t('إجمالي النقاط النشطة', 'Total active points') }}</small><b>{{ $totalActive }}</b></div>
  <div class="stat"><small>{{ t('فروع عليها عقوبة', 'Branches under sanction') }}</small><b>{{ $sanctioned }}</b></div>
</div>
<div class="grid c32">
<div><div class="vl">
@forelse($branches as $b)
@php $p = (int) $b->active_points; @endphp
  <a class="vr" href="{{ route('penalties.branch', $b->id) }}"><small class="mu">{{ $branches->firstItem() + $loop->index }}</small>@include('partials.bt', ['c' => $b->company])
    <span class="vb"><b>{{ $b->label }}</b><small>{{ $b->company->name }}</small><span class="bar {{ $p >= 20 ? 'r' : ($p >= 10 ? 'w' : '') }}"><i style="width:{{ max(0, $p) / $max * 100 }}%"></i></span></span>
    @if($b->sanctionLevel)<span class="tag {{ $b->sanctionLevel->refer_hr ? 'hi' : 'md' }}">{{ $b->sanctionLevel->label }}</span>@endif
    <span class="num"><b>{{ $p }}</b><small>{{ t('نقطة', 'pts') }}</small></span>
  </a>
@empty<div class="empty">—</div>@endforelse
</div>{{ $branches->links('partials.pager') }}</div>
<div class="card"><div class="ch"><h3>{{ t('آخر العقوبات', 'Recent sanctions') }}</h3></div>
@forelse($recent as $e)<a href="{{ route('penalties.branch', $e->branch_id) }}" class="qi">@include('partials.bt', ['c' => $e->branch->company])<div style="flex:1"><b>{{ $e->branch->label }}</b><div class="mu" style="font-size:12.5px">{{ $e->level->label }} · {{ $e->points }} {{ t('نقطة', 'pts') }} · {{ $e->triggered_at->format('Y-m-d') }}</div>@if($e->refer_hr)<span class="tag hi" style="margin-top:4px">{{ t('إحالة للموارد البشرية', 'Refer to HR') }}</span>@endif</div></a>
@empty<div class="empty">—</div>@endforelse</div>
</div>
@endsection
