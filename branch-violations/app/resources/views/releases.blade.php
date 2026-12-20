@extends('layouts.app')
@section('crumb', t('ما الجديد', 'Release notes'))
@section('content')
@php
  $notes = [
    ['Phase 5 · 4', t('التحليلات والبحث', 'Analytics and search'), [t('مقارنة بالفترة السابقة ونطاق تاريخ وتصدير CSV', 'Compare with the previous period, date range, CSV export'), t('البحث السريع Ctrl+K للصفحات والمخالفات والفروع والرصد الآلي', 'Ctrl+K search across pages, violations, branches and CCTV detections')]],
    ['Phase 5 · 3', t('خريطة الفروع', 'Branch map'), [t('خريطة بحجم ولون حسب المخالفات وسجل زمني لكل فرع', 'Map sized and coloured by violations, and a timeline per branch')]],
    ['Phase 5 · 2', t('عارض الأدلة', 'Evidence viewer'), [t('زوايا الكاميرا والصور المصغرة والتنقل بالأسهم', 'Camera angles, thumbnails and arrow-key navigation')]],
    ['Phase 5 · 1', t('فرز الرصد الآلي', 'CCTV triage'), [t('واجهة استقبال API ولوحة فرز وتصعيد إلى مخالفة', 'Intake API, triage board, escalate to a violation')]],
    ['Phase 4', t('مصمم سير العمل والهيكل', 'Workflow designer and org'), [t('حالات وانتقالات قابلة للتعديل وإدارة الشركات والفروع والمستخدمين', 'Editable statuses and transitions, companies, branches and users')]],
    ['Phase 3', t('النقاط والعقوبات', 'Points and sanctions'), [t('سجل نقاط لا يُعدَّل ومستويات عقوبات', 'Append-only points ledger and sanction levels')]],
    ['Phase 2', t('SLA والتصعيد', 'SLA and escalation'), [t('مهل بأيام العمل وسلم تصعيد', 'Business-day deadlines and an escalation ladder')]],
  ];
@endphp
<div class="ph"><div><h1>{{ t('ما الجديد', 'Release notes') }}</h1></div></div>
@foreach($notes as [$v, $title, $items])<div class="card pad" style="margin-bottom:14px"><span class="tag">{{ $v }}</span><h3 style="margin:8px 0">{{ $title }}</h3><ul style="margin:0;padding-inline-start:20px">@foreach($items as $i)<li>{{ $i }}</li>@endforeach</ul></div>@endforeach
@endsection
