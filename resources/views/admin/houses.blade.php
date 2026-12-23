@extends('admin.app')

@section('title', '房屋列表')
@section('page', 'houses')

@section('content')
    <header class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-bold tracking-tight text-gray-950">房屋列表</h1>
        <div class="flex flex-wrap items-center gap-3">
            <button class="fi-btn fi-btn-gray" type="button" id="house-template">下载模板</button>
            <label class="fi-btn fi-btn-gray hidden" data-perm="houses.create">
                导入 Excel
                <input class="sr-only" id="house-import" type="file" accept=".xls,.xlsx">
            </label>
            <a class="fi-btn fi-btn-primary hidden" data-perm="houses.create" href="/admin/houses/create">新增房屋</a>
        </div>
    </header>
    <div class="fi-notice-ok" id="notice" style="display:none"></div>
    <section class="fi-section">
        <div class="fi-section-header">
            <h2>房屋</h2>
            <div class="flex flex-wrap gap-3">
                <select class="fi-input" id="house-building-filter" data-building-options data-placeholder="全部楼栋"></select>
                <select class="fi-input" id="house-unit-filter">
                    <option value="">全部单元</option>
                </select>
                <select class="fi-input" id="house-search-field">
                    <option value="owner_name">业主姓名</option>
                    <option value="room_number">房号</option>
                    <option value="parking_space_no">车位号</option>
                    <option value="storage_room_no">储藏室号</option>
                </select>
                <input class="fi-input w-full sm:w-36" id="house-keyword" placeholder="业主姓名">
                <button class="fi-btn fi-btn-gray" type="button" id="house-search">查询</button>
                <button class="fi-btn fi-btn-gray" type="button" id="house-export">导出</button>
            </div>
        </div>
        <div class="fi-ta overflow-x-auto">
            <table class="w-full divide-y divide-gray-200 text-start" id="house-table">
                <thead class="bg-gray-50">
                    <tr>
                        <th>管理区</th>
                        <th>楼栋</th>
                        <th>单元</th>
                        <th>房号</th>
                        <th>房间代码</th>
                        <th>客户</th>
                        <th>电话</th>
                        <th>面积</th>
                        <th>储藏室号</th>
                        <th>车位号</th>
                        <th>入伙日期</th>
                        <th>有效期</th>
                        <th>电表底数</th>
                        <th>水表底数</th>
                        <th>今年最近电表数</th>
                        <th>今年最近水表数</th>
                        <th>状态</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200"></tbody>
            </table>
        </div>
        <div id="house-pager"></div>
    </section>
    <dialog class="fi-modal" id="house-modal" style="width: min(56rem, calc(100vw - 2rem)); max-height: calc(100vh - 2rem); overflow: auto;">
        <div class="fi-section-header">
            <h2>编辑房屋</h2>
            <button class="fi-btn fi-btn-gray" type="button" data-close-modal>关闭</button>
        </div>
        @include('admin.partials.house-form', [
            'formId' => 'house-form',
            'mode' => 'edit',
            'submitId' => 'house-submit',
            'submitLabel' => '保存房屋',
        ])
    </dialog>
@endsection
