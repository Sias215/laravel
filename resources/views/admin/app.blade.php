@extends('admin.layout')

@section('body')
    @php
        $nav = [
            ['href' => '/admin', 'label' => '工作台', 'active' => request()->is('admin'), 'icon' => 'home'],
            [
                'label' => '楼栋管理',
                'icon' => 'building',
                'open' => request()->is('admin/buildings', 'admin/buildings/*'),
                'children' => [
                    ['href' => '/admin/buildings', 'label' => '楼栋列表', 'active' => request()->is('admin/buildings'), 'perm' => 'buildings.view'],
                    ['href' => '/admin/buildings/create', 'label' => '新增楼栋', 'active' => request()->is('admin/buildings/create'), 'perm' => 'buildings.create'],
                ],
            ],
            [
                'label' => '房屋管理',
                'icon' => 'house',
                'open' => request()->is('admin/houses', 'admin/houses/*'),
                'children' => [
                    ['href' => '/admin/houses', 'label' => '房屋列表', 'active' => request()->is('admin/houses'), 'perm' => 'houses.view'],
                    ['href' => '/admin/houses/create', 'label' => '新增房屋', 'active' => request()->is('admin/houses/create'), 'perm' => 'houses.create'],
                ],
            ],
            [
                'label' => '车辆管理',
                'icon' => 'car',
                'open' => request()->is('admin/vehicles', 'admin/vehicles/*'),
                'children' => [
                    ['href' => '/admin/vehicles', 'label' => '车辆列表', 'active' => request()->is('admin/vehicles'), 'perm' => 'vehicles.view'],
                    ['href' => '/admin/vehicles/create', 'label' => '新增车辆', 'active' => request()->is('admin/vehicles/create'), 'perm' => 'vehicles.create'],
                ],
            ],
            [
                'label' => '门面房管理',
                'icon' => 'store',
                'open' => request()->is('admin/storefronts', 'admin/storefronts/*'),
                'children' => [
                    ['href' => '/admin/storefronts', 'label' => '门面房列表', 'active' => request()->is('admin/storefronts'), 'perm' => 'storefronts.view'],
                    ['href' => '/admin/storefronts/create', 'label' => '新增门面房', 'active' => request()->is('admin/storefronts/create'), 'perm' => 'storefronts.create'],
                ],
            ],
            [
                'label' => '收费标准',
                'icon' => 'banknotes',
                'open' => request()->is('admin/fee-standards', 'admin/fee-standards/*'),
                'children' => [
                    ['href' => '/admin/fee-standards', 'label' => '标准列表', 'active' => request()->is('admin/fee-standards'), 'perm' => 'fee_standards.view'],
                    ['href' => '/admin/fee-standards/create', 'label' => '新增标准', 'active' => request()->is('admin/fee-standards/create'), 'perm' => 'fee_standards.create'],
                ],
            ],
            [
                'label' => '缴费管理',
                'icon' => 'card',
                'open' => request()->is('admin/payment-orders', 'admin/payments'),
                'children' => [
                    ['href' => '/admin/payment-orders', 'label' => '缴费列表', 'active' => request()->is('admin/payment-orders'), 'perm' => 'payments.view'],
                    ['href' => '/admin/payments', 'label' => '缴费', 'active' => request()->is('admin/payments'), 'perm' => 'payments.create'],
                ],
            ],
            ['href' => '/admin/arrears', 'label' => '欠费查询', 'active' => request()->is('admin/arrears'), 'icon' => 'clipboard', 'perm' => 'arrears.view'],
            [
                'label' => '系统管理',
                'icon' => 'users',
                'open' => request()->is('admin/accounts', 'admin/roles'),
                'children' => [
                    ['href' => '/admin/accounts', 'label' => '账户管理', 'active' => request()->is('admin/accounts'), 'super' => true],
                    ['href' => '/admin/roles', 'label' => '角色权限', 'active' => request()->is('admin/roles'), 'super' => true],
                ],
            ],
            ['href' => '/admin/operation-logs', 'label' => '操作日志', 'active' => request()->is('admin/operation-logs'), 'icon' => 'scroll', 'perm' => 'logs.view'],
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
                    @if (! empty($item['children']))
                        <details class="fi-nav-group hidden" data-nav-group @if ($item['open']) open @endif>
                            <summary class="fi-sidebar-item">
                                @include('admin.partials.nav-icon', ['icon' => $item['icon']])
                                {{ $item['label'] }}
                                <svg class="fi-nav-chevron" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5.22 7.22a.75.75 0 0 1 1.06 0L10 10.94l3.72-3.72a.75.75 0 1 1 1.06 1.06l-4.25 4.25a.75.75 0 0 1-1.06 0L5.22 8.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd"/></svg>
                            </summary>
                            <div class="fi-nav-children">
                                @foreach ($item['children'] as $child)
                                    <a href="{{ $child['href'] }}" @class(['fi-nav-sub', 'active' => $child['active'], 'hidden' => ! empty($child['perm']) || ! empty($child['super'])]) @if ($child['active']) aria-current="page" @endif @if (! empty($child['perm'])) data-perm="{{ $child['perm'] }}" @endif @if (! empty($child['super'])) data-super-only @endif>{{ $child['label'] }}</a>
                                @endforeach
                            </div>
                        </details>
                    @else
                        <a href="{{ $item['href'] }}" @class(['fi-sidebar-item', 'active' => $item['active'], 'hidden' => ! empty($item['perm']) || ! empty($item['super'])]) @if ($item['active']) aria-current="page" @endif @if (! empty($item['perm'])) data-perm="{{ $item['perm'] }}" @endif @if (! empty($item['super'])) data-super-only @endif>
                            @include('admin.partials.nav-icon', ['icon' => $item['icon']])
                            {{ $item['label'] }}
                        </a>
                    @endif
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
    <script src="/admin.js?v={{ filemtime(public_path('admin.js')) }}"></script>
    <script src="/admin-pages.js?v={{ filemtime(public_path('admin-pages.js')) }}"></script>
@endsection
