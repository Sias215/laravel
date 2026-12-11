<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;

class PaymentOrderExport implements FromArray, WithHeadings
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
     * @return list<string>
     */
    public function headings(): array
    {
        return ['类型', '对象', '名称', '费用', '有效期', '金额', '状态', '缴费时间'];
    }
};
