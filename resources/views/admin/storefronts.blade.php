@extends('admin.app')

@section('title', '门面房列表')
@section('page', 'storefronts')

@section('content')
    <header class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-bold tracking-tight text-gray-950">门面房列表</h1>
        <div class="flex flex-wrap items-center gap-3">
            <button class="fi-btn fi-btn-gray" type="button" id="storefront-template">下载模板</button>
            <label class="fi-btn fi-btn-gray hidden" data-perm="storefronts.create">
                导入 Excel
                <input class="sr-only" id="storefront-import" type="file" accept=".xls,.xlsx">
            </label>
            <a class="fi-btn fi-btn-primary hidden" data-perm="storefronts.create" href="/admin/storefronts/create">新增门面房</a>
        </div>
    </header>
    <div class="fi-notice-ok" id="notice" style="display:none"></div>
    <section class="fi-section">
        <div class="fi-section-header">
            <h2>门面房</h2>
            <div class="flex flex-wrap gap-3">
                <input class="fi-input w-full sm:w-28" id="storefront-door-filter" placeholder="门牌号">
                <input class="fi-input w-full sm:w-40" id="storefront-shop-filter" placeholder="店铺名称">
                <input class="fi-input w-full sm:w-32" id="storefront-contact-filter" placeholder="联系人">
                <input class="fi-input w-full sm:w-36" id="storefront-phone-filter" placeholder="电话">
                <button class="fi-btn fi-btn-gray" type="button" id="storefront-search">查询</button>
            </div>
        </div>
        <div class="fi-ta overflow-x-auto">
            <table class="w-full divide-y divide-gray-200 text-start" id="storefront-table">
                <thead class="bg-gray-50">
                    <tr>
                        <th>序号</th>
                        <th>门牌号</th>
                        <th>店铺名称</th>
                        <th>房屋面积</th>
                        <th>联系人</th>
                        <th>电话</th>
                        <th>交费期限</th>
                        <th>备注</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200"></tbody>
            </table>
        </div>
        <div id="storefront-pager"></div>
    </section>
    <dialog class="fi-modal" id="storefront-modal" style="max-height: calc(100vh - 2rem); overflow: auto;">
        <div class="fi-section-header">
            <h2>编辑门面房</h2>
            <button class="fi-btn fi-btn-gray" type="button" data-close-modal>关闭</button>
        </div>
        @include('admin.partials.storefront-form', [
            'formId' => 'storefront-form',
            'mode' => 'edit',
            'submitId' => 'storefront-submit',
            'submitLabel' => '保存门面房',
        ])
    </dialog>
@endsection
