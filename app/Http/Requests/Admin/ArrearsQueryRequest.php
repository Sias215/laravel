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
            'building_id' => ['nullable', 'integer', 'exists:buildings,id'],
            'type' => ['nullable', 'string', Rule::in([
                FeeStandard::TYPE_HOUSE,
                FeeStandard::TYPE_VEHICLE,
                FeeStandard::TYPE_STOREFRONT,
                'utility',
            ])],
            'unpaid_only' => ['sometimes', 'boolean'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ];
    }

    /**
     * 未传 unpaid_only 时，默认只看有效期已过或未设置的对象。
     *
     * @return array{building_id: int|null, type: string|null, unpaid_only: bool}
     */
    public function filters(): array
    {
        return [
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
            'building_id.exists' => '楼栋不存在',
            'type.in' => '类型只能是房屋、车辆、门面房或水电费',
            'unpaid_only.boolean' => '仅显示未缴费只能是是或否',
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(ApiResponse::error($validator->errors()->first()));
    }
}
