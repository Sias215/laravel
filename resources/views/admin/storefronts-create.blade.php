@extends('admin.app')

@section('title', '新增门面房')
@section('page', 'storefrontCreate')

@section('content')
    <header class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-bold tracking-tight text-gray-950">新增门面房</h1>
        <a class="fi-btn fi-btn-gray" href="/admin/storefronts">返回列表</a>
    </header>
    <div class="fi-notice-ok" id="notice" style="display:none"></div>
    <section class="fi-section max-w-3xl">
        <div class="fi-section-header"><h2>门面房信息</h2></div>
        @include('admin.partials.storefront-form', [
            'formId' => 'storefront-form',
            'mode' => 'create',
            'submitId' => 'storefront-submit',
            'submitLabel' => '保存',
        ])
    </section>
@endsection
