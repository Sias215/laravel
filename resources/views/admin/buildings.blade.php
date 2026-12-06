@extends('admin.app')

@section('title', '楼栋列表')
@section('page', 'buildings')

@section('content')
    <header class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-bold tracking-tight text-gray-950">楼栋列表</h1>
        <a class="fi-btn fi-btn-primary hidden" data-perm="buildings.create" href="/admin/buildings/create">新增楼栋</a>
    </header>
    <div class="fi-notice-ok" id="notice" style="display:none"></div>
    <section class="fi-section">
        <div class="fi-section-header">
            <h2>楼栋</h2>
            <div class="flex flex-wrap gap-3">
                <input class="fi-input w-full sm:w-56" id="building-keyword" placeholder="搜索楼栋名称">
                <button class="fi-btn fi-btn-gray" type="button" id="building-search">查询</button>
            </div>
        </div>
        <div class="fi-ta overflow-x-auto">
            <table class="w-full divide-y divide-gray-200 text-start" id="building-table">
                <thead class="bg-gray-50"><tr><th>名称</th><th>楼宇代码</th><th>层数</th><th>状态</th><th></th></tr></thead>
                <tbody class="divide-y divide-gray-200"></tbody>
            </table>
        </div>
        <div id="building-pager"></div>
    </section>
    <dialog class="fi-modal" id="building-modal">
        <div class="fi-section-header">
            <h2>编辑楼栋</h2>
            <button class="fi-btn fi-btn-gray" type="button" data-close-modal>关闭</button>
        </div>
        @include('admin.partials.building-form', [
            'formId' => 'building-form',
            'mode' => 'edit',
            'submitId' => 'building-submit',
            'submitLabel' => '保存楼栋',
        ])
    </dialog>
@endsection
