<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithHeadings;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;

class HouseExport extends DefaultValueBinder implements FromArray, WithCustomValueBinder, WithHeadings
{
    /**
     * @param  list<list<int|string|null>>  $rows
     */
    public function __construct(private readonly array $rows) {}

    /**
     * @return list<list<int|string|null>>
     */
    public function array(): array
    {
        return $this->rows;
    }

    /**
     * 房号、单元这类看起来像数字的字段按文本写入，避免前导零被吃掉。
     */
    public function bindValue(Cell $cell, $value)
    {
        if (is_string($value)) {
            $cell->setValueExplicit($value, DataType::TYPE_STRING);

            return true;
        }

        return parent::bindValue($cell, $value);
    }

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return ['管理区', '楼栋', '单元', '房号', '房间代码', '客户', '电话', '面积', '储藏室号', '车位号', '入伙日期', '有效期', '电表底数', '水表底数', '今年最近电表数', '今年最近水表数', '状态'];
    }
}
