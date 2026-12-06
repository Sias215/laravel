<?php

namespace App\Services;

use App\Models\Vehicle;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use Throwable;

class VehicleImporter
{
    /**
     * @return array{created: int, updated: int, failed: int, errors: list<array{row: int, message: string}>}
     */
    public function import(UploadedFile $file): array
    {
        try {
            $sheet = $this->spreadsheet($file->getRealPath())->getSheet(0);
        } catch (Throwable) {
            throw new \InvalidArgumentException('无法读取 Excel 文件');
        }

        $headerRow = null;
        $columns = null;
        $highestRow = $sheet->getHighestRow();

        for ($row = 1; $row <= min($highestRow, 10); $row++) {
            $columns = $this->columns($sheet->rangeToArray('A'.$row.':'.$sheet->getHighestColumn().$row, null, true, false)[0]);

            if ($columns !== null) {
                $headerRow = $row;
                break;
            }
        }

        if ($headerRow === null || $columns === null) {
            throw new \InvalidArgumentException('表头需包含编号、姓名、有效期、联系方式、备注');
        }

        $created = 0;
        $updated = 0;
        $failed = 0;
        $errors = [];

        for ($row = $headerRow + 1; $row <= $highestRow; $row++) {
            $line = $sheet->rangeToArray('A'.$row.':'.$sheet->getHighestColumn().$row, null, true, false)[0];

            if ($this->isBlank($line)) {
                continue;
            }

            try {
                $result = DB::transaction(fn (): string => $this->saveRow($line, $columns));
            } catch (Throwable $exception) {
                $failed++;

                if (count($errors) < 50) {
                    $errors[] = ['row' => $row, 'message' => $exception->getMessage()];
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
            'errors' => $errors,
        ];
    }

    private function spreadsheet(string $path): Spreadsheet
    {
        $head = file_get_contents($path, false, null, 0, 256) ?: '';
        $reader = stripos($head, '<html') !== false
            ? IOFactory::createReader('Html')
            : IOFactory::createReaderForFile($path);
        $previous = libxml_use_internal_errors(true);

        try {
            return $reader->load($path);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
    }

    /**
     * @param  list<mixed>  $header
     * @return array<string, int>|null
     */
    private function columns(array $header): ?array
    {
        $labels = [
            'code' => '编号',
            'owner_name' => '姓名',
            'valid_until' => '有效期',
            'phone' => '联系方式',
            'remark' => '备注',
        ];
        $columns = [];

        foreach ($header as $index => $value) {
            $key = array_search(trim((string) $value), $labels, true);

            if ($key !== false) {
                $columns[$key] = $index;
            }
        }

        foreach (array_keys($labels) as $key) {
            if (! array_key_exists($key, $columns)) {
                return null;
            }
        }

        return $columns;
    }

    /**
     * @param  list<mixed>  $line
     * @param  array<string, int>  $columns
     */
    private function saveRow(array $line, array $columns): string
    {
        $code = $this->plain($line[$columns['code']] ?? null);

        if ($code === '') {
            throw new \InvalidArgumentException('请填写编号');
        }

        if (mb_strlen($code) > 20) {
            throw new \InvalidArgumentException('编号不能超过 20 个字符');
        }

        $attributes = [
            'code' => $code,
            'owner_name' => $this->limited($this->plain($line[$columns['owner_name']] ?? null), 100, '姓名'),
            'valid_until' => $this->date($line[$columns['valid_until']] ?? null),
            'phone' => $this->limited($this->plain($line[$columns['phone']] ?? null), 30, '联系方式'),
            'remark' => $this->limited($this->plain($line[$columns['remark']] ?? null), 255, '备注'),
        ];

        $vehicle = Vehicle::query()->where('code', $code)->first();

        if ($vehicle === null) {
            Vehicle::query()->create($attributes);

            return 'created';
        }

        $vehicle->update($attributes);

        return 'updated';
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

    private function date(mixed $value): ?string
    {
        $text = $this->plain($value);

        if ($text === '') {
            return null;
        }

        if (is_numeric($text) && (float) $text >= 20000 && (float) $text <= 80000) {
            return Date::excelToDateTimeObject((float) $text)->format('Y-m-d');
        }

        if (preg_match('/^(\d{4})[\/\-.](\d{1,2})[\/\-.](\d{1,2})$/', $text, $matches) === 1) {
            $year = (int) $matches[1];
            $month = (int) $matches[2];
            $day = (int) $matches[3];

            if (! checkdate($month, $day, $year)) {
                throw new \InvalidArgumentException('有效期格式不正确');
            }

            return sprintf('%04d-%02d-%02d', $year, $month, $day);
        }

        throw new \InvalidArgumentException('有效期格式不正确');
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
    private function isBlank(array $line): bool
    {
        foreach ($line as $value) {
            if ($this->plain($value) !== '') {
                return false;
            }
        }

        return true;
    }
}
