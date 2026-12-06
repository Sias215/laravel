@extends('admin.app')

@section('title', '账户管理')
@section('page', 'accounts')

@section('content')
    <header class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-gray-950">账户管理</h1>
            <p class="mt-1 text-sm text-gray-500">只有超级管理员 admin 可以新增账户和重置密码。</p>
        </div>
        <button class="fi-btn fi-btn-primary" type="button" id="account-create">新增账户</button>
    </header>
    <div class="fi-notice-ok" id="notice" style="display:none"></div>
    <section class="fi-section">
        <div class="fi-section-header">
            <h2>账户</h2>
            <div class="flex flex-wrap gap-3">
                <input class="fi-input w-full sm:w-56" id="account-keyword" placeholder="搜索姓名或账号">
                <button class="fi-btn fi-btn-gray" type="button" id="account-search">查询</button>
            </div>
        </div>
        <div class="fi-ta overflow-x-auto">
            <table class="w-full divide-y divide-gray-200 text-start" id="account-table">
                <thead class="bg-gray-50"><tr><th>姓名</th><th>账号</th><th>角色</th><th>状态</th><th>最近登录</th><th></th></tr></thead>
                <tbody class="divide-y divide-gray-200"></tbody>
            </table>
        </div>
        <div id="account-pager"></div>
    </section>
    <dialog class="fi-modal" id="account-modal">
        <div class="fi-section-header">
            <h2 id="account-modal-title">新增账户</h2>
            <button class="fi-btn fi-btn-gray" type="button" data-close-modal>关闭</button>
        </div>
        <form id="account-form" class="grid gap-6 p-6 sm:grid-cols-2">
            <input type="hidden" name="id">
            <label class="fi-label">姓名<input class="fi-input" name="name" required maxlength="50"></label>
            <label class="fi-label">账号<input class="fi-input" name="username" required maxlength="50"></label>
            <label class="fi-label" id="account-password-field">密码<input class="fi-input" name="password" type="password" minlength="6" maxlength="100" autocomplete="new-password"></label>
            <label class="fi-label">角色
                <select class="fi-input" name="role_id" required></select>
            </label>
            <label class="fi-label">状态
                <select class="fi-input" name="status"><option value="1">启用</option><option value="0">停用</option></select>
            </label>
            <div class="flex flex-wrap gap-3 sm:col-span-2">
                <button class="fi-btn fi-btn-primary" type="submit">保存账户</button>
            </div>
        </form>
    </dialog>
    <dialog class="fi-modal" id="password-modal">
        <div class="fi-section-header">
            <h2>重置密码</h2>
            <button class="fi-btn fi-btn-gray" type="button" data-close-modal>关闭</button>
        </div>
        <form id="password-form" class="grid gap-6 p-6">
            <input type="hidden" name="id">
            <p class="text-sm text-gray-500" id="password-account"></p>
            <label class="fi-label">新密码<input class="fi-input" name="password" type="password" required minlength="6" maxlength="100" autocomplete="new-password"></label>
            <button class="fi-btn fi-btn-primary justify-self-start" type="submit">保存密码</button>
        </form>
    </dialog>
@endsection
