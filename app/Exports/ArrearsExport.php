<?php

namespace App\Exports;

use App\Models\Bill;
use App\Services\ArrearsQuery;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

/**
 * @implements WithMapping<Bill>
 */
class ArrearsExport implements FromQuery, WithHeadings, WithMapping
{
    /**
     * @param  array{year: int|null, month: int|null, building_id: int|null, type: string|null, unpaid_only: bool}  $filters
     */
    public function __construct(private readonly array $filters) {}

    /**
     * @return Builder<Bill>
     */
    public function query(): Builder
    {
        return app(ArrearsQuery::class)->builder($this->filters);
    }

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return ['楼栋-房号', '业主姓名', '费用名称', '应收金额', '最晚缴费日', '逾期天数'];
    }

    /**
     * @param  Bill  $bill
     * @return list<int|string|null>
     */
    public function map($bill): array
    {
        $row = app(ArrearsQuery::class)->present($bill);

        return [
            $row['house_label'],
            $row['owner_name'],
            $row['fee_name'],
            $row['amount'],
            $row['due_date'],
            $row['overdue_days'],
        ];
    }
}
