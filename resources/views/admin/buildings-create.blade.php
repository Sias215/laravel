@extends('admin.app')

@section('title', '新增楼栋')
@section('page', 'buildingCreate')

@section('content')
    <header class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-bold tracking-tight text-gray-950">新增楼栋</h1>
        <a class="fi-btn fi-btn-gray" href="/admin/buildings">返回列表</a>
    </header>
    <div class="fi-notice-ok" id="notice" style="display:none"></div>
    <section class="fi-section max-w-3xl">
        <div class="fi-section-header"><h2>楼栋信息</h2></div>
        @include('admin.partials.building-form', [
            'formId' => 'building-form',
            'mode' => 'create',
            'submitId' => 'building-submit',
            'submitLabel' => '保存',
        ])
    </section>
@endsection
