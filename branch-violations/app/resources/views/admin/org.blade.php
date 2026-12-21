@extends('layouts.app')
@section('crumb', t('الهيكل التنظيمي', 'Organisation'))
@section('content')
@php $cn = ['SA' => t('السعودية', 'KSA'), 'AE' => t('الإمارات', 'UAE'), 'OM' => t('عُمان', 'Oman'), 'KW' => t('الكويت', 'Kuwait'), 'BH' => t('البحرين', 'Bahrain')]; @endphp
<div class="ph"><div><h1>{{ t('الهيكل التنظيمي', 'Organisation structure') }}</h1><p>{{ t('الشركات والمناطق والفروع. تُستخدم لتحديد نطاق كل مستخدم.', 'Companies, regions and branches. Used to scope every user.') }}</p></div><a class="btn s" href="{{ route('admin.users.index') }}">{{ icon('users', 16) }} {{ t('المستخدمون', 'Users') }}</a></div>
@if($errors->any())<div class="note" style="margin-bottom:18px">{{ icon('warn', 16) }}<span>{{ $errors->first() }}</span></div>@endif

@php
  $opt = fn ($list, $sel) => $list->map(fn ($x) => '<option value="'.$x->id.'"'.($x->id == $sel ? ' selected' : '').'>'.e($x->name).'</option>')->implode('');
@endphp
<p class="hint">{{ t('الفروع — اضغط على فرع لتعديله.', 'Branches — click a branch to edit it.') }}</p>
@foreach($branches->getCollection()->prepend(null) as $b)
<details class="card fold">
  <summary><span class="ei">{{ icon($b ? 'pin' : 'plus', 20) }}</span>@if($b)<span class="vb"><b>{{ $b->label }}</b><small>{{ $allCompanies->firstWhere('id', $b->company_id)?->name }} · {{ $allRegions->firstWhere('id', $b->region_id)?->name }}</small></span><span class="chp gy mono">{{ $b->code }}</span>@else<span class="vb"><b>{{ t('فرع جديد', 'New branch') }}</b></span>@endif</summary>
  <form method="post" action="{{ $b ? route('admin.org.branches.update', $b) : route('admin.org.branches.store') }}" class="fb">@csrf @if($b) @method('PUT') @endif
    <div class="fg">
      <div><label>{{ t('الرمز', 'Code') }}</label><input name="code" value="{{ $b?->code }}" required style="direction:ltr"></div>
      <div><label>{{ t('الشركة', 'Company') }}</label><select name="company_id">{!! $opt($allCompanies, $b?->company_id) !!}</select></div>
      <div><label>{{ t('المنطقة', 'Region') }}</label><select name="region_id">{!! $opt($allRegions, $b?->region_id) !!}</select></div>
      <div><label>{{ t('المنطقة الزمنية', 'Time zone') }}</label><input name="timezone" value="{{ $b?->timezone ?? 'Asia/Riyadh' }}" required style="direction:ltr"></div>
      <div><label>{{ t('المدينة (عربي)', 'City (AR)') }}</label><input name="city_ar" value="{{ $b?->city_ar }}" required></div>
      <div><label>{{ t('المدينة (EN)', 'City (EN)') }}</label><input name="city_en" value="{{ $b?->city_en }}" required style="direction:ltr"></div>
      <div><label>{{ t('الاسم (عربي)', 'Name (AR)') }}</label><input name="name_ar" value="{{ $b?->name_ar }}" required></div>
      <div><label>{{ t('الاسم (EN)', 'Name (EN)') }}</label><input name="name_en" value="{{ $b?->name_en }}" required style="direction:ltr"></div>
      @if($b)<div><label>{{ t('العطلة (1=الإثنين … 7=الأحد)', 'Weekend (1=Mon … 7=Sun)') }}</label><input name="weekend" value="{{ $b->weekend }}" style="direction:ltr"></div>@endif
      <div><label>{{ t('خط العرض', 'Latitude') }}</label><input name="lat" value="{{ $b?->lat }}" style="direction:ltr"></div>
      <div><label>{{ t('خط الطول', 'Longitude') }}</label><input name="lng" value="{{ $b?->lng }}" style="direction:ltr"></div>
    </div>
    <div class="fa"><span></span><button class="btn">{{ $b ? t('حفظ', 'Save') : t('إضافة', 'Add') }}</button></div>
  </form>
</details>
@endforeach
{{ $branches->links('partials.pager') }}
<div class="sep"></div>
<details class="card fold"><summary><span class="vb"><b>{{ t('الشركات', 'Companies') }}</b></span></summary>
<div class="card">
@foreach($companies as $c)<form method="post" action="{{ route('admin.org.companies.update', $c) }}" class="row" style="padding:10px 20px;border-top:1px solid var(--bd);flex-wrap:nowrap">@csrf @method('PUT')
  <input name="code" value="{{ $c->code }}" style="width:70px;direction:ltr"><input name="name_ar" value="{{ $c->name_ar }}"><input name="name_en" value="{{ $c->name_en }}" style="direction:ltr"><input type="color" name="color" value="{{ $c->color }}" style="width:44px;padding:2px"><small class="mu" title="{{ t('فروع', 'branches') }}">{{ $c->branches_count }}</small><button class="btn s">{{ icon('check', 16) }}</button></form>@endforeach
<form method="post" action="{{ route('admin.org.companies.store') }}" class="row pad" style="border-top:1px solid var(--bd);flex-wrap:nowrap">@csrf<input name="code" placeholder="CODE" required style="width:70px;direction:ltr"><input name="name_ar" placeholder="AR" required><input name="name_en" placeholder="EN" required style="direction:ltr"><input type="color" name="color" value="#1f7a5a" style="width:44px;padding:2px"><button class="btn s">{{ icon('plus', 16) }}</button></form></div>
</details>
<details class="card fold"><summary><span class="vb"><b>{{ t('المناطق', 'Regions') }}</b></span></summary>
<div class="card">
@foreach($regions as $r)<form method="post" action="{{ route('admin.org.regions.update', $r) }}" class="row" style="padding:10px 20px;border-top:1px solid var(--bd);flex-wrap:nowrap">@csrf @method('PUT')
  <select name="country" style="width:110px">@foreach($countries as $k)<option value="{{ $k }}" @selected($r->country === $k)>{{ $cn[$k] }}</option>@endforeach</select><input name="name_ar" value="{{ $r->name_ar }}"><input name="name_en" value="{{ $r->name_en }}" style="direction:ltr"><small class="mu">{{ $r->branches_count }}</small><button class="btn s">{{ icon('check', 16) }}</button></form>@endforeach
<form method="post" action="{{ route('admin.org.regions.store') }}" class="row pad" style="border-top:1px solid var(--bd);flex-wrap:nowrap">@csrf<select name="country" style="width:110px">@foreach($countries as $k)<option value="{{ $k }}">{{ $cn[$k] }}</option>@endforeach</select><input name="name_ar" placeholder="AR" required><input name="name_en" placeholder="EN" required style="direction:ltr"><button class="btn s">{{ icon('plus', 16) }}</button></form></div>
</details>
@endsection
