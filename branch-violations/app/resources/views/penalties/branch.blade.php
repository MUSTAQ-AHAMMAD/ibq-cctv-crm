@extends('layouts.app')
@section('crumb', $branch->label)
@section('content')
@php $srcLabel = ['type' => t('نوع المخالفة', 'Violation type'), 'rule' => t('قاعدة', 'Rule'), 'sla' => t('تأخر SLA', 'SLA breach'), 'manual' => t('تعديل يدوي', 'Manual')]; @endphp
<div class="row mu" style="margin-bottom:12px"><a href="{{ route('penalties.index') }}">{{ icon('chev', 14) }}</a><a href="{{ route('penalties.index') }}">{{ t('النقاط والعقوبات', 'Points & sanctions') }}</a></div>
<div class="ph"><div class="cell">@include('partials.bt', ['c' => $branch->company])<div><h1>{{ $branch->label }}</h1><p>{{ $branch->company->name }} · {{ $branch->region->name }}</p></div></div>
  @if($branch->sanctionLevel)<span class="tag {{ $branch->sanctionLevel->refer_hr ? 'hi' : 'md' }}" style="font-size:14px;padding:6px 14px">{{ $branch->sanctionLevel->label }}</span>@endif</div>
<div class="grid c32">
<div><p class="hint">{{ t('سجل النقاط — لا يُعدَّل، التصحيح بإدخال جديد', 'Points ledger — append-only, corrections are new entries') }}</p>
<div class="vl">
@forelse($entries as $e)
  <div class="vr" style="{{ $e->expires_at && $e->expires_at->isPast() ? 'opacity:.5' : '' }}">
    <span class="vb"><b>{{ $e->reason }}</b><small>{{ $e->awarded_at->format('Y-m-d') }} · {{ $srcLabel[$e->source] }}@if($e->expires_at) · {{ t('تنتهي', 'expires') }} {{ $e->expires_at->format('Y-m-d') }}@endif</small>
      @if($e->violation)<a class="mono" style="color:var(--g)" href="{{ route('violations.show', $e->violation_id) }}">{{ $e->violation->ref }}</a>@endif</span>
    <span class="num"><b dir="ltr" style="color:{{ $e->points < 0 ? '#15803d' : '#b91c1c' }}">{{ $e->points > 0 ? '+' : '' }}{{ $e->points }}</b></span>
  </div>
@empty<div class="empty">{{ t('لا توجد نقاط', 'No points yet') }}</div>@endforelse
</div>{{ $entries->links('partials.pager') }}</div>
<div>
  <div class="card pad" style="margin-bottom:18px"><small class="mu">{{ t('النقاط النشطة', 'Active points') }}</small><b style="font-size:34px;display:block;letter-spacing:-1px">{{ $active }}</b></div>
  <div class="card"><div class="ch"><h3>{{ t('سجل العقوبات', 'Sanction history') }}</h3></div>
  @forelse($events as $e)<div class="qi" style="cursor:default"><div style="flex:1"><b>{{ $e->level->label }}</b><div class="mu" style="font-size:12.5px">{{ $e->points }} {{ t('نقطة', 'pts') }} · {{ $e->triggered_at->format('Y-m-d') }}</div>@if($e->refer_hr)<span class="tag hi" style="margin-top:4px">{{ t('إحالة للموارد البشرية', 'Refer to HR') }}</span>@endif</div></div>
  @empty<div class="empty">—</div>@endforelse</div>
</div></div>
@endsection
