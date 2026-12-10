<?php

namespace App\Exports;

use App\Models\Bill;
use App\Support\ChargeSubject;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

/**
 * @implements WithMapping<Bill>
 */
class PaymentOrderExport implements FromQuery, WithHeadings, WithMapping
{
    /**
     * @param  Builder<Bill>  $query
     */
    public function __construct(private readonly Builder $query) {}

    /**
     * @return Builder<Bill>
     */
    public function query(): Builder
    {
        return $this->query;
    }

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return ['类型', '对象', '名称', '费用', '账期', '金额', '状态', '缴费时间'];
    }

    /**
     * @param  Bill  $bill
     * @return list<int|string|null>
     */
    public function map($bill): array
    {
        $summary = ChargeSubject::summary($bill);

        return [
            ChargeSubject::label($summary['subject_type']),
            $summary['subject_label'] !== '' ? $summary['subject_label'] : '—',
            $summary['name'] !== '' ? $summary['name'] : '—',
            $bill->feeStandard?->name ?? '',
            sprintf('%d-%02d', $bill->year, $bill->month),
            number_format((float) $bill->amount, 2, '.', ''),
            $bill->status === Bill::STATUS_PAID ? '已缴费' : '未缴费',
            $bill->paid_at?->format('Y-m-d H:i') ?? '',
        ];
    }
}
