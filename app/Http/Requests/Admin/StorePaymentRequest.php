<?php

namespace App\Http\Requests\Admin;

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
            'bill_ids' => ['required', 'array', 'min:1'],
            'bill_ids.*' => ['integer', 'distinct', 'exists:bills,id'],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:99999999.99'],
            'payment_method' => ['required', 'string', Rule::in(array_keys(Payment::methods()))],
            'remark' => ['nullable', 'string', 'max:255'],
            'period_start' => ['nullable', 'date', 'required_with:period_end'],
            'period_end' => ['nullable', 'date', 'required_with:period_start', 'after_or_equal:period_start'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'bill_ids.required' => '请选择账单',
            'bill_ids.array' => '账单格式不正确',
            'bill_ids.min' => '请选择账单',
            'bill_ids.*.distinct' => '账单不能重复',
            'bill_ids.*.exists' => '账单不存在',
            'amount.required' => '请输入实收金额',
            'amount.numeric' => '实收金额必须是数字',
            'amount.min' => '实收金额必须大于 0',
            'payment_method.required' => '请选择支付方式',
            'payment_method.in' => '支付方式不正确',
            'remark.max' => '备注不能超过 255 个字符',
            'period_start.date' => '收费开始日期不正确',
            'period_start.required_with' => '请选择收费开始日期',
            'period_end.date' => '收费结束日期不正确',
            'period_end.required_with' => '请选择收费结束日期',
            'period_end.after_or_equal' => '收费结束不能早于收费开始',
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(ApiResponse::error($validator->errors()->first()));
    }
}
