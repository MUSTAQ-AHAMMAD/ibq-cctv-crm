<table><thead><tr><th>#</th><th>{{ t('الفرع', 'Branch') }}</th><th>{{ t('نوع المخالفة', 'Type') }}</th><th>{{ t('الرصد', 'Observed') }}</th><th>{{ t('الاستحقاق', 'Due') }}</th><th>{{ t('الحالة', 'Status') }}</th></tr></thead><tbody>
@forelse ($violations as $v)
<tr class="k" onclick="location='{{ route('violations.show', $v) }}'">
  <td><a class="mono" href="{{ route('violations.show', $v) }}">{{ $v->ref }}</a></td>
  <td><div class="cell">@include('partials.bt', ['c' => $v->company])<div><b>{{ $v->branch->label }}</b><small>{{ $v->company->name }}</small></div></div></td>
  <td>{{ $v->type->name }}</td>
  <td class="mu">{{ $v->observed_at->setTimezone($v->branch->timezone)->format('Y-m-d H:i') }}</td>
  <td>@if($v->sla_due_at)@php($pct = \App\Support\Sla\SlaService::percent($v))<span style="{{ $v->isOverdue() ? 'color:#b91c1c;font-weight:600' : 'color:var(--mu)' }}">{{ $v->sla_due_at->setTimezone($v->branch->timezone)->format('m-d H:i') }}@if($v->isOverdue()) · {{ t('متأخرة', 'overdue') }}@endif</span><div class="bar {{ $pct >= 100 ? 'r' : ($pct >= 50 ? 'w' : '') }}" style="margin-top:5px;width:110px"><i style="width:{{ min(100, $pct) }}%"></i></div>@else<span class="mu">—</span>@endif</td>
  <td>@include('partials.pill', ['s' => $v->status])</td>
</tr>
@empty
<tr><td colspan="6"><div class="empty">{{ t('لا توجد مخالفات', 'No violations found') }}</div></td></tr>
@endforelse
</tbody></table>
