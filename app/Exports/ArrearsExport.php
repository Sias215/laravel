<?php

namespace App\Exports;

use App\Services\ArrearsQuery;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class ArrearsExport implements FromCollection, WithHeadings
{
    /**
     * @param  array{building_id: int|null, type: string|null, unpaid_only: bool}  $filters
     */
    public function __construct(private readonly array $filters) {}

    public function collection(): Collection
    {
        return app(ArrearsQuery::class)->rows($this->filters)->map(fn (array $row) => [
            $row['subject_label'],
            $row['owner_name'],
            $row['fee_name'],
            $row['amount'],
            $row['valid_until'] ?? '',
            $row['overdue_days'] ?? '',
        ]);
    }

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return ['对象', '名称', '费用名称', '应收金额', '有效期', '逾期天数'];
    }
};
