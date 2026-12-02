@extends('admin.app')

@section('title', '欠费查询')
@section('page', 'arrears')

@section('content')
    <header class="mb-6">
        <h1 class="text-2xl font-bold tracking-tight text-gray-950">欠费查询</h1>
    </header>
    <div class="fi-notice-ok" id="notice" style="display:none"></div>
    <section class="fi-section">
        <div class="fi-section-header">
            <h2>筛选</h2>
            <div class="flex flex-wrap items-center gap-3">
                <input class="fi-input w-full sm:w-24" id="arrears-year" type="number" min="2000" max="2100" placeholder="年份" value="{{ now()->year }}">
                <input class="fi-input w-full sm:w-20" id="arrears-month" type="number" min="1" max="12" placeholder="月份">
                <select class="fi-input w-full sm:w-36" id="arrears-building" data-building-options data-placeholder="全部楼栋"></select>
                <select class="fi-input w-full sm:w-32" id="arrears-type">
                    <option value="">全部类型</option>
                    <option value="property">物业费</option>
                    <option value="garbage">垃圾费</option>
                    <option value="parking">停车费</option>
                    <option value="other">其他</option>
                </select>
                <label class="fi-check"><input id="arrears-unpaid" type="checkbox" checked> 仅未缴费</label>
                <button class="fi-btn fi-btn-primary" type="button" id="arrears-search">查询</button>
                <button class="fi-btn fi-btn-gray" type="button" id="arrears-export">导出 Excel</button>
            </div>
        </div>
        <div class="fi-ta overflow-x-auto">
            <table class="w-full divide-y divide-gray-200 text-start" id="arrears-table">
                <thead class="bg-gray-50">
                    <tr><th>楼栋-房号</th><th>业主</th><th>费用</th><th>应收</th><th>最晚缴费日</th><th>逾期天数</th></tr>
                </thead>
                <tbody class="divide-y divide-gray-200"></tbody>
            </table>
        </div>
        <div id="arrears-pager"></div>
    </section>
@endsection
