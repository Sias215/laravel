<?php

namespace App\Http\Requests\Admin;

use App\Models\FeeStandard;
use App\Support\ApiResponse;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

class ArrearsQueryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'year' => ['nullable', 'integer', 'min:2000', 'max:2100', 'required_with:month'],
            'month' => ['nullable', 'integer', 'min:1', 'max:12'],
            'building_id' => ['nullable', 'integer', 'exists:buildings,id'],
            'type' => ['nullable', 'string', Rule::in([
                FeeStandard::TYPE_PROPERTY,
                FeeStandard::TYPE_GARBAGE,
                FeeStandard::TYPE_PARKING,
                FeeStandard::TYPE_OTHER,
            ])],
            'unpaid_only' => ['sometimes', 'boolean'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ];
    }

    /**
     * 未传 unpaid_only 时，欠费查询默认只看未缴费账单。
     *
     * @return array{year: int|null, month: int|null, building_id: int|null, type: string|null, unpaid_only: bool}
     */
    public function filters(): array
    {
        return [
            'year' => $this->filled('year') ? $this->integer('year') : null,
            'month' => $this->filled('month') ? $this->integer('month') : null,
            'building_id' => $this->filled('building_id') ? $this->integer('building_id') : null,
            'type' => $this->filled('type') ? (string) $this->input('type') : null,
            'unpaid_only' => $this->exists('unpaid_only') ? $this->boolean('unpaid_only') : true,
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'year.required_with' => '按月份筛选时请同时传入年份',
            'year.integer' => '年份必须是整数',
            'month.integer' => '月份必须是整数',
            'month.min' => '月份必须在 1 到 12 之间',
            'month.max' => '月份必须在 1 到 12 之间',
            'building_id.exists' => '楼栋不存在',
            'type.in' => '费用类型不正确',
            'unpaid_only.boolean' => '仅显示未缴费只能是是或否',
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(ApiResponse::error($validator->errors()->first()));
    }
}
