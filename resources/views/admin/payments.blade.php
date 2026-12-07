@extends('admin.app')

@section('title', '缴费')
@section('page', 'payments')

@section('content')
    <header class="mb-6">
        <h1 class="text-2xl font-bold tracking-tight text-gray-950">缴费</h1>
        <p class="mt-1 text-sm text-gray-500">先选择房屋、门面房或车位，再勾选未缴费订单。应收金额按收费标准生成，实收金额可改，确认后按类型生成收据。</p>
    </header>
    <div class="fi-notice-ok" id="notice" style="display:none"></div>
    <div class="grid items-start gap-6 xl:grid-cols-2">
        <section class="fi-section">
            <div class="fi-section-header">
                <h2>查找缴费对象</h2>
            </div>
            <div class="grid gap-4 p-6">
                <label class="fi-label max-w-xs">类型
                    <select class="fi-input" id="pay-type">
                        <option value="house">房屋</option>
                        <option value="storefront">门面房</option>
                        <option value="vehicle">车位</option>
                    </select>
                </label>
                <div class="flex flex-wrap gap-3" id="pay-filters-house">
                    <input class="fi-input w-full sm:w-32" id="pay-building" placeholder="楼栋名称">
                    <input class="fi-input w-full sm:w-28" id="pay-room" placeholder="房号">
                    <input class="fi-input w-full sm:w-32" id="pay-owner" placeholder="业主姓名">
                </div>
                <div class="flex flex-wrap gap-3" id="pay-filters-storefront" hidden>
                    <input class="fi-input w-full sm:w-32" id="pay-door" placeholder="门牌号">
                    <input class="fi-input w-full sm:w-40" id="pay-shop" placeholder="店铺名称">
                    <input class="fi-input w-full sm:w-32" id="pay-contact" placeholder="联系人">
                </div>
                <div class="flex flex-wrap gap-3" id="pay-filters-vehicle" hidden>
                    <input class="fi-input w-full sm:w-32" id="pay-code" placeholder="车位编号">
                    <input class="fi-input w-full sm:w-32" id="pay-vehicle-owner" placeholder="姓名">
                    <input class="fi-input w-full sm:w-36" id="pay-phone" placeholder="联系方式">
                </div>
                <div>
                    <button class="fi-btn fi-btn-primary" type="button" id="subject-find">搜索</button>
                </div>
                <div class="grid gap-2" id="subject-results"></div>
            </div>
        </section>
        <section class="fi-section">
            <div class="fi-section-header"><h2>未缴费订单</h2></div>
            <form id="pay-form" class="grid gap-6 p-6">
                <div class="grid gap-2" id="unpaid-bills"><p class="text-sm text-gray-500">先搜索并选择一个缴费对象。</p></div>
                <div class="grid gap-6 border-t border-gray-200 pt-6 sm:grid-cols-2">
                    <label class="fi-label">应收金额<input class="fi-input" id="pay-payable" type="text" readonly></label>
                    <label class="fi-label">实收金额<input class="fi-input" id="pay-amount" type="number" min="0.01" step="0.01"></label>
                    <label class="fi-label">支付方式
                        <select class="fi-input" id="pay-method">
                            <option value="cash">现金</option>
                            <option value="wechat">微信</option>
                            <option value="alipay">支付宝</option>
                            <option value="bank">银行转账</option>
                            <option value="cs_wechat">客服微信</option>
                            <option value="card">刷卡</option>
                            <option value="corporate">公户</option>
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
