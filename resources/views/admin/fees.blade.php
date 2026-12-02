@extends('admin.app')

@section('title', '收费标准')
@section('page', 'fees')

@section('content')
    <header class="mb-6">
        <h1 class="text-2xl font-bold tracking-tight text-gray-950">收费标准</h1>
    </header>
    <div class="fi-notice-ok" id="notice" style="display:none"></div>
    <div class="grid gap-6">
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
                    <thead class="bg-gray-50"><tr><th>名称</th><th>类型</th><th>计费</th><th>金额</th><th>全年生成</th><th>状态</th><th></th></tr></thead>
                    <tbody class="divide-y divide-gray-200"></tbody>
                </table>
            </div>
            <div id="fee-pager"></div>
        </section>
        <section class="fi-section">
            <div class="fi-section-header"><h2>新增 / 编辑标准</h2></div>
            <form id="fee-form" class="grid gap-6 p-6 sm:grid-cols-2">
                <input type="hidden" name="id">
                <label class="fi-label">名称<input class="fi-input" name="name" required maxlength="50"></label>
                <label class="fi-label">类型
                    <select class="fi-input" name="type">
                        <option value="property">物业费</option>
                        <option value="garbage">垃圾费</option>
                        <option value="parking">停车费</option>
                        <option value="other">其他</option>
                    </select>
                </label>
                <label class="fi-label">计费方式
                    <select class="fi-input" name="charge_method">
                        <option value="area">按面积</option>
                        <option value="fixed">固定金额</option>
                        <option value="quantity">按数量</option>
                    </select>
                </label>
                <label class="fi-label">状态
                    <select class="fi-input" name="status"><option value="1">启用</option><option value="0">停用</option></select>
                </label>
                <label class="fi-label" id="unit-price-field">单价<input class="fi-input" name="unit_price" type="number" min="0" step="0.01"></label>
                <label class="fi-label" id="fixed-amount-field" hidden>固定金额<input class="fi-input" name="fixed_amount" type="number" min="0" step="0.01"></label>
                <label class="fi-label">生效日期<input class="fi-input" name="effective_date" type="date" required></label>
                <label class="fi-label">失效日期<input class="fi-input" name="expire_date" type="date"></label>
                <label class="fi-check sm:col-span-2"><input name="is_default" type="checkbox"> 参与全年生成</label>
                <button class="fi-btn fi-btn-primary sm:col-span-2 sm:justify-self-start" id="fee-submit" type="submit">新增标准</button>
            </form>
        </section>
    </div>
@endsection
