<?php

namespace App\Http\Requests\Admin;

use App\Models\FeeStandard;
use App\Support\ApiResponse;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

class FeeStandardRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * 未使用的金额字段清空，避免两种计费金额同时入库。
     */
    protected function prepareForValidation(): void
    {
        $chargeMethod = $this->input('charge_method');

        if ($chargeMethod === FeeStandard::CHARGE_FIXED) {
            $this->merge(['unit_price' => null]);
        }

        if (in_array($chargeMethod, [FeeStandard::CHARGE_AREA, FeeStandard::CHARGE_QUANTITY], true)) {
            $this->merge(['fixed_amount' => null]);
        }

        if (! $this->exists('cycle')) {
            $this->merge(['cycle' => FeeStandard::CYCLE_MONTH]);
        }

        if (! $this->exists('is_default')) {
            $this->merge(['is_default' => false]);
        }

        if (! $this->exists('status')) {
            $this->merge(['status' => 1]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $feeStandard = $this->route('fee_standard');

        return [
            'name' => [
                'required',
                'string',
                'max:50',
                Rule::unique('fee_standards', 'name')->ignore($feeStandard?->id),
            ],
            'type' => ['required', 'string', Rule::in([
                FeeStandard::TYPE_PROPERTY,
                FeeStandard::TYPE_GARBAGE,
                FeeStandard::TYPE_PARKING,
                FeeStandard::TYPE_OTHER,
            ])],
            'charge_method' => ['required', 'string', Rule::in([
                FeeStandard::CHARGE_AREA,
                FeeStandard::CHARGE_FIXED,
                FeeStandard::CHARGE_QUANTITY,
            ])],
            'unit_price' => [
                'nullable',
                'numeric',
                'min:0',
                'max:99999999.99',
                Rule::requiredIf(fn () => in_array($this->input('charge_method'), [
                    FeeStandard::CHARGE_AREA,
                    FeeStandard::CHARGE_QUANTITY,
                ], true)),
            ],
            'fixed_amount' => [
                'nullable',
                'numeric',
                'min:0',
                'max:99999999.99',
                Rule::requiredIf(fn () => $this->input('charge_method') === FeeStandard::CHARGE_FIXED),
            ],
            'cycle' => ['required', 'string', Rule::in([FeeStandard::CYCLE_MONTH])],
            'effective_date' => ['required', 'date'],
            'expire_date' => ['nullable', 'date', 'after_or_equal:effective_date'],
            'is_default' => ['required', 'boolean'],
            'status' => ['required', 'integer', Rule::in([0, 1])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => '请输入费用名称',
            'name.unique' => '费用名称已存在',
            'name.max' => '费用名称不能超过 50 个字符',
            'type.required' => '请选择费用类型',
            'type.in' => '费用类型不正确',
            'charge_method.required' => '请选择计费方式',
            'charge_method.in' => '计费方式不正确',
            'unit_price.required' => '请输入单价',
            'unit_price.numeric' => '单价必须是数字',
            'unit_price.min' => '单价不能小于 0',
            'fixed_amount.required' => '请输入固定金额',
            'fixed_amount.numeric' => '固定金额必须是数字',
            'fixed_amount.min' => '固定金额不能小于 0',
            'cycle.in' => '收费周期目前只支持 month',
            'effective_date.required' => '请选择生效日期',
            'effective_date.date' => '生效日期格式不正确',
            'expire_date.date' => '失效日期格式不正确',
            'expire_date.after_or_equal' => '失效日期不能早于生效日期',
            'is_default.boolean' => '是否参与全年生成只能是是或否',
            'status.in' => '状态只能是 1 或 0',
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(ApiResponse::error($validator->errors()->first()));
    }
}
