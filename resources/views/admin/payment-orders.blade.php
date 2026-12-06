@extends('admin.app')

@section('title', '缴费列表')
@section('page', 'paymentOrders')

@section('content')
    <header class="mb-6">
        <h1 class="text-2xl font-bold tracking-tight text-gray-950">缴费列表</h1>
        <p class="mt-1 text-sm text-gray-500">未缴费订单来自收费标准按月生成。已缴费订单在确认收费后出现。</p>
    </header>
    <div class="fi-notice-ok" id="notice" style="display:none"></div>
    <section class="fi-section">
        <div class="fi-section-header">
            <h2>订单</h2>
            <div class="flex flex-wrap items-center gap-3">
                <div class="flex gap-2">
                    <button class="fi-btn fi-btn-primary" type="button" id="orders-unpaid" data-order-status="unpaid">未缴费</button>
                    <button class="fi-btn fi-btn-gray" type="button" id="orders-paid" data-order-status="paid">已缴费</button>
                </div>
                <select class="fi-input w-full sm:w-32" id="orders-type">
                    <option value="">全部类型</option>
                    <option value="house">房屋</option>
                    <option value="vehicle">车辆</option>
                    <option value="storefront">门面房</option>
                </select>
                <input class="fi-input w-full sm:w-40" id="orders-month" type="month">
                <button class="fi-btn fi-btn-gray" type="button" id="orders-search">查询</button>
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
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200"></tbody>
            </table>
        </div>
        <div id="order-pager"></div>
    </section>
@endsection
