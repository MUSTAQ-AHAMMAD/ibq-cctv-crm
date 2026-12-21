@extends('layouts.app')
@section('crumb', '#'.$d->external_id)
@section('content')
@php $keep = ['by' => $by]; $handle = $d->status === 'triage'; @endphp
<div class="row mu" style="margin-bottom:12px"><a href="{{ route('triage.index') }}">{{ t('فرز الرصد الآلي', 'CCTV triage') }}</a><span class="flip">{{ icon('chev', 14) }}</span><a href="{{ route('triage.board', ['by' => $by, 'id' => $by === 'branch' ? $d->branch_id : $d->violation_type_id]) }}">{{ $by === 'branch' ? $d->branch->label : $d->type->name }}</a></div>
<div class="ph"><div><h1>{{ $d->title }}</h1><p>{{ $d->branch->label }} · {{ $d->company->name }} · {{ $d->detected_at->setTimezone($d->branch->timezone)->format('Y-m-d H:i') }}@if($d->camera) · {{ $d->camera }}@endif · <span class="mono">#{{ $d->external_id }}</span></p></div>
  <div class="row">@if($pos)<span class="mu">{{ $pos }}/{{ $total }}</span>@endif
    @if($prev)<a class="btn s" href="{{ route('triage.show', ['detection' => $prev] + $keep) }}">{{ t('السابق', 'Previous') }}</a>@endif @if($next)<a class="btn s" href="{{ route('triage.show', ['detection' => $next] + $keep) }}">{{ t('التالي', 'Next') }}</a>@endif</div></div>
<div class="grid c32">
<div class="card pad">
  @php
    $items = $d->media->values()->map(fn ($m, $i) => ['url' => route('triage.media', $m), 'video' => $m->isVideo(), 'cam' => $m->camera ?: ($d->camera ?: t('كاميرا', 'Camera').' '.($i + 1)), 'name' => $m->original_name]);
  @endphp
  @include('partials.viewer', ['items' => $items])
  <div class="mu" style="margin-top:6px">{{ t('← → للتنقل بين الرصدات', '← → switch detection') }}</div>
  @if($prev || $next)<script>
  document.addEventListener('keydown',e=>{if(/INPUT|TEXTAREA|SELECT/.test(e.target.tagName)||e.altKey||e.ctrlKey||e.metaKey)return;
    const rtl=document.documentElement.dir==='rtl',back=e.key===(rtl?'ArrowRight':'ArrowLeft'),fwd=e.key===(rtl?'ArrowLeft':'ArrowRight');
    @if($prev)if(back)location.href=@json(route('triage.show', ['detection' => $prev] + $keep));@endif
    @if($next)if(fwd)location.href=@json(route('triage.show', ['detection' => $next] + $keep));@endif
  });
  </script>@endif

</div>
<div>
  <div class="card pad" style="margin-bottom:18px"><div class="row" style="justify-content:space-between"><h3 style="margin:0">{{ t('الحالة', 'Status') }}</h3>
    <span class="tag {{ ['triage' => 'md', 'dismissed' => '', 'escalated' => 'lo'][$d->status] }}">{{ ['triage' => t('بانتظار الفرز', 'Awaiting triage'), 'dismissed' => t('مستبعد', 'Dismissed'), 'escalated' => t('مصعّد', 'Escalated')][$d->status] }}</span></div>
    @if($d->status === 'escalated' && $d->violation)<p class="mu" style="margin:12px 0 0">{{ t('تحوّل إلى المخالفة', 'Became violation') }} <a style="color:var(--g);font-weight:600" href="{{ route('violations.show', $d->violation_id) }}">{{ $d->violation->ref }}</a> · {{ $d->handler?->name }}</p>@endif
    @if($d->status === 'dismissed')<p class="mu" style="margin:12px 0 0">{{ $d->dismiss_reason }} · {{ $d->handler?->name }}</p>@endif</div>
  @if($handle)
  <form method="post" action="{{ route('triage.escalate', $d->id) }}" class="card pad" style="margin-bottom:18px">@csrf
    <h3 style="margin:0 0 6px">{{ t('تصعيد إلى مخالفة', 'Escalate to a violation') }}</h3><p class="mu" style="margin:0 0 12px">{{ t('تُنشأ مخالفة بانتظار المراجعة وتبدأ مهلة SLA.', 'Creates a violation awaiting review and starts its SLA clock.') }}</p>
    <label>{{ t('ملاحظة (اختياري)', 'Note (optional)') }}</label><textarea name="note" maxlength="2000"></textarea>
    <button class="btn blk" style="margin-top:12px">{{ icon('send', 16) }} {{ t('تصعيد', 'Escalate') }}</button></form>
  <form method="post" action="{{ route('triage.dismiss', $d->id) }}" class="card pad">@csrf
    <h3 style="margin:0 0 6px">{{ t('استبعاد', 'Dismiss') }}</h3>
    <label>{{ t('السبب', 'Reason') }} *</label><input name="reason" required maxlength="300">@error('reason')<div class="err">{{ $message }}</div>@enderror
    <button class="btn d blk" style="margin-top:12px">{{ icon('x', 16) }} {{ t('استبعاد', 'Dismiss') }}</button></form>
  @endif
</div></div>
@endsection
