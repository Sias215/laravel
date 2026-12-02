<?php

namespace App\Http\Requests\Admin;

use App\Support\ApiResponse;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class GenerateYearBillsRequest extends FormRequest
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
            'year' => ['required', 'integer', 'min:2000', 'max:2100'],
            'fee_standard_ids' => ['required', 'array', 'min:1'],
            'fee_standard_ids.*' => ['integer', 'distinct', 'exists:fee_standards,id'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'year.required' => '请输入年份',
            'year.integer' => '年份必须是整数',
            'year.min' => '年份不能早于 2000',
            'year.max' => '年份不能晚于 2100',
            'fee_standard_ids.required' => '请选择收费标准',
            'fee_standard_ids.array' => '收费标准格式不正确',
            'fee_standard_ids.min' => '请选择收费标准',
            'fee_standard_ids.*.integer' => '收费标准不正确',
            'fee_standard_ids.*.distinct' => '收费标准不能重复',
            'fee_standard_ids.*.exists' => '收费标准不存在',
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(ApiResponse::error($validator->errors()->first()));
    }
}
