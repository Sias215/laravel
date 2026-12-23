<?php

namespace App\Http\Controllers\Admin;

use App\Exports\HouseExport;
use App\Exports\HouseImportTemplateExport;
use App\Models\Building;
use App\Models\House;
use App\Services\HouseImporter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class HouseController extends AdminController
{
    public function index(Request $request): JsonResponse
    {
        $paginator = $this->filtered($request)->paginate($this->perPage($request));

        return response()->json([
            'data' => $this->pageData($paginator),
        ]);
    }

    /**
     * 按与列表相同的筛选导出。
     */
    public function export(Request $request): BinaryFileResponse
    {
        $rows = $this->filtered($request)->get()->map(fn (House $house) => [
            $house->community_code ?? '',
            $house->building?->name ?? '',
            $house->unit,
            $house->room_number,
            $house->room_code ?? '',
            $house->owner_name ?? '',
            $house->owner_phone ?? '',
            $house->area,
            $house->storage_room_no ?? '',
            $house->parking_space_no ?? '',
            $house->move_in_date?->toDateString() ?? '',
            $house->valid_until?->toDateString() ?? '',
            $house->electric_meter ?? '',
            $house->water_meter ?? '',
            $house->latest_electric_meter ?? '',
            $house->latest_water_meter ?? '',
            (int) $house->status === 1 ? '启用' : '停用',
        ])->all();

        return Excel::download(new HouseExport($rows), '房屋列表.xlsx');
    }

    public function units(Request $request): JsonResponse
    {
        $query = House::query()->select('unit')->distinct()->orderBy('unit');

        if ($request->filled('building_id')) {
            $query->where('building_id', (int) $request->input('building_id'));
        }

        return response()->json([
            'data' => $query->pluck('unit')->values(),
        ]);
    }

    public function template(): BinaryFileResponse
    {
        return Excel::download(new HouseImportTemplateExport, '房间客户资料导入模板.xlsx');
    }

    public function import(Request $request, HouseImporter $importer): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'file' => ['required', 'file', 'mimes:xls,xlsx', 'max:10240'],
        ], [
            'file.required' => '请选择 Excel 文件',
            'file.file' => '请选择 Excel 文件',
            'file.mimes' => '只支持 xls 或 xlsx 文件',
            'file.max' => '文件不能超过 10MB',
        ]);

        if ($validator->fails()) {
            return $this->invalid($validator->errors()->first());
        }

        try {
            $result = $importer->import($request->file('file'));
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
        $this->blankToNull($request);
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
            'community_code' => ['nullable', 'string', 'max:20'],
            'room_code' => ['nullable', 'string', 'max:30'],
            'owner_name' => ['nullable', 'string', 'max:255'],
            'owner_phone' => ['nullable', 'string', 'max:255'],
            'move_in_date' => ['nullable', 'date'],
            'valid_until' => ['nullable', 'date'],
            'electric_meter' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'water_meter' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'latest_electric_meter' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'latest_water_meter' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'house_type' => ['nullable', 'string', 'max:30'],
            'storage_room_no' => ['nullable', 'string', 'max:50'],
            'parking_space_no' => ['nullable', 'string', 'max:50'],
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
            'house_type.max' => '户型不能超过 30 个字符',
            'storage_room_no.max' => '储藏室号不能超过 50 个字符',
            'parking_space_no.max' => '车位号不能超过 50 个字符',
            'community_code.max' => '管理区不能超过 20 个字符',
            'room_code.max' => '房间代码不能超过 30 个字符',
            'owner_name.max' => '客户名称不能超过 255 个字符',
            'owner_phone.max' => '联系方式不能超过 255 个字符',
            'move_in_date.date' => '入伙日期格式不正确',
            'valid_until.date' => '有效期格式不正确',
            'electric_meter.numeric' => '电表底数必须是数字',
            'electric_meter.min' => '电表底数不能小于 0',
            'water_meter.numeric' => '水表底数必须是数字',
            'water_meter.min' => '水表底数不能小于 0',
            'latest_electric_meter.numeric' => '今年最近电表数必须是数字',
            'latest_electric_meter.min' => '今年最近电表数不能小于 0',
            'latest_water_meter.numeric' => '今年最近水表数必须是数字',
            'latest_water_meter.min' => '今年最近水表数不能小于 0',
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
            'community_code' => $this->nullableString($input['community_code'] ?? null),
            'room_code' => $this->nullableString($input['room_code'] ?? null),
            'unit' => trim((string) $input['unit']),
            'floor' => (int) $input['floor'],
            'room_number' => trim((string) $input['room_number']),
            'area' => $input['area'],
            'owner_name' => $this->nullableString($input['owner_name'] ?? null),
            'owner_phone' => $this->nullableString($input['owner_phone'] ?? null),
            'move_in_date' => $input['move_in_date'] ?? null,
            'valid_until' => $input['valid_until'] ?? null,
            'electric_meter' => $input['electric_meter'] ?? null,
            'water_meter' => $input['water_meter'] ?? null,
            'latest_electric_meter' => $input['latest_electric_meter'] ?? null,
            'latest_water_meter' => $input['latest_water_meter'] ?? null,
            'house_type' => $this->nullableString($input['house_type'] ?? null) ?? '',
            'storage_room_no' => $this->nullableString($input['storage_room_no'] ?? null),
            'parking_space_no' => $this->nullableString($input['parking_space_no'] ?? null),
            'status' => array_key_exists('status', $input) ? (int) $input['status'] : 1,
        ];
    }

    /**
     * @return Builder<House>
     */
    private function filtered(Request $request): Builder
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

        if ($request->filled('unit')) {
            $query->where('unit', trim((string) $request->input('unit')));
        }

        if ($request->filled('room_number')) {
            $roomNumber = trim((string) $request->input('room_number'));
            $query->where('room_number', 'like', '%'.$this->escapeLike($roomNumber).'%');
        }

        if ($request->filled('room_code')) {
            $roomCode = trim((string) $request->input('room_code'));
            $query->where('room_code', 'like', '%'.$this->escapeLike($roomCode).'%');
        }

        if ($request->filled('owner_name')) {
            $ownerName = trim((string) $request->input('owner_name'));
            $query->where('owner_name', 'like', '%'.$this->escapeLike($ownerName).'%');
        }

        if ($request->filled('parking_space_no')) {
            $parking = trim((string) $request->input('parking_space_no'));
            $query->where('parking_space_no', 'like', '%'.$this->escapeLike($parking).'%');
        }

        if ($request->filled('storage_room_no')) {
            $storage = trim((string) $request->input('storage_room_no'));
            $query->where('storage_room_no', 'like', '%'.$this->escapeLike($storage).'%');
        }

        return $query
            ->join('buildings', 'buildings.id', '=', 'houses.building_id')
            ->select('houses.*')
            ->orderByRaw("CASE WHEN buildings.code IS NULL OR buildings.code = '' THEN 1 ELSE 0 END")
            ->orderByRaw($this->integerCast('buildings.code'))
            ->orderBy('buildings.code')
            ->orderBy('buildings.id')
            ->orderByRaw($this->integerCast('houses.unit'))
            ->orderBy('houses.unit')
            ->orderByRaw($this->integerCast('houses.room_number'))
            ->orderBy('houses.room_number')
            ->orderBy('houses.id');
    }

    private function integerCast(string $column): string
    {
        $type = DB::connection()->getDriverName() === 'sqlite' ? 'INTEGER' : 'SIGNED';

        return 'CAST('.$column.' AS '.$type.')';
    }

    private function blankToNull(Request $request): void
    {
        $merged = [];

        foreach ([
            'community_code',
            'room_code',
            'owner_name',
            'owner_phone',
            'move_in_date',
            'valid_until',
            'electric_meter',
            'water_meter',
            'latest_electric_meter',
            'latest_water_meter',
            'storage_room_no',
            'parking_space_no',
        ] as $key) {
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
