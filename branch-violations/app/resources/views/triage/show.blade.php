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
    $cams = $items->pluck('cam')->unique()->values();
  @endphp
  @if($items->isEmpty())<div class="mu">{{ t('لا توجد مرفقات', 'No attachments') }}</div>
  @else
  <div id="stage"></div>
  <div class="row mu" style="margin-top:8px;justify-content:space-between"><span id="cap"></span><span>{{ t('← → للتنقل بين الرصدات', '← → switch detection') }}</span></div>
  @if($cams->count() > 1)<div class="row" id="angles" style="margin-top:10px;flex-wrap:wrap">@foreach($cams as $c)<button type="button" class="btn s" data-cam="{{ $c }}">{{ $c }}</button>@endforeach</div>@endif
  <div class="mg" id="thumbs">@foreach($items as $i => $m)<button type="button" class="th" data-i="{{ $i }}" data-cam="{{ $m['cam'] }}" title="{{ $m['cam'] }} · {{ $m['name'] }}">@if($m['video'])<span class="vp">{{ icon('play', 22) }}</span>@else<img src="{{ $m['url'] }}" alt="" loading="lazy">@endif<small>{{ $m['cam'] }}</small></button>@endforeach</div>
  <script>
  (()=>{const it=@json($items),st=document.getElementById('stage'),cap=document.getElementById('cap'),th=[...document.querySelectorAll('#thumbs .th')];
  function show(i){const m=it[i];st.innerHTML='';const e=document.createElement(m.video?'video':'img');e.className='mv';e.src=m.url;if(m.video){e.controls=true;e.preload='metadata'}st.appendChild(e);cap.textContent=m.cam+' · '+m.name;th.forEach((b,j)=>b.classList.toggle('on',j===i))}
  th.forEach(b=>b.onclick=()=>show(+b.dataset.i));
  document.querySelectorAll('#angles [data-cam]').forEach(b=>b.onclick=()=>show(it.findIndex(m=>m.cam===b.dataset.cam)));
  show(Math.max(0,it.findIndex(m=>m.video)));
  @if($prev || $next)document.addEventListener('keydown',e=>{if(/INPUT|TEXTAREA|SELECT/.test(e.target.tagName)||e.altKey||e.ctrlKey||e.metaKey)return;const rtl=document.dir==='rtl'||document.documentElement.dir==='rtl';const back=e.key===(rtl?'ArrowRight':'ArrowLeft'),fwd=e.key===(rtl?'ArrowLeft':'ArrowRight');
    @if($prev)if(back)location.href=@json(route('triage.show', ['detection' => $prev] + $keep));@endif
    @if($next)if(fwd)location.href=@json(route('triage.show', ['detection' => $next] + $keep));@endif
  })@endif;})();
  </script>
  @endif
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
