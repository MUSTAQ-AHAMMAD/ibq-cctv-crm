<div class="vl">
@forelse ($violations as $v)
@php $img = $v->evidence->first(fn ($e) => $e->isImage()); @endphp
<a class="vr" href="{{ route('violations.show', $v) }}">
  <div class="vi" @if($img)style="background-image:url('{{ route('evidence.show', $img) }}')"@endif>@unless($img){{ icon('cam', 22) }}@endunless</div>
  <div class="vb"><b>{{ $v->type->name }}</b><small>{{ $v->branch->label }} · {{ $v->company->name }}</small><small class="mono">{{ $v->ref }} · {{ $v->observed_at->setTimezone($v->branch->timezone)->format('Y-m-d H:i') }}</small></div>
  <div class="vs">@include('partials.pill', ['s' => $v->status])
    @if($v->sla_due_at)<span class="{{ $v->isOverdue() ? 'od' : 'mu' }}">{{ $v->isOverdue() ? t('متأخرة', 'Overdue') : t('الاستحقاق', 'Due') }} {{ $v->sla_due_at->setTimezone($v->branch->timezone)->format('m-d H:i') }}</span>@endif</div>
</a>
@empty
<div class="empty">{{ t('لا توجد مخالفات', 'No violations found') }}</div>
@endforelse
</div>
