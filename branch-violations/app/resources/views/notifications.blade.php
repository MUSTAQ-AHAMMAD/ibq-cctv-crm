@extends('layouts.app')
@section('crumb', t('الإشعارات', 'Notifications'))
@section('content')
<div class="ph"><div><h1>{{ t('الإشعارات', 'Notifications') }}</h1><p>{{ t('تنبيهات المواعيد والتصعيد', 'Deadline and escalation alerts') }}</p></div>
  <form method="post" action="{{ route('notifications.read') }}">@csrf<button class="btn s">{{ icon('check', 16) }} {{ t('تعليم الكل كمقروء', 'Mark all read') }}</button></form></div>
<div class="card">
@forelse($items as $n)
  @php($d = $n->data)
  <a href="{{ $d['violation_id'] ? route('violations.show', $d['violation_id']) : route('penalties.branch', $d['branch_id']) }}" class="qi" style="{{ $n->read_at ? 'opacity:.6' : '' }}">
    <span class="bt" style="--c:{{ ['assigned' => '#2563eb', 'reminder' => '#b45309', 'overdue' => '#ea580c', 'escalated' => '#b91c1c', 'sanction' => '#b91c1c'][$d['kind']] ?? '#66756e' }}">{{ icon(in_array($d['kind'], ['overdue', 'escalated']) ? 'warn' : ($d['kind'] === 'sanction' ? 'scale' : 'bell'), 16) }}</span>
    <div style="flex:1"><b>{{ app()->getLocale() === 'ar' ? $d['message_ar'] : $d['message_en'] }}</b><div class="mu" style="font-size:12.5px">{{ $n->created_at->diffForHumans() }}</div></div>
  </a>
@empty<div class="empty">{{ t('لا توجد إشعارات', 'No notifications') }}</div>@endforelse
{{ $items->links('partials.pager') }}
</div>
@endsection
