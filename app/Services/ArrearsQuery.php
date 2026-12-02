<?php

namespace App\Services;

use App\Models\Bill;
use Illuminate\Database\Eloquent\Builder;

class ArrearsQuery
{
    /**
     * @param  array{year: int|null, month: int|null, building_id: int|null, type: string|null, unpaid_only: bool}  $filters
     * @return Builder<Bill>
     */
    public function builder(array $filters): Builder
    {
        $query = Bill::query()
            ->with(['house.building', 'feeStandard'])
            ->orderBy('due_date')
            ->orderBy('id');

        if ($filters['year'] !== null) {
            $query->where('year', $filters['year']);
        }

        if ($filters['month'] !== null) {
            $query->where('month', $filters['month']);
        }

        if ($filters['building_id'] !== null) {
            $buildingId = $filters['building_id'];
            $query->whereHas('house', function (Builder $house) use ($buildingId) {
                $house->where('building_id', $buildingId);
            });
        }

        if ($filters['type'] !== null) {
            $type = $filters['type'];
            $query->whereHas('feeStandard', function (Builder $standard) use ($type) {
                $standard->where('type', $type);
            });
        }

        if ($filters['unpaid_only']) {
            $query->where('status', Bill::STATUS_UNPAID);
        }

        return $query;
    }

    /**
     * @return array{house_label: string, owner_name: string|null, fee_name: string, amount: string, due_date: string, overdue_days: int}
     */
    public function present(Bill $bill): array
    {
        $house = $bill->house;

        return [
            'house_label' => implode('-', array_filter([
                $house?->building?->name,
                $house?->unit,
                $house?->room_number,
            ])),
            'owner_name' => $house?->owner_name,
            'fee_name' => $bill->feeStandard?->name ?? '',
            'amount' => number_format((float) $bill->amount, 2, '.', ''),
            'due_date' => $bill->due_date->toDateString(),
            'overdue_days' => $this->overdueDays($bill),
        ];
    }

    /**
     * 未缴费且已过最晚缴费日才计算逾期天数，当天到期算 0 天。
     */
    public function overdueDays(Bill $bill): int
    {
        if ($bill->status !== Bill::STATUS_UNPAID) {
            return 0;
        }

        $due = $bill->due_date->copy()->startOfDay();
        $today = now()->startOfDay();

        if ($today->lessThanOrEqualTo($due)) {
            return 0;
        }

        return (int) $due->diffInDays($today);
    }
}
