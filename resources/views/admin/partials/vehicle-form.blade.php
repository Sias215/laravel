<form id="{{ $formId }}" class="grid gap-6 p-6 sm:grid-cols-2">
    @if (($mode ?? 'create') === 'edit')
        <input type="hidden" name="id">
    @endif
    <label class="fi-label">编号<input class="fi-input" name="code" required maxlength="20" placeholder="A-001"></label>
    <label class="fi-label">姓名<input class="fi-input" name="owner_name" maxlength="100" placeholder="1-2-1701姓名"></label>
    <label class="fi-label">有效期<input class="fi-input" name="valid_until" type="date"></label>
    <label class="fi-label">联系方式<input class="fi-input" name="phone" maxlength="30"></label>
    <label class="fi-label sm:col-span-2">备注<input class="fi-input" name="remark" maxlength="255"></label>
    <div class="flex flex-wrap gap-3 sm:col-span-2">
        <button class="fi-btn fi-btn-primary" id="{{ $submitId }}" type="submit">{{ $submitLabel }}</button>
        {{ $extra ?? '' }}
    </div>
</form>
