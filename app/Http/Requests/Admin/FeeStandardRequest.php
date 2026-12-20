<?php

namespace App\Http\Requests\Admin;

use App\Models\FeeStandard;
use App\Support\ApiResponse;
use App\Support\ChargeRule;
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
     * 未传计费方式时，按关联对象的默认规则。车辆只有固定金额，门面房只有按面积。
     */
    protected function prepareForValidation(): void
    {
        $type = (string) $this->input('type');
        $method = (string) $this->input('charge_method', '');

        if ($method === '' || ! ChargeRule::allows($type, $method)) {
            $method = ChargeRule::defaultFor($type);
        }

        $this->merge([
            'charge_method' => $method,
            'unit_price' => ChargeRule::usesFixedAmount($method) ? null : $this->input('unit_price'),
            'fixed_amount' => ChargeRule::usesFixedAmount($method) ? $this->input('fixed_amount') : null,
        ]);

        if (! $this->exists('cycle')) {
            $this->merge(['cycle' => FeeStandard::CYCLE_MONTH]);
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
                FeeStandard::TYPE_HOUSE,
                FeeStandard::TYPE_VEHICLE,
                FeeStandard::TYPE_STOREFRONT,
            ])],
            'charge_method' => ['required', 'string', Rule::in(ChargeRule::methods())],
            'unit_price' => [
                'nullable',
                'numeric',
                'min:0',
                'max:99999999.99',
                Rule::requiredIf(fn () => ! ChargeRule::usesFixedAmount((string) $this->input('charge_method'))),
            ],
            'fixed_amount' => [
                'nullable',
                'numeric',
                'min:0',
                'max:99999999.99',
                Rule::requiredIf(fn () => ChargeRule::usesFixedAmount((string) $this->input('charge_method'))),
            ],
            'cycle' => ['required', 'string', Rule::in([FeeStandard::CYCLE_MONTH])],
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
            'type.required' => '请选择关联对象',
            'type.in' => '关联对象只能是房屋、车辆或门面房',
            'charge_method.required' => '请选择计费方式',
            'charge_method.in' => '计费方式只能是按面积、固定金额、电表差额或水表差额',
            'unit_price.required' => '请输入单价',
            'unit_price.numeric' => '单价必须是数字',
            'unit_price.min' => '单价不能小于 0',
            'fixed_amount.required' => '请输入每月金额',
            'fixed_amount.numeric' => '每月金额必须是数字',
            'fixed_amount.min' => '每月金额不能小于 0',
            'cycle.in' => '收费周期目前只支持按月',
            'status.in' => '状态只能是 1 或 0',
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(ApiResponse::error($validator->errors()->first()));
    }
}
