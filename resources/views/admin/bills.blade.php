@extends('admin.app')

@section('title', '全年账单')
@section('page', 'bills')

@section('content')
    <header class="mb-6">
        <h1 class="text-2xl font-bold tracking-tight text-gray-950">生成全年账单</h1>
        <p class="mt-1 text-sm text-gray-500">只给启用房屋生成账单。收费标准有效期之外的月份会跳过，已经存在的账单不会覆盖。</p>
    </header>
    <div class="fi-notice-ok" id="notice" style="display:none"></div>
    <section class="fi-section max-w-3xl">
        <div class="fi-section-header"><h2>生成条件</h2></div>
        <form id="bill-form" class="grid gap-6 p-6">
            <label class="fi-label max-w-xs">年份<input class="fi-input" id="bill-year" type="number" min="2000" max="2100" value="{{ now()->year }}" required></label>
            <div class="grid gap-2" id="standard-checks"></div>
            <button class="fi-btn fi-btn-primary hidden justify-self-start" data-perm="bills.create" type="submit">生成账单</button>
        </form>
    </section>
@endsection
