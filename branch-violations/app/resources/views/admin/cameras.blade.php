@extends('layouts.app')
@section('crumb', t('الكاميرات', 'Cameras'))
@section('content')
@php $kinds = ['hls' => 'HLS (.m3u8)', 'video' => 'MP4 / WebM', 'image' => t('صورة / MJPEG', 'Snapshot / MJPEG')]; @endphp
<div class="ph"><div><h1>{{ t('الكاميرات', 'Cameras') }}</h1><p>{{ t('رابط البث الذي يظهر في صفحة البث المباشر. المتصفحات لا تشغّل RTSP — حوّله إلى HLS (مثلاً عبر MediaMTX). الاسم يطابق اسم الكاميرا في الرصد الآلي.', 'The stream shown on the Live feed wall. Browsers cannot play RTSP — convert it to HLS (for example with MediaMTX). The name matches the camera name used by CCTV detections.') }}</p></div></div>
@if($errors->any())<div class="note" style="margin-bottom:18px">{{ icon('warn', 16) }}<span>{{ $errors->first() }}</span></div>@endif
@foreach($cameras->prepend(null) as $c)
<details class="card fold">
  <summary><span class="ei">{{ icon($c ? 'cam' : 'plus', 20) }}</span>@if($c)<span class="vb"><b>{{ $c->name }}</b><small>{{ $c->branch->label }} · {{ $kinds[$c->kind] ?? $c->kind }}</small></span>@if(! $c->stream_url)<span class="chp gy">{{ t('بلا رابط', 'No stream') }}</span>@endif @if(! $c->active)<span class="chp rd">{{ t('موقوف', 'Inactive') }}</span>@endif
    @else<span class="vb"><b>{{ t('كاميرا جديدة', 'New camera') }}</b></span>@endif</summary>
  <form method="post" action="{{ $c ? route('admin.cameras.update', $c) : route('admin.cameras.store') }}" class="fb">@csrf @if($c) @method('PUT') @endif
    <div class="fg">
      @if(! $c)<div><label>{{ t('الفرع', 'Branch') }}</label><select name="branch_id">@foreach($branches as $b)<option value="{{ $b->id }}">{{ $b->label }}</option>@endforeach</select></div>@endif
      <div><label>{{ t('الاسم', 'Name') }}</label><input name="name" value="{{ $c?->name }}" required></div>
      <div><label>{{ t('النوع', 'Type') }}</label><select name="kind">@foreach($kinds as $k => $l)<option value="{{ $k }}" @selected($c?->kind === $k)>{{ $l }}</option>@endforeach</select></div>
      <div><label>{{ t('رابط البث', 'Stream URL') }}</label><input name="stream_url" value="{{ $c?->stream_url }}" placeholder="https://…" style="direction:ltr"></div>
    </div>
    <div class="fa"><label class="ck"><input type="checkbox" name="active" value="1" @checked($c ? $c->active : true)> {{ t('نشط', 'Active') }}</label><button class="btn">{{ $c ? t('حفظ', 'Save') : t('إضافة', 'Add') }}</button></div>
  </form>
</details>
@endforeach
@endsection
