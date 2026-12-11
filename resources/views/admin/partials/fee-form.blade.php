<form id="{{ $formId }}" class="grid gap-6 p-6 sm:grid-cols-2">
    @if (($mode ?? 'create') === 'edit')
        <input type="hidden" name="id">
    @endif
    <input type="hidden" name="charge_method" value="area">
    <label class="fi-label">名称<input class="fi-input" name="name" required maxlength="50"></label>
    <label class="fi-label">关联对象
        <select class="fi-input" name="type">
            <option value="house">房屋</option>
            <option value="storefront">门面房</option>
            <option value="vehicle">车辆</option>
        </select>
    </label>
    <label class="fi-label" data-unit-price>单价（元/平方米）<input class="fi-input" name="unit_price" type="number" min="0" step="0.01"></label>
    <label class="fi-label" data-fixed-amount hidden>每月金额<input class="fi-input" name="fixed_amount" type="number" min="0" step="0.01"></label>
    <label class="fi-label">状态
        <select class="fi-input" name="status"><option value="1">启用</option><option value="0">停用</option></select>
    </label>
    <p class="text-sm leading-6 text-gray-500 sm:col-span-2">房屋和门面房按面积乘单价计算，车辆按每月固定金额计算。待缴费由房屋、车位、门面房的有效期决定。</p>
    <div class="flex flex-wrap gap-3 sm:col-span-2">
        <button class="fi-btn fi-btn-primary" id="{{ $submitId }}" type="submit">{{ $submitLabel }}</button>
        {{ $extra ?? '' }}
    </div>
</form>
