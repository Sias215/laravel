<?php

namespace App\Http\Controllers\Admin;

use App\Models\Building;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class BuildingController extends AdminController
{
    public function index(Request $request): JsonResponse
    {
        $query = Building::query();

        if ($request->filled('keyword')) {
            $keyword = trim((string) $request->input('keyword'));
            $query->where('name', 'like', '%'.$this->escapeLike($keyword).'%');
        }

        if ($request->filled('status')) {
            $query->where('status', (int) $request->input('status'));
        }

        $paginator = $query
            ->orderByRaw("CASE WHEN code IS NULL OR code = '' THEN 1 ELSE 0 END")
            ->orderByRaw($this->integerCast('code'))
            ->orderBy('code')
            ->orderBy('id')
            ->paginate($this->perPage($request));

        return response()->json([
            'data' => $this->pageData($paginator),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), $this->rules(), $this->messages());

        if ($validator->fails()) {
            return $this->invalid($validator->errors()->first());
        }

        $building = Building::query()->create($this->attributes($validator->validated()));

        return response()->json([
            'message' => '创建成功',
            'data' => $building,
        ], 201);
    }

    public function show(Building $building): JsonResponse
    {
        return response()->json([
            'data' => $building,
        ]);
    }

    public function update(Request $request, Building $building): JsonResponse
    {
        $validator = Validator::make($request->all(), $this->rules($building), $this->messages());

        if ($validator->fails()) {
            return $this->invalid($validator->errors()->first());
        }

        $attributes = $this->attributes($validator->validated(), $building);
        $highestFloor = (int) $building->houses()->max('floor');

        if ($highestFloor > (int) $attributes['total_floors']) {
            return $this->invalid('总层数不能小于已有房屋的楼层');
        }

        $building->update($attributes);

        return response()->json([
            'message' => '更新成功',
            'data' => $building->refresh(),
        ]);
    }

    public function destroy(Building $building): JsonResponse
    {
        if ($building->houses()->exists()) {
            return $this->invalid('该楼栋下还有房屋，不能删除');
        }

        $building->delete();

        return response()->json([
            'message' => '已删除',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function rules(?Building $building = null): array
    {
        return [
            'name' => [
                'required',
                'string',
                'max:50',
                Rule::unique('buildings', 'name')->ignore($building?->id),
            ],
            'code' => [
                'nullable',
                'string',
                'max:50',
                Rule::unique('buildings', 'code')->ignore($building?->id),
            ],
            'total_floors' => ['required', 'integer', 'min:1', 'max:200'],
            'remark' => ['nullable', 'string', 'max:255'],
            'status' => ['sometimes', 'integer', Rule::in([0, 1])],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function messages(): array
    {
        return [
            'name.required' => '请输入楼栋名称',
            'name.unique' => '楼栋名称已存在',
            'name.max' => '楼栋名称不能超过 50 个字符',
            'code.unique' => '楼宇代码已存在',
            'code.max' => '楼宇代码不能超过 50 个字符',
            'total_floors.required' => '请输入总层数',
            'total_floors.integer' => '总层数必须是整数',
            'total_floors.min' => '总层数至少为 1',
            'total_floors.max' => '总层数不能超过 200',
            'remark.max' => '备注不能超过 255 个字符',
            'status.in' => '状态只能是 1 或 0',
        ];
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    private function attributes(array $input, ?Building $building = null): array
    {
        return [
            'name' => trim((string) $input['name']),
            'code' => array_key_exists('code', $input) ? $this->nullableString($input['code']) : $building?->code,
            'total_floors' => (int) $input['total_floors'],
            'remark' => isset($input['remark']) ? trim((string) $input['remark']) : null,
            'status' => array_key_exists('status', $input) ? (int) $input['status'] : 1,
        ];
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

    private function integerCast(string $column): string
    {
        $type = DB::connection()->getDriverName() === 'sqlite' ? 'INTEGER' : 'SIGNED';

        return 'CAST('.$column.' AS '.$type.')';
    }

    private function escapeLike(string $value): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value);
    }
}
