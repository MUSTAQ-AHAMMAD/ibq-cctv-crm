@extends('layouts.app')
@section('crumb', $v->ref)
@section('content')
@php
  use App\Support\Workflow;
  $tz = $v->branch->timezone;
  $local = fn ($d) => $d ? $d->copy()->setTimezone($tz)->format('Y-m-d H:i') : '—';
  $track = Workflow::statuses()->where('track', true)->values();
  $steps = $track->map->label->all();
  $idx = $track->search(fn ($s) => $s->key === $v->status);
  $cur = $idx === false ? -1 : ($track[$idx]->kind === 'final' ? count($steps) : $idx);
  $verb = ['observe' => t('رُفع الرصد', 'Observation submitted')] + Workflow::transitions()->map->verb->all();
  $tr = Workflow::transitions();
  $ico = ['issue' => 'check', 'close' => 'ok'];
@endphp
<div class="row mu" style="margin-bottom:12px"><a href="{{ route('violations.index') }}">{{ t('المخالفات', 'Violations') }}</a><span class="flip">{{ icon('chev', 14) }}</span><b style="color:var(--ink)" class="mono">{{ $v->ref }}</b></div>
<div class="ph"><div><h1>{{ $v->type->name }} · {{ $v->ref }}</h1><p>{{ $v->company->name }} — {{ $v->branch->label }}</p></div>@include('partials.pill', ['s' => $v->status])</div>

@if($cur >= 0 && $steps)
<div class="card" style="margin-bottom:18px"><div class="stp">@foreach($steps as $i => $s)@if($i)<div class="ln {{ $i < $cur ? 'dn' : '' }}"></div>@endif
<div class="s {{ $i < $cur ? 'dn' : ($i == $cur ? 'cur' : '') }}"><i>@if($i < $cur){{ icon('check', 15) }}@else{{ $i + 1 }}@endif</i>{{ $s }}</div>@endforeach</div></div>
@endif

<div class="grid c32">
<div>
  <div class="card" style="margin-bottom:18px"><div class="ch"><h3>{{ t('التفاصيل', 'Details') }}</h3></div><div class="pad">
    <p style="margin:0 0 6px"><b>{{ t('الوصف', 'Description') }}</b></p><p class="mu" style="margin:0 0 18px;white-space:pre-line">{{ $v->description ?: '—' }}</p>
    <p style="margin:0 0 10px"><b>{{ t('الأدلة', 'Evidence') }}</b> <span class="mu">({{ $v->evidence->count() }})</span></p>
    @if($v->evidence->isEmpty())<div class="mu">—</div>@endif
    <div class="evg">@foreach($v->evidence as $e)
      @if($e->isImage())<a href="{{ route('evidence.show', $e) }}" target="_blank"><img class="ev-img" src="{{ route('evidence.show', $e) }}" alt="{{ $e->original_name }}" loading="lazy"><small class="mu">{{ $e->kind === 'proof' ? t('إثبات الفرع', 'Branch proof') : '' }} {{ $e->original_name }}</small></a>
      @elseif(str_starts_with($e->mime, 'video/'))<div><video class="ev-img" controls preload="metadata" src="{{ route('evidence.show', $e) }}"></video><small class="mu">{{ $e->original_name }}</small></div>
      @else<a class="f" href="{{ route('evidence.show', $e) }}" target="_blank">{{ icon('file', 22) }}<span>{{ $e->original_name }}<br><small class="mu">{{ number_format($e->size / 1024) }} KB</small></span></a>@endif
    @endforeach</div>
  </div></div>

  @foreach($v->responses as $r)
  <div class="card" style="margin-bottom:18px"><div class="ch"><h3>{{ t('إفادة الفرع', 'Branch response') }}</h3><small>{{ $local($r->created_at) }}</small></div><div class="pad"><div class="cell" style="margin-bottom:8px"><span class="av">{{ $r->user->initials() }}</span><b>{{ $r->user->name }}</b></div><p style="margin:0;white-space:pre-line">{{ $r->action_taken }}</p></div></div>
  @endforeach

  <div class="card"><div class="ch"><h3>{{ t('سجل النشاط', 'Activity') }}</h3><small>{{ t('غير قابل للتعديل', 'Append-only') }}</small></div><div class="tl">
    @foreach($v->logs as $l)<div class="e"><i>{{ icon(\App\Support\Workflow::statuses()[$l->to_status]->kind === 'final' ? ($l->to_status === \App\Support\Workflow::closedKey() ? 'check' : 'x') : 'send', 15) }}</i><div><b>{{ $verb[$l->action] ?? $l->action }}</b><small>{{ $l->user->name }} · {{ $local($l->created_at) }}</small>@if($l->note)<div class="mu" style="margin-top:2px">{{ $l->note }}</div>@endif</div></div>@endforeach
  </div></div>
</div>

<div>
  @if($actions)
  <div class="card pad" style="margin-bottom:18px"><h3 style="margin:0 0 14px">{{ t('الإجراء', 'Action') }}</h3>
    @foreach($actions as $a)
    <form method="post" action="{{ route('violations.transition', [$v, $a]) }}" enctype="multipart/form-data" style="margin-bottom:{{ $loop->last ? 0 : 16 }}px">@csrf
      @if(Workflow::requiresNote($a))<div style="margin-bottom:10px"><label>{{ $a === 'respond' ? t('الإجراء المتخذ', 'Action taken') : t('السبب', 'Reason') }} *</label><textarea name="note" required maxlength="4000">{{ old('note') }}</textarea>@error('note')<div class="err">{{ $message }}</div>@enderror</div>@endif
      @if($a === 'respond')<div style="margin-bottom:10px"><label>{{ t('إثبات (اختياري)', 'Proof (optional)') }}</label><input type="file" name="files[]" multiple accept=".jpg,.jpeg,.png,.webp,.mp4,.pdf">@error('files.*')<div class="err">{{ $message }}</div>@enderror</div>@endif
      <button class="btn {{ $tr[$a]->style }} blk">{{ ($i = $ico[$tr[$a]->effect] ?? ($tr[$a]->style === 'd' ? 'x' : '')) ? icon($i, 16) : '' }} {{ $tr[$a]->label }}</button>
    </form>
    @endforeach
  </div>
  @endif
  @if($v->sla_due_at)
  @php($pct = \App\Support\Sla\SlaService::percent($v))
  @php($stageName = ['review' => t('المراجعة', 'Review'), 'response' => t('إفادة الفرع', 'Branch response'), 'approval' => t('الاعتماد', 'Approval')][$v->sla_stage])
  <div class="card pad" style="margin-bottom:18px"><div class="row" style="justify-content:space-between"><div><small class="mu">{{ t('الموعد النهائي', 'Deadline') }} · {{ $stageName }}</small><b style="font-size:22px;display:block;{{ $v->isOverdue() ? 'color:#b91c1c' : '' }}">{{ $local($v->sla_due_at) }}</b></div>
    @if($v->isOverdue())<span class="tag hi">{{ t('متأخرة', 'Overdue') }}</span>@else<span class="tag md">{{ t('متبقي', 'In') }} {{ now()->diffInDays($v->sla_due_at) }} {{ t('أيام', 'days') }}</span>@endif</div>
    <div class="bar {{ $pct >= 100 ? 'r' : ($pct >= 50 ? 'w' : '') }}" style="margin:12px 0 6px"><i style="width:{{ min(100, $pct) }}%"></i></div>
    <small class="mu">{{ t('انقضى', 'Elapsed') }} {{ round($pct) }}%@if($v->escalation_level) · {{ t('مستوى التصعيد', 'Escalation level') }} {{ $v->escalation_level }}@endif</small>
    @foreach($v->escalations->where('sla_started_at', $v->sla_started_at) as $e)<div class="note" style="margin-top:10px;font-size:12.5px">{{ icon('warn', 14) }}<span>{{ $e->step->label }} · {{ $e->percent }}% · {{ $local($e->fired_at) }}</span></div>@endforeach
  </div>
  @endif
  @if($v->pointEntries->isNotEmpty())
  <div class="card" style="margin-bottom:18px"><div class="ch"><h3>{{ t('النقاط على الفرع', 'Branch points') }}</h3><a style="color:var(--g);font-weight:600" href="{{ route('penalties.branch', $v->branch_id) }}">{{ t('السجل', 'Ledger') }}</a></div><div class="pad">
    @foreach($v->pointEntries as $p)<div class="row" style="justify-content:space-between;padding:4px 0"><span>{{ $p->reason }}</span><b style="color:#b91c1c">{{ $p->points > 0 ? '+' : '' }}{{ $p->points }}</b></div>@endforeach</div></div>
  @endif
  <div class="card"><div class="ch"><h3>{{ t('البيانات', 'Info') }}</h3></div><dl class="dd">
    <dt>{{ t('الخطورة', 'Severity') }}</dt><dd><span class="tag {{ ['high' => 'hi', 'medium' => 'md', 'low' => 'lo'][$v->type->severity] }}">{{ ['high' => t('عالية', 'High'), 'medium' => t('متوسطة', 'Medium'), 'low' => t('منخفضة', 'Low')][$v->type->severity] }}</span></dd>
    <dt>{{ t('تاريخ الرصد', 'Observed') }}</dt><dd>{{ $local($v->observed_at) }}</dd>
    <dt>{{ t('المراقب', 'Monitor') }}</dt><dd>{{ $v->creator->name }}</dd>
    <dt>{{ t('المراجع', 'Reviewer') }}</dt><dd>{{ $v->reviewer?->name ?? '—' }}</dd>
    <dt>{{ t('المنطقة', 'Region') }}</dt><dd>{{ $v->branch->region->name }}</dd>
  </dl></div>
</div>
</div>
@endsection
