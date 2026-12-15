@extends('admin.app')

@section('title', '操作日志')
@section('page', 'operationLogs')

@section('content')
    <header class="mb-6">
        <h1 class="text-2xl font-bold tracking-tight text-gray-950">操作日志</h1>
        <p class="mt-1 text-sm text-gray-500">记录账户的新增、修改、删除和打印。查询不会写入日志。</p>
    </header>
    <div class="fi-notice-ok" id="notice" style="display:none"></div>
    <section class="fi-section">
        <div class="fi-section-header">
            <h2>记录</h2>
            <div class="flex flex-wrap gap-3">
                <input class="fi-input w-full sm:w-48" id="log-keyword" placeholder="账户、账号或说明">
                <select class="fi-input" id="log-module">
                    <option value="">全部模块</option>
                    <option value="accounts">账户管理</option>
                    <option value="roles">角色管理</option>
                    <option value="buildings">楼栋管理</option>
                    <option value="houses">房屋管理</option>
                    <option value="vehicles">车辆管理</option>
                    <option value="storefronts">门面房管理</option>
                    <option value="fee_standards">收费标准</option>
                    <option value="payments">缴费管理</option>
                </select>
                <select class="fi-input" id="log-action">
                    <option value="">全部类型</option>
                    <option value="create">新增</option>
                    <option value="update">修改</option>
                    <option value="delete">删除</option>
                    <option value="print">打印</option>
                </select>
                <input class="fi-input w-full sm:w-40" id="log-from" type="date">
                <input class="fi-input w-full sm:w-40" id="log-to" type="date">
                <button class="fi-btn fi-btn-gray" type="button" id="log-search">查询</button>
            </div>
        </div>
        <div class="fi-ta overflow-x-auto">
            <table class="w-full divide-y divide-gray-200 text-start" id="log-table">
                <thead class="bg-gray-50"><tr><th>时间</th><th>操作人</th><th>模块</th><th>类型</th><th>说明</th><th>IP</th></tr></thead>
                <tbody class="divide-y divide-gray-200"></tbody>
            </table>
        </div>
        <div id="log-pager"></div>
    </section>
@endsection
