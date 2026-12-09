<?php

namespace App\Services;

use App\Exceptions\BillGenerationException;
use App\Models\Bill;
use App\Models\FeeStandard;
use App\Models\House;
use App\Models\Storefront;
use App\Models\Vehicle;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class MonthBillService
{
    /**
     * 按月份为全部启用的收费标准生成待缴费订单。
     * 房屋、门面房按面积乘单价，车辆按固定金额。
     * 同一对象、标准和月份已有订单时跳过，不覆盖。
     *
     * @return array{year: int, month: int, created: int, skipped: int, omitted: int}
     */
    public function generate(int $year, int $month): array
    {
        $standards = FeeStandard::query()->where('status', 1)->orderBy('id')->get();

        if ($standards->isEmpty()) {
            throw new BillGenerationException('没有启用的收费标准');
        }

        foreach ($standards as $standard) {
            $this->assertPriced($standard);
        }

        $existing = $this->existingKeys($year, $month, $standards->pluck('id'));
        $now = now()->toDateTimeString();
        $rows = [];
        $skipped = 0;
        $omitted = 0;

        if ($standards->contains(fn (FeeStandard $standard) => $standard->type === FeeStandard::TYPE_STOREFRONT)) {
            $omitted += Storefront::query()->whereNull('area')->count();
        }

        foreach ($standards as $standard) {
            foreach ($this->subjects($standard) as $subject) {
                $key = $standard->type.'-'.$subject->getKey().'-'.$standard->id;

                if (isset($existing[$key])) {
                    $skipped++;

                    continue;
                }

                $existing[$key] = true;
                $rows[] = $this->row($subject, $standard, $year, $month, $now);
            }
        }

        DB::transaction(function () use ($rows): void {
            foreach (array_chunk($rows, 100) as $chunk) {
                Bill::query()->insert($chunk);
            }
        });

        return [
            'year' => $year,
            'month' => $month,
            'created' => count($rows),
            'skipped' => $skipped,
            'omitted' => $omitted,
        ];
    }

    /**
     * 收费标准改价后，未缴费账单按新单价重算。已缴费账单保持原金额。
     */
    public function syncUnpaid(FeeStandard $standard): int
    {
        $updated = 0;

        Bill::query()
            ->where('fee_standard_id', $standard->id)
            ->where('status', Bill::STATUS_UNPAID)
            ->orderBy('id')
            ->chunkById(200, function ($bills) use ($standard, &$updated): void {
                if ($standard->charge_method === FeeStandard::CHARGE_AREA) {
                    $bills->load('subject');
                }

                foreach ($bills as $bill) {
                    $amount = $this->unpaidAmount($bill, $standard);

                    if ($amount === null || $this->money((string) $bill->amount) === $amount) {
                        continue;
                    }

                    $bill->update(['amount' => $amount]);
                    $updated++;
                }
            });

        return $updated;
    }

    private function assertPriced(FeeStandard $standard): void
    {
        if ($standard->charge_method === FeeStandard::CHARGE_AREA && $standard->unit_price === null) {
            throw new BillGenerationException('收费标准缺少单价：'.$standard->name);
        }

        if ($standard->charge_method === FeeStandard::CHARGE_FIXED && $standard->fixed_amount === null) {
            throw new BillGenerationException('收费标准缺少固定金额：'.$standard->name);
        }
    }

    /**
     * @return Collection<int, Model>
     */
    private function subjects(FeeStandard $standard): Collection
    {
        return match ($standard->type) {
            FeeStandard::TYPE_HOUSE => House::query()->where('status', 1)->orderBy('id')->get(),
            FeeStandard::TYPE_VEHICLE => Vehicle::query()->orderBy('id')->get(),
            FeeStandard::TYPE_STOREFRONT => Storefront::query()->whereNotNull('area')->orderBy('id')->get(),
            default => collect(),
        };
    }

    /**
     * @param  Collection<int, int>  $standardIds
     * @return array<string, true>
     */
    private function existingKeys(int $year, int $month, Collection $standardIds): array
    {
        $keys = [];
        $bills = Bill::query()
            ->where('year', $year)
            ->where('month', $month)
            ->whereIn('fee_standard_id', $standardIds)
            ->get(['subject_type', 'subject_id', 'fee_standard_id']);

        foreach ($bills as $bill) {
            $keys[$bill->subject_type.'-'.$bill->subject_id.'-'.$bill->fee_standard_id] = true;
        }

        return $keys;
    }

    /**
     * @return array<string, mixed>
     */
    private function row(Model $subject, FeeStandard $standard, int $year, int $month, string $now): array
    {
        $area = $standard->charge_method === FeeStandard::CHARGE_AREA ? $subject->getAttribute('area') : null;

        return [
            'subject_type' => $standard->type,
            'subject_id' => $subject->getKey(),
            'fee_standard_id' => $standard->id,
            'year' => $year,
            'month' => $month,
            'amount' => $this->amount($subject, $standard),
            'area' => $area,
            'due_date' => Carbon::create($year, $month, 1)->endOfMonth()->toDateString(),
            'status' => Bill::STATUS_UNPAID,
            'paid_at' => null,
            'paid_amount' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ];
    }

    private function unpaidAmount(Bill $bill, FeeStandard $standard): ?string
    {
        if ($standard->charge_method === FeeStandard::CHARGE_AREA) {
            $area = $bill->area ?? $bill->subject?->getAttribute('area');

            if ($area === null || $standard->unit_price === null) {
                return null;
            }

            return $this->multiply((string) $area, (string) $standard->unit_price);
        }

        if ($standard->charge_method === FeeStandard::CHARGE_FIXED) {
            if ($standard->fixed_amount === null) {
                return null;
            }

            return $this->money((string) $standard->fixed_amount);
        }

        return null;
    }

    private function amount(Model $subject, FeeStandard $standard): string
    {
        if ($standard->charge_method === FeeStandard::CHARGE_AREA) {
            return $this->multiply((string) $subject->getAttribute('area'), (string) $standard->unit_price);
        }

        if ($standard->charge_method === FeeStandard::CHARGE_FIXED) {
            return $this->money((string) $standard->fixed_amount);
        }

        throw new BillGenerationException('不支持的计费方式：'.$standard->name);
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
