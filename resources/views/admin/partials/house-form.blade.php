<form id="{{ $formId }}" class="grid gap-6 p-6 sm:grid-cols-2">
    @if (($mode ?? 'create') === 'edit')
        <input type="hidden" name="id">
    @endif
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
    <div class="flex flex-wrap gap-3 sm:col-span-2">
        <button class="fi-btn fi-btn-primary" id="{{ $submitId }}" type="submit">{{ $submitLabel }}</button>
        {{ $extra ?? '' }}
    </div>
</form>
