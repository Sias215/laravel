<?php

namespace App\Http\Controllers\Admin;

use App\Exports\VehicleImportTemplateExport;
use App\Models\Vehicle;
use App\Services\VehicleImporter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class VehicleController extends AdminController
{
    public function index(Request $request): JsonResponse
    {
        $query = Vehicle::query();

        foreach (['code', 'owner_name', 'phone'] as $field) {
            if ($request->filled($field)) {
                $value = trim((string) $request->input($field));
                $query->where($field, 'like', '%'.$this->escapeLike($value).'%');
            }
        }

        $paginator = $query->orderBy('code')->paginate($this->perPage($request));

        return response()->json([
            'data' => $this->pageData($paginator),
        ]);
    }

    public function template(): BinaryFileResponse
    {
        return Excel::download(new VehicleImportTemplateExport, '车辆信息导入模板.xlsx');
    }

    public function import(Request $request, VehicleImporter $importer): JsonResponse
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

        $vehicle = Vehicle::query()->create($this->attributes($validator->validated()));

        return response()->json([
            'message' => '创建成功',
            'data' => $vehicle,
        ], 201);
    }

    public function show(Vehicle $vehicle): JsonResponse
    {
        return response()->json([
            'data' => $vehicle,
        ]);
    }

    public function update(Request $request, Vehicle $vehicle): JsonResponse
    {
        $this->blankToNull($request);
        $validator = Validator::make($request->all(), $this->rules($vehicle), $this->messages());

        if ($validator->fails()) {
            return $this->invalid($validator->errors()->first());
        }

        $vehicle->update($this->attributes($validator->validated()));

        return response()->json([
            'message' => '更新成功',
            'data' => $vehicle,
        ]);
    }

    public function destroy(Vehicle $vehicle): JsonResponse
    {
        $vehicle->delete();

        return response()->json([
            'message' => '已删除',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function rules(?Vehicle $vehicle = null): array
    {
        return [
            'code' => [
                'required',
                'string',
                'max:20',
                Rule::unique('vehicles', 'code')->ignore($vehicle?->id),
            ],
            'owner_name' => ['nullable', 'string', 'max:100'],
            'valid_until' => ['nullable', 'date'],
            'phone' => ['nullable', 'string', 'max:30'],
            'remark' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function messages(): array
    {
        return [
            'code.required' => '请输入编号',
            'code.unique' => '编号已存在',
            'code.max' => '编号不能超过 20 个字符',
            'owner_name.max' => '姓名不能超过 100 个字符',
            'valid_until.date' => '有效期格式不正确',
            'phone.max' => '联系方式不能超过 30 个字符',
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
            'code' => trim((string) $input['code']),
            'owner_name' => $this->nullableString($input['owner_name'] ?? null),
            'valid_until' => $input['valid_until'] ?? null,
            'phone' => $this->nullableString($input['phone'] ?? null),
            'remark' => $this->nullableString($input['remark'] ?? null),
        ];
    }

    private function blankToNull(Request $request): void
    {
        $merged = [];

        foreach (['owner_name', 'valid_until', 'phone', 'remark'] as $key) {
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
