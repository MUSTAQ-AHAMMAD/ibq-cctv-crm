@extends('layouts.app')
@section('crumb', $branch->label)
@section('content')
@php $srcLabel = ['type' => t('نوع المخالفة', 'Violation type'), 'rule' => t('قاعدة', 'Rule'), 'sla' => t('تأخر SLA', 'SLA breach'), 'manual' => t('تعديل يدوي', 'Manual')]; @endphp
<div class="row mu" style="margin-bottom:12px"><a href="{{ route('penalties.index') }}">{{ t('النقاط والعقوبات', 'Points & sanctions') }}</a><span class="flip">{{ icon('chev', 14) }}</span><b style="color:var(--ink)">{{ $branch->label }}</b></div>
<div class="ph"><div class="cell">@include('partials.bt', ['c' => $branch->company])<div><h1>{{ $branch->label }}</h1><p>{{ $branch->company->name }} · {{ $branch->region->name }}</p></div></div>
  @if($branch->sanctionLevel)<span class="tag {{ $branch->sanctionLevel->refer_hr ? 'hi' : 'md' }}" style="font-size:14px;padding:6px 14px">{{ $branch->sanctionLevel->label }}</span>@endif</div>
<div class="grid c32">
<div class="card"><div class="ch"><h3>{{ t('سجل النقاط', 'Points ledger') }}</h3><small>{{ t('لا يُعدَّل — التصحيح بإدخال جديد', 'Append-only — corrections are new entries') }}</small></div>
<table><thead><tr><th>{{ t('التاريخ', 'Date') }}</th><th>{{ t('السبب', 'Reason') }}</th><th>{{ t('المصدر', 'Source') }}</th><th>{{ t('النقاط', 'Points') }}</th><th>{{ t('تنتهي', 'Expires') }}</th></tr></thead><tbody>
@forelse($entries as $e)<tr style="{{ $e->expires_at && $e->expires_at->isPast() ? 'opacity:.5' : '' }}">
  <td class="mu">{{ $e->awarded_at->format('Y-m-d') }}</td>
  <td><b>{{ $e->reason }}</b>@if($e->violation)<div><a class="mono" style="color:var(--g)" href="{{ route('violations.show', $e->violation_id) }}">{{ $e->violation->ref }}</a></div>@endif</td>
  <td><span class="tag">{{ $srcLabel[$e->source] }}</span></td>
  <td><b style="color:{{ $e->points < 0 ? '#15803d' : '#b91c1c' }}">{{ $e->points > 0 ? '+' : '' }}{{ $e->points }}</b></td>
  <td class="mu">{{ $e->expires_at?->format('Y-m-d') ?? '—' }}</td></tr>
@empty<tr><td colspan="5"><div class="empty">{{ t('لا توجد نقاط', 'No points yet') }}</div></td></tr>@endforelse
</tbody></table>{{ $entries->links('partials.pager') }}</div>
<div>
  <div class="card pad" style="margin-bottom:18px"><small class="mu">{{ t('النقاط النشطة', 'Active points') }}</small><b style="font-size:34px;display:block;letter-spacing:-1px">{{ $active }}</b></div>
  <div class="card"><div class="ch"><h3>{{ t('سجل العقوبات', 'Sanction history') }}</h3></div>
  @forelse($events as $e)<div class="qi" style="cursor:default"><div style="flex:1"><b>{{ $e->level->label }}</b><div class="mu" style="font-size:12.5px">{{ $e->points }} {{ t('نقطة', 'pts') }} · {{ $e->triggered_at->format('Y-m-d') }}</div>@if($e->refer_hr)<span class="tag hi" style="margin-top:4px">{{ t('إحالة للموارد البشرية', 'Refer to HR') }}</span>@endif</div></div>
  @empty<div class="empty">—</div>@endforelse</div>
</div></div>
@endsection
