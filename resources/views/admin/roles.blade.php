@extends('admin.app')

@section('title', '角色权限')
@section('page', 'roles')

@section('content')
    <header class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-gray-950">角色权限</h1>
            <p class="mt-1 text-sm text-gray-500">超级管理员 admin 拥有全部权限。其他账户只能操作所属角色勾选的权限。</p>
        </div>
        <button class="fi-btn fi-btn-primary" type="button" id="role-create">新增角色</button>
    </header>
    <div class="fi-notice-ok" id="notice" style="display:none"></div>
    <section class="fi-section">
        <div class="fi-section-header">
            <h2>角色</h2>
            <div class="flex flex-wrap gap-3">
                <input class="fi-input w-full sm:w-56" id="role-keyword" placeholder="搜索角色名称">
                <button class="fi-btn fi-btn-gray" type="button" id="role-search">查询</button>
            </div>
        </div>
        <div class="fi-ta overflow-x-auto">
            <table class="w-full divide-y divide-gray-200 text-start" id="role-table">
                <thead class="bg-gray-50"><tr><th>名称</th><th>权限</th><th>账户数</th><th>状态</th><th></th></tr></thead>
                <tbody class="divide-y divide-gray-200"></tbody>
            </table>
        </div>
        <div id="role-pager"></div>
    </section>
    <dialog class="fi-modal" id="role-modal">
        <div class="fi-section-header">
            <h2 id="role-modal-title">新增角色</h2>
            <button class="fi-btn fi-btn-gray" type="button" data-close-modal>关闭</button>
        </div>
        <form id="role-form" class="grid gap-6 p-6">
            <input type="hidden" name="id">
            <div class="grid gap-6 sm:grid-cols-2">
                <label class="fi-label">名称<input class="fi-input" name="name" required maxlength="50"></label>
                <label class="fi-label">状态
                    <select class="fi-input" name="status"><option value="1">启用</option><option value="0">停用</option></select>
                </label>
                <label class="fi-label sm:col-span-2">备注<input class="fi-input" name="remark" maxlength="255"></label>
            </div>
            <div class="grid gap-4 overflow-y-auto" id="role-permissions" style="max-height:50vh"></div>
            <button class="fi-btn fi-btn-primary justify-self-start" type="submit">保存角色</button>
        </form>
    </dialog>
@endsection
