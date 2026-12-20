<form id="{{ $formId }}" class="grid gap-6 p-6 sm:grid-cols-2">
    @if (($mode ?? 'create') === 'edit')
        <input type="hidden" name="id">
    @endif
    <label class="fi-label sm:col-span-2">楼栋
        <select class="fi-input" name="building_id" data-building-options data-placeholder="请选择楼栋" required></select>
    </label>
    <label class="fi-label">管理区<input class="fi-input" name="community_code" maxlength="20" placeholder="xh"></label>
    <label class="fi-label">房间代码<input class="fi-input" name="room_code" maxlength="30" placeholder="1-1-101"></label>
    <label class="fi-label">单元<input class="fi-input" name="unit" required maxlength="20" placeholder="1"></label>
    <label class="fi-label">楼层<input class="fi-input" name="floor" type="number" min="1" required></label>
    <label class="fi-label">房号<input class="fi-input" name="room_number" required maxlength="20"></label>
    <label class="fi-label">建筑面积<input class="fi-input" name="area" type="number" min="0" step="0.01" required></label>
    <label class="fi-label">客户名称<input class="fi-input" name="owner_name" maxlength="255" placeholder="多个用英文逗号分隔"></label>
    <label class="fi-label">联系方式<input class="fi-input" name="owner_phone" maxlength="255" placeholder="多个用英文逗号分隔"></label>
    <label class="fi-label">入伙日期<input class="fi-input" name="move_in_date" type="date"></label>
    <label class="fi-label">有效期<input class="fi-input" name="valid_until" type="date"></label>
    <label class="fi-label">电表底数<input class="fi-input" name="electric_meter" type="number" min="0" step="0.01"></label>
    <label class="fi-label">水表底数<input class="fi-input" name="water_meter" type="number" min="0" step="0.01"></label>
    <label class="fi-label">今年最近电表数<input class="fi-input" name="latest_electric_meter" type="number" min="0" step="0.01"></label>
    <label class="fi-label">今年最近水表数<input class="fi-input" name="latest_water_meter" type="number" min="0" step="0.01"></label>
    <label class="fi-label">户型<input class="fi-input" name="house_type" maxlength="30" placeholder="两室一厅"></label>
    <label class="fi-label">储藏室号<input class="fi-input" name="storage_room_no" maxlength="50"></label>
    <label class="fi-label">车位号<input class="fi-input" name="parking_space_no" maxlength="50"></label>
    <label class="fi-label">状态
        <select class="fi-input" name="status"><option value="1">启用</option><option value="0">停用</option></select>
    </label>
    <div class="flex flex-wrap gap-3 sm:col-span-2">
        <button class="fi-btn fi-btn-primary" id="{{ $submitId }}" type="submit">{{ $submitLabel }}</button>
        {{ $extra ?? '' }}
    </div>
</form>
