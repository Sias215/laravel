<?php

namespace App\Http\Requests\Admin;

use App\Models\FeeStandard;
use App\Models\Payment;
use App\Support\ApiResponse;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

class StorePaymentRequest extends FormRequest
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
            'type' => ['required', 'string', Rule::in([
                FeeStandard::TYPE_HOUSE,
                FeeStandard::TYPE_VEHICLE,
                FeeStandard::TYPE_STOREFRONT,
            ])],
            'subject_id' => ['required', 'integer', 'min:1'],
            'fee_standard_id' => ['required', 'integer', 'min:1'],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:99999999.99'],
            'payable_amount' => ['nullable', 'numeric', 'min:0.01', 'max:99999999.99'],
            'payment_method' => ['required', 'string', Rule::in(array_keys(Payment::methods()))],
            'remark' => ['nullable', 'string', 'max:255'],
            'period_start' => ['required', 'date'],
            'period_end' => ['required', 'date', 'after_or_equal:period_start'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'type.required' => '请选择类型',
            'type.in' => '类型只能是房屋、车辆或门面房',
            'subject_id.required' => '请选择缴费对象',
            'subject_id.integer' => '缴费对象不正确',
            'fee_standard_id.required' => '请选择收费标准',
            'fee_standard_id.integer' => '收费标准不正确',
            'amount.required' => '请输入实收金额',
            'amount.numeric' => '实收金额必须是数字',
            'amount.min' => '实收金额必须大于 0',
            'payable_amount.numeric' => '应收金额必须是数字',
            'payable_amount.min' => '应收金额必须大于 0',
            'payment_method.required' => '请选择支付方式',
            'payment_method.in' => '支付方式不正确',
            'remark.max' => '备注不能超过 255 个字符',
            'period_start.required' => '请选择收费开始日期',
            'period_start.date' => '收费开始日期不正确',
            'period_end.required' => '请选择收费结束日期',
            'period_end.date' => '收费结束日期不正确',
            'period_end.after_or_equal' => '收费结束不能早于收费开始',
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(ApiResponse::error($validator->errors()->first()));
    }
};
