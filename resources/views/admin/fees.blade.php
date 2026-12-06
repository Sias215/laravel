@extends('admin.app')

@section('title', '收费标准')
@section('page', 'fees')

@section('content')
    <header class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-bold tracking-tight text-gray-950">收费标准</h1>
        <div class="flex flex-wrap items-center gap-3">
            <label class="fi-label">账单月份
                <input class="fi-input" id="fee-month" type="month" value="{{ now()->format('Y-m') }}">
            </label>
            <button class="fi-btn fi-btn-primary hidden" data-perm="fee_standards.create" type="button" id="fee-generate">生成待缴费订单</button>
            <a class="fi-btn fi-btn-primary hidden" data-perm="fee_standards.create" href="/admin/fee-standards/create">新增标准</a>
        </div>
    </header>
    <div class="fi-notice-ok" id="notice" style="display:none"></div>
    <section class="fi-section">
        <div class="fi-section-header">
            <h2>标准列表</h2>
            <div class="flex flex-wrap gap-3">
                <input class="fi-input w-full sm:w-56" id="fee-keyword" placeholder="搜索费用名称">
                <button class="fi-btn fi-btn-gray" type="button" id="fee-search">查询</button>
            </div>
        </div>
        <div class="fi-ta overflow-x-auto">
            <table class="w-full divide-y divide-gray-200 text-start" id="fee-table">
                <thead class="bg-gray-50"><tr><th>名称</th><th>关联对象</th><th>计费</th><th>金额</th><th>状态</th><th></th></tr></thead>
                <tbody class="divide-y divide-gray-200"></tbody>
            </table>
        </div>
        <div id="fee-pager"></div>
    </section>
    <dialog class="fi-modal" id="fee-modal">
        <div class="fi-section-header">
            <h2>编辑标准</h2>
            <button class="fi-btn fi-btn-gray" type="button" data-close-modal>关闭</button>
        </div>
        @include('admin.partials.fee-form', [
            'formId' => 'fee-form',
            'mode' => 'edit',
            'submitId' => 'fee-submit',
            'submitLabel' => '保存标准',
        ])
    </dialog>
@endsection
