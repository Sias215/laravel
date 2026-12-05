<form id="{{ $formId }}" class="grid gap-6 p-6 sm:grid-cols-2">
    @if (($mode ?? 'create') === 'edit')
        <input type="hidden" name="id">
    @endif
    <label class="fi-label">名称<input class="fi-input" name="name" required maxlength="50"></label>
    <label class="fi-label">楼宇代码<input class="fi-input" name="code" maxlength="50" placeholder="xh-1"></label>
    <label class="fi-label">总层数<input class="fi-input" name="total_floors" type="number" min="1" max="200" required></label>
    <label class="fi-label">状态
        <select class="fi-input" name="status"><option value="1">启用</option><option value="0">停用</option></select>
    </label>
    <label class="fi-label sm:col-span-2">备注<input class="fi-input" name="remark" maxlength="255"></label>
    <div class="flex flex-wrap gap-3 sm:col-span-2">
        <button class="fi-btn fi-btn-primary" id="{{ $submitId }}" type="submit">{{ $submitLabel }}</button>
        {{ $extra ?? '' }}
    </div>
</form>
