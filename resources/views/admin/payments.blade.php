@extends('admin.app')

@section('title', '缴费')
@section('page', 'payments')

@section('content')
    <header class="mb-6">
        <h1 class="text-2xl font-bold tracking-tight text-gray-950">缴费</h1>
        <p class="mt-1 text-sm text-gray-500">搜索房屋，勾选未缴费账单，确认后生成收据。</p>
    </header>
    <div class="fi-notice-ok" id="notice" style="display:none"></div>
    <div class="grid items-start gap-6 xl:grid-cols-2">
        <section class="fi-section">
            <div class="fi-section-header">
                <h2>搜索房屋</h2>
            </div>
            <div class="grid gap-4 p-6">
                <div class="flex flex-wrap gap-3">
                    <input class="fi-input w-full sm:w-32" id="pay-building" placeholder="楼栋名称">
                    <input class="fi-input w-full sm:w-28" id="pay-room" placeholder="房号">
                    <input class="fi-input w-full sm:w-32" id="pay-owner" placeholder="业主姓名">
                    <button class="fi-btn fi-btn-primary" type="button" id="house-find">搜索</button>
                </div>
                <div class="grid gap-2" id="house-results"></div>
            </div>
        </section>
        <section class="fi-section">
            <div class="fi-section-header"><h2>未缴费账单</h2></div>
            <form id="pay-form" class="grid gap-6 p-6">
                <div class="grid gap-2" id="unpaid-bills"><p class="text-sm text-gray-500">先搜索并选择一套房屋。</p></div>
                <div class="grid gap-6 border-t border-gray-200 pt-6 sm:grid-cols-2">
                    <label class="fi-label">实收金额<input class="fi-input" id="pay-amount" type="number" step="0.01" readonly></label>
                    <label class="fi-label">支付方式
                        <select class="fi-input" id="pay-method">
                            <option value="cash">现金</option>
                            <option value="wechat">微信</option>
                            <option value="alipay">支付宝</option>
                            <option value="bank">银行转账</option>
                            <option value="other">其他</option>
                        </select>
                    </label>
                    <label class="fi-label sm:col-span-2">备注<input class="fi-input" id="pay-remark" maxlength="255"></label>
                    <div class="flex flex-wrap gap-3 sm:col-span-2">
                        <button class="fi-btn fi-btn-primary hidden" data-perm="payments.create" type="submit">确认缴费</button>
                        <button class="fi-btn fi-btn-gray" type="button" id="receipt-download" hidden>下载收据</button>
                    </div>
                </div>
            </form>
        </section>
    </div>
@endsection
