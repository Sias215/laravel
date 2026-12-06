@extends('admin.app')

@section('title', '车辆列表')
@section('page', 'vehicles')

@section('content')
    <header class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-bold tracking-tight text-gray-950">车辆列表</h1>
        <div class="flex flex-wrap items-center gap-3">
            <button class="fi-btn fi-btn-gray" type="button" id="vehicle-template">下载模板</button>
            <label class="fi-btn fi-btn-gray hidden" data-perm="vehicles.create">
                导入 Excel
                <input class="sr-only" id="vehicle-import" type="file" accept=".xls,.xlsx">
            </label>
            <a class="fi-btn fi-btn-primary hidden" data-perm="vehicles.create" href="/admin/vehicles/create">新增车辆</a>
        </div>
    </header>
    <div class="fi-notice-ok" id="notice" style="display:none"></div>
    <section class="fi-section">
        <div class="fi-section-header">
            <h2>车辆</h2>
            <div class="flex flex-wrap gap-3">
                <input class="fi-input w-full sm:w-28" id="vehicle-code-filter" placeholder="编号">
                <input class="fi-input w-full sm:w-40" id="vehicle-owner-filter" placeholder="姓名">
                <input class="fi-input w-full sm:w-36" id="vehicle-phone-filter" placeholder="联系方式">
                <button class="fi-btn fi-btn-gray" type="button" id="vehicle-search">查询</button>
            </div>
        </div>
        <div class="fi-ta overflow-x-auto">
            <table class="w-full divide-y divide-gray-200 text-start" id="vehicle-table">
                <thead class="bg-gray-50">
                    <tr>
                        <th>编号</th>
                        <th>姓名</th>
                        <th>有效期</th>
                        <th>联系方式</th>
                        <th>备注</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200"></tbody>
            </table>
        </div>
        <div id="vehicle-pager"></div>
    </section>
    <dialog class="fi-modal" id="vehicle-modal" style="max-height: calc(100vh - 2rem); overflow: auto;">
        <div class="fi-section-header">
            <h2>编辑车辆</h2>
            <button class="fi-btn fi-btn-gray" type="button" data-close-modal>关闭</button>
        </div>
        @include('admin.partials.vehicle-form', [
            'formId' => 'vehicle-form',
            'mode' => 'edit',
            'submitId' => 'vehicle-submit',
            'submitLabel' => '保存车辆',
        ])
    </dialog>
@endsection
