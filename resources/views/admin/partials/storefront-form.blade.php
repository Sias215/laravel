<form id="{{ $formId }}" class="grid gap-6 p-6 sm:grid-cols-2">
    @if (($mode ?? 'create') === 'edit')
        <input type="hidden" name="id">
    @endif
    <label class="fi-label">序号<input class="fi-input" name="serial_no" type="number" min="1" step="1" placeholder="1"></label>
    <label class="fi-label">门牌号<input class="fi-input" name="door_no" required maxlength="50" placeholder="4-01"></label>
    <label class="fi-label">店铺名称<input class="fi-input" name="shop_name" maxlength="100" placeholder="未租出可留空"></label>
    <label class="fi-label">房屋面积<input class="fi-input" name="area" type="number" min="0" step="0.01" placeholder="平方米"></label>
    <label class="fi-label">联系人<input class="fi-input" name="contact_name" maxlength="100"></label>
    <label class="fi-label">电话<input class="fi-input" name="phone" maxlength="30"></label>
    <label class="fi-label">交费期限<input class="fi-input" name="paid_until" type="date"></label>
    <label class="fi-label">备注<input class="fi-input" name="remark" maxlength="255"></label>
    <div class="flex flex-wrap gap-3 sm:col-span-2">
        <button class="fi-btn fi-btn-primary" id="{{ $submitId }}" type="submit">{{ $submitLabel }}</button>
        {{ $extra ?? '' }}
    </div>
</form>
