<form id="{{ $formId }}" class="grid gap-6 p-6 sm:grid-cols-2">
    @if (($mode ?? 'create') === 'edit')
        <input type="hidden" name="id">
    @endif
    <label class="fi-label">名称<input class="fi-input" name="name" required maxlength="50"></label>
    <label class="fi-label">类型
        <select class="fi-input" name="type">
            <option value="property">物业费</option>
            <option value="garbage">垃圾费</option>
            <option value="parking">停车费</option>
            <option value="other">其他</option>
        </select>
    </label>
    <label class="fi-label">计费方式
        <select class="fi-input" name="charge_method">
            <option value="area">按面积</option>
            <option value="fixed">固定金额</option>
            <option value="quantity">按数量</option>
        </select>
    </label>
    <label class="fi-label">状态
        <select class="fi-input" name="status"><option value="1">启用</option><option value="0">停用</option></select>
    </label>
    <label class="fi-label" data-unit-price>单价<input class="fi-input" name="unit_price" type="number" min="0" step="0.01"></label>
    <label class="fi-label" data-fixed-amount hidden>固定金额<input class="fi-input" name="fixed_amount" type="number" min="0" step="0.01"></label>
    <label class="fi-label">生效日期<input class="fi-input" name="effective_date" type="date" required></label>
    <label class="fi-label">失效日期<input class="fi-input" name="expire_date" type="date"></label>
    <label class="fi-check sm:col-span-2"><input name="is_default" type="checkbox"> 参与全年生成</label>
    <div class="flex flex-wrap gap-3 sm:col-span-2">
        <button class="fi-btn fi-btn-primary" id="{{ $submitId }}" type="submit">{{ $submitLabel }}</button>
        {{ $extra ?? '' }}
    </div>
</form>
