@extends('layouts.app')
@section('crumb', t('مفاتيح الاستقبال', 'Intake keys'))
@section('content')
<div class="ph"><div><h1>{{ t('مفاتيح استقبال كاميرات المراقبة', 'CCTV intake keys') }}</h1><p>{{ t('تُرسل أنظمة الرصد الآلي إلى', 'Your detection system posts to') }} <span class="mono">{{ url('/api/intake/detections') }}</span></p></div></div>
@if(session('token'))<div class="note" style="margin-bottom:18px">{{ icon('warn', 16) }}<span><b>{{ session('ok') }}</b><br><span class="mono" style="user-select:all;direction:ltr;display:inline-block">{{ session('token') }}</span></span></div>@endif
@if($errors->any())<div class="note" style="margin-bottom:18px">{{ icon('warn', 16) }}<span>{{ $errors->first() }}</span></div>@endif
<div class="card" style="margin-bottom:18px"><table><thead><tr><th>{{ t('الاسم', 'Name') }}</th><th>{{ t('الشركة', 'Company') }}</th><th>{{ t('آخر استخدام', 'Last used') }}</th><th>{{ t('الحالة', 'Status') }}</th><th></th></tr></thead><tbody>
@forelse($keys as $k)<tr><td><b>{{ $k->name }}</b></td><td>{{ $k->company?->name ?? t('الكل', 'Any') }}</td><td class="mu">{{ $k->last_used_at?->diffForHumans() ?? '—' }}</td><td><span class="tag {{ $k->active ? 'lo' : '' }}">{{ $k->active ? t('نشط', 'Active') : t('موقوف', 'Revoked') }}</span></td>
  <td><form method="post" action="{{ route('admin.intake.toggle', $k) }}">@csrf<button class="btn s">{{ $k->active ? t('إيقاف', 'Revoke') : t('تفعيل', 'Re-enable') }}</button></form></td></tr>@empty<tr><td colspan="5"><div class="empty">—</div></td></tr>@endforelse</tbody></table></div>
<form method="post" action="{{ route('admin.intake.store') }}" class="card pad" style="margin-bottom:18px">@csrf<h3 style="margin:0 0 12px">{{ t('مفتاح جديد', 'New key') }}</h3>
  <div class="row"><div style="width:260px"><input name="name" placeholder="{{ t('اسم النظام', 'System name') }}" required></div><div style="width:200px"><select name="company_id"><option value="">{{ t('أي شركة', 'Any company') }}</option>@foreach($companies as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></div><button class="btn s">{{ icon('plus', 16) }} {{ t('إنشاء', 'Create') }}</button></div></form>
<details class="card fold"><summary><span class="vb"><b>{{ t('مثال على الطلب', 'Request example') }}</b></span></summary>
<div class="pad">
<pre class="mono" style="direction:ltr;text-align:left;overflow:auto;margin:0">curl -X POST {{ url('/api/intake/detections') }} \
  -H "Authorization: Bearer &lt;key&gt;" \
  -F external_id=101105139 -F branch_code=&lt;branch code&gt; -F type="&lt;type id or name&gt;" \
  -F title="After-hours intrusion" -F camera="Camera 9" -F detected_at=2026-12-20T00:44:00+03:00 \
  -F "files[]=@frame.jpg" -F "files[]=@clip.mp4" \
  -F "cameras[]=Entrance" -F "cameras[]=Cash desk"</pre>
<p class="mu" style="margin:10px 0 0">{{ t('إعادة الإرسال بنفس external_id آمنة: لا يُنشأ تكرار.', 'Re-sending the same external_id is safe: no duplicate is created.') }}</p></div>
</details>
@endsection
