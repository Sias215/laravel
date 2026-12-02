<?php

namespace App\Http\Controllers\Admin;

use App\Models\Building;
use App\Models\House;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class HouseController extends AdminController
{
    public function index(Request $request): JsonResponse
    {
        $query = House::query()->with('building:id,name,total_floors,status');

        if ($request->filled('building_id')) {
            $query->where('building_id', (int) $request->input('building_id'));
        }

        if ($request->filled('building')) {
            $name = trim((string) $request->input('building'));
            $query->whereHas('building', function ($builder) use ($name) {
                $builder->where('name', 'like', '%'.$this->escapeLike($name).'%');
            });
        }

        if ($request->filled('room_number')) {
            $roomNumber = trim((string) $request->input('room_number'));
            $query->where('room_number', 'like', '%'.$this->escapeLike($roomNumber).'%');
        }

        if ($request->filled('owner_name')) {
            $ownerName = trim((string) $request->input('owner_name'));
            $query->where('owner_name', 'like', '%'.$this->escapeLike($ownerName).'%');
        }

        $paginator = $query->orderByDesc('id')->paginate($this->perPage($request));

        return response()->json([
            'data' => $this->pageData($paginator),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), $this->rules($request), $this->messages());

        if ($validator->fails()) {
            return $this->invalid($validator->errors()->first());
        }

        $house = House::query()->create($this->attributes($validator->validated()));
        $house->load('building:id,name,total_floors,status');

        return response()->json([
            'message' => '创建成功',
            'data' => $house,
        ], 201);
    }

    public function show(House $house): JsonResponse
    {
        $house->load('building:id,name,total_floors,status');

        return response()->json([
            'data' => $house,
        ]);
    }

    public function update(Request $request, House $house): JsonResponse
    {
        $validator = Validator::make($request->all(), $this->rules($request, $house), $this->messages());

        if ($validator->fails()) {
            return $this->invalid($validator->errors()->first());
        }

        $house->update($this->attributes($validator->validated()));
        $house->load('building:id,name,total_floors,status');

        return response()->json([
            'message' => '更新成功',
            'data' => $house,
        ]);
    }

    public function destroy(House $house): JsonResponse
    {
        $house->delete();

        return response()->json([
            'message' => '已删除',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function rules(Request $request, ?House $house = null): array
    {
        $buildingId = (int) $request->input('building_id');
        $unit = trim((string) $request->input('unit'));

        return [
            'building_id' => ['required', 'integer', 'exists:buildings,id'],
            'unit' => ['required', 'string', 'max:20'],
            'floor' => [
                'required',
                'integer',
                'min:1',
                'max:200',
                function (string $attribute, mixed $value, \Closure $fail) use ($buildingId): void {
                    $totalFloors = Building::query()->whereKey($buildingId)->value('total_floors');

                    if ($totalFloors !== null && (int) $value > (int) $totalFloors) {
                        $fail('楼层不能超过楼栋总层数');
                    }
                },
            ],
            'room_number' => [
                'required',
                'string',
                'max:20',
                Rule::unique('houses', 'room_number')
                    ->where(fn ($query) => $query->where('building_id', $buildingId)->where('unit', $unit))
                    ->ignore($house?->id),
            ],
            'area' => ['required', 'numeric', 'min:0', 'max:999999.99'],
            'owner_name' => ['nullable', 'string', 'max:50'],
            'owner_phone' => ['nullable', 'string', 'max:20'],
            'house_type' => ['required', 'string', 'max:30'],
            'status' => ['sometimes', 'integer', Rule::in([0, 1])],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function messages(): array
    {
        return [
            'building_id.required' => '请选择楼栋',
            'building_id.exists' => '楼栋不存在',
            'unit.required' => '请输入单元',
            'unit.max' => '单元不能超过 20 个字符',
            'floor.required' => '请输入楼层',
            'floor.integer' => '楼层必须是整数',
            'floor.min' => '楼层至少为 1',
            'room_number.required' => '请输入房号',
            'room_number.unique' => '该房号已存在',
            'room_number.max' => '房号不能超过 20 个字符',
            'area.required' => '请输入建筑面积',
            'area.numeric' => '建筑面积必须是数字',
            'area.min' => '建筑面积不能小于 0',
            'house_type.required' => '请输入户型',
            'house_type.max' => '户型不能超过 30 个字符',
            'owner_name.max' => '业主姓名不能超过 50 个字符',
            'owner_phone.max' => '业主电话不能超过 20 个字符',
            'status.in' => '状态只能是 1 或 0',
        ];
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    private function attributes(array $input): array
    {
        return [
            'building_id' => (int) $input['building_id'],
            'unit' => trim((string) $input['unit']),
            'floor' => (int) $input['floor'],
            'room_number' => trim((string) $input['room_number']),
            'area' => $input['area'],
            'owner_name' => $this->nullableString($input['owner_name'] ?? null),
            'owner_phone' => $this->nullableString($input['owner_phone'] ?? null),
            'house_type' => trim((string) $input['house_type']),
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

    private function escapeLike(string $value): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value);
    }
}
