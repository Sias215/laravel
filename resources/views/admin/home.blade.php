@extends('admin.app')

@section('title', '工作台')
@section('page', 'home')

@section('content')
    <header class="mb-6">
        <h1 class="text-2xl font-bold tracking-tight text-gray-950">工作台</h1>
        <p class="mt-1 text-sm text-gray-500">从这里进入楼栋、房屋、车辆、门面房、收费和缴费。</p>
    </header>
    <div class="fi-notice-ok" id="notice" style="display:none"></div>
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        <a class="rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-950/5 transition hover:ring-primary-600/40" href="/admin/buildings">
            <strong class="block text-base font-semibold text-gray-950">楼栋列表</strong>
            <span class="mt-2 block text-sm leading-6 text-gray-500">查看和维护楼栋。新增在单独页面，修改从列表弹框完成。</span>
        </a>
        <a class="rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-950/5 transition hover:ring-primary-600/40" href="/admin/houses">
            <strong class="block text-base font-semibold text-gray-950">房屋列表</strong>
            <span class="mt-2 block text-sm leading-6 text-gray-500">查看房屋、业主和建筑面积。新增在单独页面。</span>
        </a>
        <a class="rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-950/5 transition hover:ring-primary-600/40" href="/admin/vehicles">
            <strong class="block text-base font-semibold text-gray-950">车辆信息</strong>
            <span class="mt-2 block text-sm leading-6 text-gray-500">查看车位编号、姓名、有效期和联系方式，并可按模板导入。</span>
        </a>
        <a class="rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-950/5 transition hover:ring-primary-600/40" href="/admin/storefronts">
            <strong class="block text-base font-semibold text-gray-950">门面房</strong>
            <span class="mt-2 block text-sm leading-6 text-gray-500">查看门牌号、店铺、面积和交费期限。没租出去的门面房也可以导入。</span>
        </a>
        <a class="rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-950/5 transition hover:ring-primary-600/40" href="/admin/fee-standards">
            <strong class="block text-base font-semibold text-gray-950">收费标准</strong>
            <span class="mt-2 block text-sm leading-6 text-gray-500">按房屋、车辆、门面房设置单价。缴费后按收费结束日延长有效期。</span>
        </a>
        <a class="rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-950/5 transition hover:ring-primary-600/40" href="/admin/payment-orders">
            <strong class="block text-base font-semibold text-gray-950">缴费列表</strong>
            <span class="mt-2 block text-sm leading-6 text-gray-500">查看已缴费和未缴费订单，可按房屋、车辆、门面房筛选。</span>
        </a>
        <a class="rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-950/5 transition hover:ring-primary-600/40" href="/admin/payments">
            <strong class="block text-base font-semibold text-gray-950">缴费</strong>
            <span class="mt-2 block text-sm leading-6 text-gray-500">按房屋、门面房或车位选择收费时段，确认后延长有效期并开具收据。</span>
        </a>
        <a class="rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-950/5 transition hover:ring-primary-600/40" href="/admin/arrears">
            <strong class="block text-base font-semibold text-gray-950">欠费查询</strong>
            <span class="mt-2 block text-sm leading-6 text-gray-500">按年月、楼栋和费用类型筛选，并可导出 Excel。</span>
        </a>
        <a class="hidden rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-950/5 transition hover:ring-primary-600/40" data-super-only href="/admin/accounts">
            <strong class="block text-base font-semibold text-gray-950">账户与角色</strong>
            <span class="mt-2 block text-sm leading-6 text-gray-500">超级管理员新增账户、重置密码，并给角色分配可操作权限。</span>
        </a>
        <a class="hidden rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-950/5 transition hover:ring-primary-600/40" data-perm="logs.view" href="/admin/operation-logs">
            <strong class="block text-base font-semibold text-gray-950">操作日志</strong>
            <span class="mt-2 block text-sm leading-6 text-gray-500">查看账户的新增、修改和删除记录。查询不会写入日志。</span>
        </a>
    </div>
@endsection
