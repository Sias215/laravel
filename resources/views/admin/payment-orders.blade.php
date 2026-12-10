@extends('admin.app')

@section('title', '缴费列表')
@section('page', 'paymentOrders')

@section('content')
    <header class="mb-6">
        <h1 class="text-2xl font-bold tracking-tight text-gray-950">缴费列表</h1>
        <p class="mt-1 text-sm text-gray-500">未缴费订单来自收费标准按月生成。已缴费订单只显示有效记录，删除后会回到未缴费。</p>
    </header>
    <div class="fi-notice-ok" id="notice" style="display:none"></div>
    <section class="fi-section mb-6">
        <div class="fi-section-header">
            <h2>统计汇总</h2>
            <div class="flex flex-wrap items-center gap-3">
                <input class="fi-input w-full sm:w-40" id="summary-month" type="month" value="{{ now('Asia/Shanghai')->format('Y-m') }}">
                <select class="fi-input" id="summary-standard"></select>
                <button class="fi-btn fi-btn-gray" type="button" id="summary-search">查询</button>
            </div>
        </div>
        <div class="grid gap-4 p-6 sm:grid-cols-3">
            <div>
                <p class="text-sm text-gray-500">应收金额</p>
                <p class="mt-1 text-2xl font-semibold text-gray-950" id="summary-receivable">0.00元</p>
            </div>
            <div>
                <p class="text-sm text-gray-500">已收金额</p>
                <p class="mt-1 text-2xl font-semibold text-gray-950" id="summary-received">0.00元</p>
            </div>
            <div>
                <p class="text-sm text-gray-500">欠费金额</p>
                <p class="mt-1 text-2xl font-semibold text-gray-950" id="summary-arrears">0.00元</p>
            </div>
        </div>
    </section>
    <section class="fi-section">
        <div class="fi-section-header">
            <h2>订单</h2>
            <div class="flex flex-wrap items-center gap-3">
                <div class="flex gap-2">
                    <button class="fi-btn fi-btn-primary" type="button" id="orders-unpaid" data-order-status="unpaid">未缴费</button>
                    <button class="fi-btn fi-btn-gray" type="button" id="orders-paid" data-order-status="paid">已缴费</button>
                </div>
                <select class="fi-input" id="orders-type">
                    <option value="">全部类型</option>
                    <option value="house">房屋</option>
                    <option value="vehicle">车辆</option>
                    <option value="storefront">门面房</option>
                </select>
                <select class="fi-input" id="orders-standard"></select>
                <input class="fi-input w-full sm:w-40" id="orders-start" type="date" value="{{ now('Asia/Shanghai')->startOfMonth()->toDateString() }}" aria-label="开始日期">
                <span class="text-sm text-gray-500">至</span>
                <input class="fi-input w-full sm:w-40" id="orders-end" type="date" value="{{ now('Asia/Shanghai')->endOfMonth()->toDateString() }}" aria-label="结束日期">
                <button class="fi-btn fi-btn-gray" type="button" id="orders-search">查询</button>
                <button class="fi-btn fi-btn-gray" type="button" id="orders-export">导出</button>
            </div>
        </div>
        <div class="fi-ta overflow-x-auto">
            <table class="w-full divide-y divide-gray-200 text-start" id="order-table">
                <thead class="bg-gray-50">
                    <tr>
                        <th>类型</th>
                        <th>对象</th>
                        <th>名称</th>
                        <th>费用</th>
                        <th>账期</th>
                        <th>金额</th>
                        <th>状态</th>
                        <th>缴费时间</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200"></tbody>
            </table>
        </div>
        <div id="order-pager"></div>
    </section>
@endsection
