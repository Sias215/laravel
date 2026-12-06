<?php

namespace App\Http\Controllers\Admin;

use App\Exports\StorefrontImportTemplateExport;
use App\Models\Storefront;
use App\Services\StorefrontImporter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class StorefrontController extends AdminController
{
    public function index(Request $request): JsonResponse
    {
        $query = Storefront::query();

        foreach (['door_no', 'shop_name', 'contact_name', 'phone'] as $field) {
            if ($request->filled($field)) {
                $value = trim((string) $request->input($field));
                $query->where($field, 'like', '%'.$this->escapeLike($value).'%');
            }
        }

        $paginator = $query
            ->orderByRaw('CASE WHEN serial_no IS NULL THEN 1 ELSE 0 END')
            ->orderBy('serial_no')
            ->orderBy('door_no')
            ->paginate($this->perPage($request));

        return response()->json([
            'data' => $this->pageData($paginator),
        ]);
    }

    public function template(): BinaryFileResponse
    {
        return Excel::download(new StorefrontImportTemplateExport, '门面房导入模板.xlsx');
    }

    public function import(Request $request, StorefrontImporter $importer): JsonResponse
    {
        $file = $request->file('file');
        $extension = strtolower((string) $file?->getClientOriginalExtension());

        $validator = Validator::make($request->all(), [
            'file' => ['required', 'file', 'max:10240'],
        ], [
            'file.required' => '请选择 Excel 文件',
            'file.file' => '请选择 Excel 文件',
            'file.max' => '文件不能超过 10MB',
        ]);

        if ($validator->fails()) {
            return $this->invalid($validator->errors()->first());
        }

        if (! in_array($extension, ['xls', 'xlsx'], true)) {
            return $this->invalid('只支持 xls 或 xlsx 文件');
        }

        try {
            $result = $importer->import($file);
        } catch (\InvalidArgumentException $exception) {
            return $this->invalid($exception->getMessage());
        }

        return response()->json([
            'message' => '导入完成',
            'data' => $result,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $this->blankToNull($request);
        $validator = Validator::make($request->all(), $this->rules(), $this->messages());

        if ($validator->fails()) {
            return $this->invalid($validator->errors()->first());
        }

        $storefront = Storefront::query()->create($this->attributes($validator->validated()));

        return response()->json([
            'message' => '创建成功',
            'data' => $storefront,
        ], 201);
    }

    public function show(Storefront $storefront): JsonResponse
    {
        return response()->json([
            'data' => $storefront,
        ]);
    }

    public function update(Request $request, Storefront $storefront): JsonResponse
    {
        $this->blankToNull($request);
        $validator = Validator::make($request->all(), $this->rules($storefront), $this->messages());

        if ($validator->fails()) {
            return $this->invalid($validator->errors()->first());
        }

        $storefront->update($this->attributes($validator->validated()));

        return response()->json([
            'message' => '更新成功',
            'data' => $storefront,
        ]);
    }

    public function destroy(Storefront $storefront): JsonResponse
    {
        $storefront->delete();

        return response()->json([
            'message' => '已删除',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function rules(?Storefront $storefront = null): array
    {
        return [
            'serial_no' => ['nullable', 'integer', 'min:1', 'max:999999'],
            'door_no' => [
                'required',
                'string',
                'max:50',
                Rule::unique('storefronts', 'door_no')->ignore($storefront?->id),
            ],
            'shop_name' => ['nullable', 'string', 'max:100'],
            'area' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'contact_name' => ['nullable', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:30'],
            'paid_until' => ['nullable', 'date'],
            'remark' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function messages(): array
    {
        return [
            'serial_no.integer' => '序号必须是正整数',
            'serial_no.min' => '序号必须是正整数',
            'serial_no.max' => '序号必须是正整数',
            'door_no.required' => '请输入门牌号',
            'door_no.unique' => '门牌号已存在',
            'door_no.max' => '门牌号不能超过 50 个字符',
            'shop_name.max' => '店铺名称不能超过 100 个字符',
            'area.numeric' => '房屋面积必须是数字',
            'area.min' => '房屋面积不能小于 0',
            'area.max' => '房屋面积过大',
            'contact_name.max' => '联系人不能超过 100 个字符',
            'phone.max' => '电话不能超过 30 个字符',
            'paid_until.date' => '交费期限格式不正确',
            'remark.max' => '备注不能超过 255 个字符',
        ];
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    private function attributes(array $input): array
    {
        return [
            'serial_no' => $input['serial_no'] ?? null,
            'door_no' => trim((string) $input['door_no']),
            'shop_name' => $this->nullableString($input['shop_name'] ?? null),
            'area' => array_key_exists('area', $input) && $input['area'] !== null ? round((float) $input['area'], 2) : null,
            'contact_name' => $this->nullableString($input['contact_name'] ?? null),
            'phone' => $this->nullableString($input['phone'] ?? null),
            'paid_until' => $input['paid_until'] ?? null,
            'remark' => $this->nullableString($input['remark'] ?? null),
        ];
    }

    private function blankToNull(Request $request): void
    {
        $merged = [];

        foreach (['serial_no', 'shop_name', 'area', 'contact_name', 'phone', 'paid_until', 'remark'] as $key) {
            if ($request->input($key) === '') {
                $merged[$key] = null;
            }
        }

        if ($merged !== []) {
            $request->merge($merged);
        }
    }

    private function nullableString(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    private function invalid(string $message): JsonResponse
    {
        return response()->json([
            'message' => $message,
        ], 422);
    }

    private function escapeLike(string $value): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value);
    }
}
