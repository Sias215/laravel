<?php

namespace App\Services;

use App\Models\Building;
use App\Models\House;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use Throwable;

class HouseImporter
{
    /**
     * @return array{created: int, updated: int, failed: int, buildings_created: int, errors: list<array{row: int, message: string}>}
     */
    public function import(UploadedFile $file): array
    {
        try {
            $sheet = IOFactory::load($file->getRealPath())->getSheet(0);
        } catch (Throwable) {
            throw new \InvalidArgumentException('无法读取 Excel 文件');
        }

        $headerRow = null;
        $columns = null;
        $highestRow = $sheet->getHighestRow();

        for ($row = 1; $row <= min($highestRow, 10); $row++) {
            $columns = $this->columns($sheet->rangeToArray("A{$row}:".$sheet->getHighestColumn().$row, null, true, false)[0]);

            if ($columns !== null) {
                $headerRow = $row;
                break;
            }
        }

        if ($headerRow === null || $columns === null) {
            throw new \InvalidArgumentException('表头需包含管理区、楼宇代码、单元、房间代码、房号、楼层、客户名称、建筑面积、联系方式、入伙日期、电表底数、水表底数、有效期或交费截止日期');
        }

        $parsed = [];

        for ($row = $headerRow + 1; $row <= $highestRow; $row++) {
            $line = $sheet->rangeToArray("A{$row}:".$sheet->getHighestColumn().$row, null, true, false)[0];

            if ($this->isBlank($line) || $this->isHint($line, $columns)) {
                continue;
            }

            $parsed[] = ['row' => $row, 'line' => $line];
        }

        $floors = [];

        foreach ($parsed as $item) {
            $code = $this->text($item['line'], $columns['building_code']);
            $floor = $this->integer($this->raw($item['line'], $columns['floor']));

            if ($code !== '' && $floor !== null) {
                $floors[$code] = max($floors[$code] ?? 1, $floor);
            }
        }

        $created = 0;
        $updated = 0;
        $failed = 0;
        $errors = [];
        $buildingsBefore = Building::query()->count();

        foreach ($parsed as $item) {
            try {
                $result = DB::transaction(function () use ($item, $columns, $floors, $sheet): string {
                    return $this->saveRow($sheet, $item['row'], $item['line'], $columns, $floors);
                });
            } catch (Throwable $exception) {
                $failed++;

                if (count($errors) < 50) {
                    $errors[] = ['row' => $item['row'], 'message' => $exception->getMessage()];
                }

                continue;
            }

            if ($result === 'created') {
                $created++;
            } else {
                $updated++;
            }
        }

        return [
            'created' => $created,
            'updated' => $updated,
            'failed' => $failed,
            'buildings_created' => Building::query()->count() - $buildingsBefore,
            'errors' => $errors,
        ];
    }

    /**
     * @param  list<mixed>  $header
     * @return array<string, int|list<int>>|null
     */
    private function columns(array $header): ?array
    {
        $labels = [
            'community_code' => '管理区',
            'building_code' => '楼宇代码',
            'room_code' => '房间代码',
            'room_number' => '房号',
            'floor' => '楼层',
            'owner_name' => '客户名称',
            'area' => '建筑面积',
            'owner_phone' => '联系方式',
            'move_in_date' => '入伙日期',
            'electric_meter' => '电表底数',
            'water_meter' => '水表底数',
            'valid_until' => '有效期',
        ];
        $aliases = [
            'valid_until' => ['交费截止日期', '缴费截止日期'],
        ];
        $optional = [
            'storage_room_no' => '储藏室号',
            'parking_space_no' => '车位号',
            'latest_electric_meter' => '今年最近电表数',
            'latest_water_meter' => '今年最近水表数',
        ];
        $columns = ['units' => []];

        foreach ($header as $index => $value) {
            $name = trim((string) $value);

            if ($name === '单元') {
                $columns['units'][] = $index;

                continue;
            }

            $key = array_search($name, $labels, true);

            if ($key === false) {
                foreach ($aliases as $aliasKey => $names) {
                    if (in_array($name, $names, true)) {
                        $key = $aliasKey;
                        break;
                    }
                }
            }

            if ($key === false) {
                $key = array_search($name, $optional, true);
            }

            if ($key !== false) {
                $columns[$key] = $index;
            }
        }

        foreach (array_keys($labels) as $key) {
            if (! array_key_exists($key, $columns)) {
                return null;
            }
        }

        if ($columns['units'] === []) {
            return null;
        }

        return $columns;
    }

    /**
     * @param  list<mixed>  $line
     * @param  array<string, int|list<int>>  $columns
     * @param  array<string, int>  $floors
     */
    private function saveRow(Worksheet $sheet, int $rowNumber, array $line, array $columns, array $floors): string
    {
        $buildingCode = $this->text($line, $columns['building_code']);
        $unit = $this->unit($line, $columns['units']);
        $roomNumber = $this->text($line, $columns['room_number']);
        $floor = $this->integer($this->raw($line, $columns['floor']));
        $area = $this->decimal($this->raw($line, $columns['area']));

        if ($buildingCode === '') {
            throw new \InvalidArgumentException('请填写楼宇代码');
        }

        if (mb_strlen($buildingCode) > 50) {
            throw new \InvalidArgumentException('楼宇代码不能超过 50 个字符');
        }

        if ($unit === '') {
            throw new \InvalidArgumentException('请填写单元');
        }

        if (mb_strlen($unit) > 20) {
            throw new \InvalidArgumentException('单元不能超过 20 个字符');
        }

        if ($roomNumber === '') {
            throw new \InvalidArgumentException('请填写房号');
        }

        if (mb_strlen($roomNumber) > 20) {
            throw new \InvalidArgumentException('房号不能超过 20 个字符');
        }

        if ($floor === null || $floor < 1 || $floor > 200) {
            throw new \InvalidArgumentException('楼层必须是 1 到 200 的整数');
        }

        if ($area === null || $area < 0 || $area > 999999.99) {
            throw new \InvalidArgumentException('建筑面积必须是数字');
        }

        $building = $this->building($buildingCode, $floors[$buildingCode] ?? $floor);
        $attributes = [
            'community_code' => $this->limited($this->text($line, $columns['community_code']), 20, '管理区'),
            'room_code' => $this->limited($this->text($line, $columns['room_code']), 30, '房间代码'),
            'unit' => $unit,
            'floor' => $floor,
            'room_number' => $roomNumber,
            'area' => $area,
            'owner_name' => $this->limited($this->text($line, $columns['owner_name']), 255, '客户名称'),
            'owner_phone' => $this->limited($this->phone($sheet, $rowNumber, $columns['owner_phone'], $line), 255, '联系方式'),
            'move_in_date' => $this->date($sheet, $rowNumber, $columns['move_in_date'], $line, '入伙日期'),
            'valid_until' => $this->date($sheet, $rowNumber, $columns['valid_until'], $line, '有效期') ?? '2021-12-01',
            'electric_meter' => $this->meter($this->raw($line, $columns['electric_meter']), '电表底数'),
            'water_meter' => $this->meter($this->raw($line, $columns['water_meter']), '水表底数'),
        ];

        if (array_key_exists('storage_room_no', $columns)) {
            $attributes['storage_room_no'] = $this->limited($this->text($line, $columns['storage_room_no']), 50, '储藏室号');
        }

        if (array_key_exists('parking_space_no', $columns)) {
            $attributes['parking_space_no'] = $this->limited($this->text($line, $columns['parking_space_no']), 50, '车位号');
        }

        if (array_key_exists('latest_electric_meter', $columns)) {
            $attributes['latest_electric_meter'] = $this->meter($this->raw($line, $columns['latest_electric_meter']), '今年最近电表数');
        }

        if (array_key_exists('latest_water_meter', $columns)) {
            $attributes['latest_water_meter'] = $this->meter($this->raw($line, $columns['latest_water_meter']), '今年最近水表数');
        }

        $house = House::query()
            ->where('building_id', $building->id)
            ->where('unit', $unit)
            ->where('room_number', $roomNumber)
            ->first();

        if ($house === null) {
            House::query()->create($attributes + [
                'building_id' => $building->id,
                'house_type' => '',
                'status' => 1,
            ]);

            return 'created';
        }

        $house->update($attributes);

        return 'updated';
    }

    private function building(string $code, int $floor): Building
    {
        $floor = min(200, max(1, $floor));
        $building = Building::query()->where('code', $code)->first()
            ?? Building::query()->where('name', $code)->where(function ($query) use ($code) {
                $query->whereNull('code')->orWhere('code', $code);
            })->first();

        if ($building === null) {
            try {
                $building = Building::query()->create([
                    'name' => $code,
                    'code' => $code,
                    'total_floors' => $floor,
                    'status' => 1,
                ]);
            } catch (\Illuminate\Database\QueryException) {
                throw new \InvalidArgumentException('楼宇代码 '.$code.' 无法新建楼栋，名称或代码已存在');
            }

            return $building;
        }

        $dirty = false;

        if ($building->code === null) {
            $building->code = $code;
            $dirty = true;
        }

        if ((int) $building->total_floors < $floor) {
            $building->total_floors = $floor;
            $dirty = true;
        }

        if ($dirty) {
            $building->save();
        }

        return $building;
    }

    /**
     * @param  list<mixed>  $line
     * @param  list<int>  $indexes
     */
    private function unit(array $line, array $indexes): string
    {
        $values = [];

        foreach ($indexes as $index) {
            $value = $this->text($line, $index);

            if ($value !== '') {
                $values[] = $value;
            }
        }

        if ($values === []) {
            return '';
        }

        return (string) end($values);
    }

    /**
     * @param  list<mixed>  $line
     */
    private function text(array $line, int $index): string
    {
        return $this->plain($line[$index] ?? null);
    }

    /**
     * @param  list<mixed>  $line
     */
    private function raw(array $line, int $index): mixed
    {
        return $line[$index] ?? null;
    }

    private function plain(mixed $value): string
    {
        if ($value instanceof \PhpOffice\PhpSpreadsheet\RichText\RichText) {
            $value = $value->getPlainText();
        }

        if ($value === null) {
            return '';
        }

        if (is_int($value)) {
            return (string) $value;
        }

        if (is_float($value)) {
            if (floor($value) === $value) {
                return sprintf('%.0f', $value);
            }

            return rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.');
        }

        return trim((string) $value);
    }

    private function integer(mixed $value): ?int
    {
        $text = $this->plain($value);

        if ($text === '' || ! preg_match('/^\d+$/', $text)) {
            return null;
        }

        return (int) $text;
    }

    private function decimal(mixed $value): ?float
    {
        $text = str_replace(',', '', $this->plain($value));

        if ($text === '' || ! is_numeric($text)) {
            return null;
        }

        return round((float) $text, 2);
    }

    private function meter(mixed $value, string $label): ?float
    {
        if ($this->plain($value) === '') {
            return null;
        }

        $number = $this->decimal($value);

        if ($number === null || $number < 0 || $number > 99999999.99) {
            throw new \InvalidArgumentException($label.'必须是数字');
        }

        return $number;
    }

    private function limited(string $value, int $max, string $label): ?string
    {
        if ($value === '') {
            return null;
        }

        if (mb_strlen($value) > $max) {
            throw new \InvalidArgumentException($label.'不能超过 '.$max.' 个字符');
        }

        return $value;
    }

    /**
     * @param  list<mixed>  $line
     */
    private function phone(Worksheet $sheet, int $row, int $index, array $line): string
    {
        $cell = $this->cell($sheet, $row, $index);
        $formatted = trim((string) $cell->getFormattedValue());

        if ($formatted !== '' && ! $this->isScientific($formatted)) {
            return $formatted;
        }

        return $this->text($line, $index);
    }

    /**
     * @param  list<mixed>  $line
     */
    private function cell(Worksheet $sheet, int $row, int $index): \PhpOffice\PhpSpreadsheet\Cell\Cell
    {
        return $sheet->getCell(Coordinate::stringFromColumnIndex($index + 1).$row);
    }

    private function date(Worksheet $sheet, int $row, int $index, array $line, string $label): ?string
    {
        $cell = $this->cell($sheet, $row, $index);
        $value = $line[$index] ?? null;

        if ($value === null || $this->plain($value) === '') {
            return null;
        }

        if (is_numeric($value) && (Date::isDateTime($cell) || ((float) $value >= 20000 && (float) $value <= 80000))) {
            return Date::excelToDateTimeObject((float) $value)->format('Y-m-d');
        }

        $text = trim((string) $cell->getFormattedValue());
        $time = strtotime(str_replace(['.', '/'], '-', $text));

        if ($time === false) {
            throw new \InvalidArgumentException($label.'格式不正确');
        }

        return date('Y-m-d', $time);
    }

    private function isScientific(string $value): bool
    {
        return (bool) preg_match('/e\+/i', $value);
    }

    /**
     * @param  list<mixed>  $line
     */
    private function isBlank(array $line): bool
    {
        foreach ($line as $value) {
            if ($this->plain($value) !== '') {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  list<mixed>  $line
     * @param  array<string, int|list<int>>  $columns
     */
    private function isHint(array $line, array $columns): bool
    {
        return $this->text($line, $columns['room_number']) === '房间号';
    }
}
