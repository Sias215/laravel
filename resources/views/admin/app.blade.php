@extends('admin.layout')

@section('body')
    @php
        $nav = [
            ['href' => '/admin', 'label' => '工作台', 'active' => request()->is('admin'), 'icon' => 'home'],
            ['href' => '/admin/buildings', 'label' => '楼栋房屋', 'active' => request()->is('admin/buildings'), 'icon' => 'building'],
            ['href' => '/admin/fee-standards', 'label' => '收费标准', 'active' => request()->is('admin/fee-standards'), 'icon' => 'banknotes'],
            ['href' => '/admin/bills', 'label' => '全年账单', 'active' => request()->is('admin/bills'), 'icon' => 'calendar'],
            ['href' => '/admin/payments', 'label' => '缴费', 'active' => request()->is('admin/payments'), 'icon' => 'card'],
            ['href' => '/admin/arrears', 'label' => '欠费查询', 'active' => request()->is('admin/arrears'), 'icon' => 'clipboard'],
        ];
    @endphp
    <div class="app min-h-screen bg-gray-50" data-auth="required" data-page="@yield('page')">
        <input id="sidebar-open" type="checkbox" class="peer sr-only">
        <label for="sidebar-open" class="fixed inset-0 z-20 hidden bg-gray-950/50 peer-checked:block lg:hidden"></label>
        <aside class="fixed inset-y-0 start-0 z-30 flex w-64 -translate-x-full flex-col bg-white shadow-sm ring-1 ring-gray-950/5 transition duration-200 peer-checked:translate-x-0 lg:translate-x-0">
            <div class="flex h-16 items-center gap-3 px-6">
                <span class="grid size-9 place-items-center rounded-lg bg-primary-600 text-white">
                    <svg class="size-5" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <path d="M3.75 20.25h16.5M4.5 20.25V9.75L12 4.5l7.5 5.25v10.5" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/>
                        <path d="M9.75 20.25v-5.5h4.5v5.5" stroke="currentColor" stroke-width="1.6"/>
                    </svg>
                </span>
                <span class="text-sm font-bold tracking-tight text-gray-950">物业管理系统</span>
            </div>
            <nav class="flex flex-1 flex-col gap-y-1 overflow-y-auto px-4 py-4">
                @foreach ($nav as $item)
                    <a href="{{ $item['href'] }}" @class(['fi-sidebar-item', 'active' => $item['active']]) @if ($item['active']) aria-current="page" @endif>
                        @switch($item['icon'])
                            @case('home')
                                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M3.75 10.5 12 3.75l8.25 6.75V20.25a.75.75 0 0 1-.75.75h-4.5v-6h-6v6H4.5a.75.75 0 0 1-.75-.75V10.5Z" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/></svg>
                                @break
                            @case('building')
                                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4.5 20.25h15M6 20.25V5.25A1.5 1.5 0 0 1 7.5 3.75h9A1.5 1.5 0 0 1 18 5.25v15" stroke="currentColor" stroke-width="1.6"/><path d="M9 7.5h1.5M9 11.25h1.5M9 15h1.5M13.5 7.5H15M13.5 11.25H15M13.5 15H15" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>
                                @break
                            @case('banknotes')
                                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><rect x="3" y="6" width="18" height="12" rx="1.5" stroke="currentColor" stroke-width="1.6"/><circle cx="12" cy="12" r="2.25" stroke="currentColor" stroke-width="1.6"/></svg>
                                @break
                            @case('calendar')
                                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><rect x="3.75" y="4.5" width="16.5" height="15.75" rx="1.5" stroke="currentColor" stroke-width="1.6"/><path d="M8 3.75v3M16 3.75v3M3.75 9.75h16.5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>
                                @break
                            @case('card')
                                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><rect x="3" y="5.25" width="18" height="13.5" rx="1.5" stroke="currentColor" stroke-width="1.6"/><path d="M3 9.75h18M7 14.25h4" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>
                                @break
                            @default
                                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M8.25 4.5h7.5A1.5 1.5 0 0 1 17.25 6v13.5L12 16.5l-5.25 3V6a1.5 1.5 0 0 1 1.5-1.5Z" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/></svg>
                        @endswitch
                        {{ $item['label'] }}
                    </a>
                @endforeach
            </nav>
        </aside>
        <div class="flex min-h-screen min-w-0 flex-1 flex-col lg:ps-64">
            <header class="sticky top-0 z-10 flex h-16 items-center justify-between gap-4 bg-white px-4 shadow-sm ring-1 ring-gray-950/5 sm:px-6 lg:px-8">
                <div class="flex items-center gap-3">
                    <label for="sidebar-open" class="grid size-9 cursor-pointer place-items-center rounded-lg text-gray-500 ring-1 ring-gray-950/10 lg:hidden">
                        <svg class="size-5" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>
                        <span class="sr-only">打开菜单</span>
                    </label>
                    <p class="text-sm font-medium text-gray-500">@yield('title')</p>
                </div>
                <div class="flex items-center gap-3">
                    <span id="admin-avatar" class="grid size-8 place-items-center rounded-full bg-primary-100 text-sm font-semibold text-primary-700">管</span>
                    <span id="admin-name" class="hidden text-sm font-medium text-gray-950 sm:inline">管理员</span>
                    <button class="fi-btn fi-btn-gray" type="button" id="logout-button">退出</button>
                </div>
            </header>
            <main class="mx-auto w-full max-w-7xl flex-1 px-4 py-8 sm:px-6 lg:px-8">
                @yield('content')
            </main>
        </div>
    </div>
@endsection

@section('scripts')
    <script src="/admin.js"></script>
    <script src="/admin-pages.js"></script>
@endsection
