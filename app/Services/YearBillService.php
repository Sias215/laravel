<?php

namespace App\Services;

use App\Exceptions\BillGenerationException;
use App\Models\Bill;
use App\Models\FeeStandard;
use App\Models\House;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class YearBillService
{
    /**
     * 为所有启用房屋，按指定收费标准生成某年 12 个月的账单。
     * 已存在的同一房屋、标准、年月记录会跳过，不覆盖已缴费数据。
     * 收费标准有效期之外的月份不生成。
     *
     * @param  list<int>  $feeStandardIds
     * @return array{year: int, house_count: int, created: int, skipped: int}
     */
    public function generate(int $year, array $feeStandardIds): array
    {
        $standards = $this->standards($feeStandardIds);
        $houses = House::query()->where('status', 1)->orderBy('id')->get(['id', 'area']);

        if ($houses->isEmpty()) {
            throw new BillGenerationException('没有可生成账单的有效房屋');
        }

        $existing = $this->existingKeys($year, $houses->pluck('id'), $standards->pluck('id'));
        $now = now()->toDateTimeString();
        $rows = [];
        $skipped = 0;

        foreach ($houses as $house) {
            foreach ($standards as $standard) {
                for ($month = 1; $month <= 12; $month++) {
                    if (! $this->coversMonth($standard, $year, $month)) {
                        continue;
                    }

                    $key = $house->id.'-'.$standard->id.'-'.$month;

                    if (isset($existing[$key])) {
                        $skipped++;

                        continue;
                    }

                    $existing[$key] = true;
                    $rows[] = $this->row($house, $standard, $year, $month, $now);
                }
            }
        }

        DB::transaction(function () use ($rows): void {
            foreach (array_chunk($rows, 100) as $chunk) {
                Bill::query()->insert($chunk);
            }
        });

        return [
            'year' => $year,
            'house_count' => $houses->count(),
            'created' => count($rows),
            'skipped' => $skipped,
        ];
    }

    /**
     * @param  list<int>  $ids
     * @return Collection<int, FeeStandard>
     */
    private function standards(array $ids): Collection
    {
        $standards = FeeStandard::query()->whereIn('id', $ids)->get();
        $disabled = $standards->first(fn (FeeStandard $standard) => ! $standard->status);

        if ($disabled !== null) {
            throw new BillGenerationException('收费标准已停用：'.$disabled->name);
        }

        foreach ($standards as $standard) {
            if ($standard->charge_method === FeeStandard::CHARGE_AREA && $standard->unit_price === null) {
                throw new BillGenerationException('收费标准缺少单价：'.$standard->name);
            }

            if ($standard->charge_method === FeeStandard::CHARGE_FIXED && $standard->fixed_amount === null) {
                throw new BillGenerationException('收费标准缺少固定金额：'.$standard->name);
            }

            if ($standard->charge_method === FeeStandard::CHARGE_QUANTITY && $standard->unit_price === null) {
                throw new BillGenerationException('收费标准缺少单价：'.$standard->name);
            }
        }

        return $standards;
    }

    /**
     * 按面积：建筑面积 × 单价。固定金额取标准上的金额。
     * 按数量时房屋没有数量字段，每户按 1 计算，金额等于单价。
     */
    private function amount(House $house, FeeStandard $standard): string
    {
        return match ($standard->charge_method) {
            FeeStandard::CHARGE_AREA => $this->multiply((string) $house->area, (string) $standard->unit_price),
            FeeStandard::CHARGE_FIXED => $this->money((string) $standard->fixed_amount),
            FeeStandard::CHARGE_QUANTITY => $this->money((string) $standard->unit_price),
            default => throw new BillGenerationException('不支持的计费方式：'.$standard->name),
        };
    }

    /**
     * 该月只要有一天落在生效日期和失效日期之间，就生成账单。
     */
    private function coversMonth(FeeStandard $standard, int $year, int $month): bool
    {
        $start = Carbon::create($year, $month, 1)->startOfDay();
        $end = $start->copy()->endOfMonth()->startOfDay();
        $effective = Carbon::parse($standard->effective_date)->startOfDay();

        if ($end->lt($effective)) {
            return false;
        }

        if ($standard->expire_date !== null && $start->gt(Carbon::parse($standard->expire_date)->startOfDay())) {
            return false;
        }

        return true;
    }

    /**
     * @param  Collection<int, int>  $houseIds
     * @param  Collection<int, int>  $standardIds
     * @return array<string, true>
     */
    private function existingKeys(int $year, Collection $houseIds, Collection $standardIds): array
    {
        $keys = [];
        $bills = Bill::query()
            ->where('year', $year)
            ->whereIn('house_id', $houseIds)
            ->whereIn('fee_standard_id', $standardIds)
            ->get(['house_id', 'fee_standard_id', 'month']);

        foreach ($bills as $bill) {
            $keys[$bill->house_id.'-'.$bill->fee_standard_id.'-'.$bill->month] = true;
        }

        return $keys;
    }

    /**
     * @return array<string, mixed>
     */
    private function row(House $house, FeeStandard $standard, int $year, int $month, string $now): array
    {
        $dueDate = Carbon::create($year, $month, 1)->endOfMonth()->toDateString();

        return [
            'house_id' => $house->id,
            'fee_standard_id' => $standard->id,
            'year' => $year,
            'month' => $month,
            'amount' => $this->amount($house, $standard),
            'area' => $standard->charge_method === FeeStandard::CHARGE_AREA ? $house->area : null,
            'due_date' => $dueDate,
            'status' => Bill::STATUS_UNPAID,
            'paid_at' => null,
            'paid_amount' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ];
    }

    private function multiply(string $left, string $right): string
    {
        return function_exists('bcmul')
            ? bcmul($left, $right, 2)
            : $this->money((string) (((float) $left) * ((float) $right)));
    }

    private function money(string $value): string
    {
        return number_format((float) $value, 2, '.', '');
    }
}
