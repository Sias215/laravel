@extends('admin.app')

@section('title', '楼栋房屋')
@section('page', 'buildings')

@section('content')
    <header class="mb-6">
        <h1 class="text-2xl font-bold tracking-tight text-gray-950">楼栋 / 房屋</h1>
    </header>
    <div class="fi-notice-ok" id="notice" style="display:none"></div>
    <div class="grid items-start gap-6 xl:grid-cols-2">
        <div class="grid gap-6">
            <section class="fi-section">
                <div class="fi-section-header">
                    <h2>楼栋</h2>
                    <div class="flex flex-wrap gap-3">
                        <input class="fi-input w-full sm:w-56" id="building-keyword" placeholder="搜索楼栋名称">
                        <button class="fi-btn fi-btn-gray" type="button" id="building-search">查询</button>
                    </div>
                </div>
                <div class="fi-ta overflow-x-auto">
                    <table class="w-full divide-y divide-gray-200 text-start" id="building-table">
                        <thead class="bg-gray-50"><tr><th>名称</th><th>层数</th><th>状态</th><th></th></tr></thead>
                        <tbody class="divide-y divide-gray-200"></tbody>
                    </table>
                </div>
                <div id="building-pager"></div>
            </section>
            <section class="fi-section">
                <div class="fi-section-header"><h2>新增 / 编辑楼栋</h2></div>
                <form id="building-form" class="grid gap-6 p-6 sm:grid-cols-2">
                    <input type="hidden" name="id">
                    <label class="fi-label sm:col-span-2">名称<input class="fi-input" name="name" required maxlength="50"></label>
                    <label class="fi-label">总层数<input class="fi-input" name="total_floors" type="number" min="1" max="200" required></label>
                    <label class="fi-label">状态
                        <select class="fi-input" name="status"><option value="1">启用</option><option value="0">停用</option></select>
                    </label>
                    <label class="fi-label sm:col-span-2">备注<input class="fi-input" name="remark" maxlength="255"></label>
                    <button class="fi-btn fi-btn-primary sm:col-span-2 sm:justify-self-start" id="building-submit" type="submit">新增楼栋</button>
                </form>
            </section>
        </div>
        <div class="grid gap-6">
            <section class="fi-section">
                <div class="fi-section-header">
                    <h2>房屋</h2>
                    <div class="flex flex-wrap gap-3">
                        <select class="fi-input w-full sm:w-36" id="house-building-filter" data-building-options data-placeholder="全部楼栋"></select>
                        <input class="fi-input w-full sm:w-28" id="house-room-filter" placeholder="房号">
                        <input class="fi-input w-full sm:w-32" id="house-owner-filter" placeholder="业主姓名">
                        <button class="fi-btn fi-btn-gray" type="button" id="house-search">查询</button>
                    </div>
                </div>
                <div class="fi-ta overflow-x-auto">
                    <table class="w-full divide-y divide-gray-200 text-start" id="house-table">
                        <thead class="bg-gray-50"><tr><th>楼栋</th><th>房屋</th><th>业主</th><th>面积</th><th>状态</th><th></th></tr></thead>
                        <tbody class="divide-y divide-gray-200"></tbody>
                    </table>
                </div>
                <div id="house-pager"></div>
            </section>
            <section class="fi-section">
                <div class="fi-section-header"><h2>新增 / 编辑房屋</h2></div>
                <form id="house-form" class="grid gap-6 p-6 sm:grid-cols-2">
                    <input type="hidden" name="id">
                    <label class="fi-label sm:col-span-2">楼栋
                        <select class="fi-input" name="building_id" data-building-options data-placeholder="请选择楼栋" required></select>
                    </label>
                    <label class="fi-label">单元<input class="fi-input" name="unit" required maxlength="20" placeholder="1单元"></label>
                    <label class="fi-label">楼层<input class="fi-input" name="floor" type="number" min="1" required></label>
                    <label class="fi-label">房号<input class="fi-input" name="room_number" required maxlength="20"></label>
                    <label class="fi-label">建筑面积<input class="fi-input" name="area" type="number" min="0" step="0.01" required></label>
                    <label class="fi-label">业主<input class="fi-input" name="owner_name" maxlength="50"></label>
                    <label class="fi-label">电话<input class="fi-input" name="owner_phone" maxlength="20"></label>
                    <label class="fi-label">户型<input class="fi-input" name="house_type" required maxlength="30" placeholder="两室一厅"></label>
                    <label class="fi-label">状态
                        <select class="fi-input" name="status"><option value="1">启用</option><option value="0">停用</option></select>
                    </label>
                    <button class="fi-btn fi-btn-primary sm:col-span-2 sm:justify-self-start" id="house-submit" type="submit">新增房屋</button>
                </form>
            </section>
        </div>
    </div>
@endsection
