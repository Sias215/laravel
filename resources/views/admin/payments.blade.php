@extends('admin.app')

@section('title', '缴费')
@section('page', 'payments')

@section('content')
    <header class="mb-6">
        <h1 class="text-2xl font-bold tracking-tight text-gray-950">缴费</h1>
        <p class="mt-1 text-sm text-gray-500">先选择房屋、门面房或车位。应收金额按收费时段和收费标准计算，可以直接修改。确认后把有效期延长到收费结束日，并可预览收据。</p>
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
                    <input class="fi-input w-full sm:w-40" id="pay-room-code" placeholder="房间代码">
                    <input class="fi-input w-full sm:w-32" id="pay-owner" placeholder="姓名">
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
                <div class="grid gap-3" id="unpaid-bills"><p class="text-sm text-gray-500">先搜索并选择一个缴费对象。</p></div>
                <div class="grid gap-6 border-t border-gray-200 pt-6 sm:grid-cols-2">
                    <label class="fi-label">应收金额<input class="fi-input" id="pay-payable" type="number" min="0.01" step="0.01"></label>
                    <label class="fi-label">实收金额<input class="fi-input" id="pay-amount" type="number" min="0.01" step="0.01"></label>
                    <label class="fi-label">收费开始
                        <input class="fi-input" id="pay-period-start" type="date" value="{{ now('Asia/Shanghai')->startOfMonth()->toDateString() }}" data-default="{{ now('Asia/Shanghai')->startOfMonth()->toDateString() }}">
                    </label>
                    <label class="fi-label">收费结束
                        <input class="fi-input" id="pay-period-end" type="date" value="{{ now('Asia/Shanghai')->endOfMonth()->toDateString() }}" data-default="{{ now('Asia/Shanghai')->endOfMonth()->toDateString() }}">
                    </label>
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
                        <button class="fi-btn fi-btn-gray" type="button" id="receipt-preview-open" hidden>预览收据</button>
                    </div>
                </div>
            </form>
        </section>
    </div>
    <dialog class="fi-modal" id="receipt-preview" style="width: min(72rem, calc(100vw - 2rem)); max-height: calc(100vh - 2rem);">
        <div class="fi-section-header">
            <h2 id="receipt-preview-title">收据预览</h2>
            <button class="fi-btn fi-btn-gray" type="button" data-close-modal>关闭</button>
        </div>
        <div class="overflow-auto bg-gray-100 p-4" id="receipt-preview-scroll" style="max-height: calc(100vh - 12rem);">
            <p class="text-sm text-gray-500" id="receipt-preview-status">正在生成预览</p>
            <div class="grid justify-items-center gap-4" id="receipt-preview-pages"></div>
        </div>
        <div class="flex flex-wrap justify-end gap-3 border-t border-gray-200 px-6 py-4">
            <button class="fi-btn fi-btn-gray" type="button" id="receipt-download">下载收据</button>
            <button class="fi-btn fi-btn-primary" type="button" id="receipt-print" disabled>打印</button>
        </div>
    </dialog>
    <iframe id="receipt-print-frame" class="receipt-print-frame" title="打印收据"></iframe>
@endsection
