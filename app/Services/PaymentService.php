<?php

namespace App\Services;

use App\Exceptions\PaymentException;
use App\Models\Admin;
use App\Models\Bill;
use App\Models\FeeStandard;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;

class PaymentService
{
    public function __construct(private readonly ReceiptService $receipts) {}

    /**
     * 一次缴纳同一对象的多张未缴账单，并只生成一条有效缴费记录。
     * 实收金额默认等于应收合计，也可以手动改成其他金额。成功后生成 PDF 收据。
     *
     * @param  list<int>  $billIds
     */
    public function pay(array $billIds, string $amount, string $method, ?string $remark, ?Admin $admin, ?string $periodStart = null, ?string $periodEnd = null): Payment
    {
        $amount = $this->money($amount);

        return DB::transaction(function () use ($billIds, $amount, $method, $remark, $admin, $periodStart, $periodEnd) {
            $bills = Bill::query()->whereIn('id', $billIds)->lockForUpdate()->get()->sortBy('id')->values();

            if ($bills->count() !== count(array_unique($billIds))) {
                throw new PaymentException('账单不存在');
            }

            if ($bills->contains(fn (Bill $bill) => $bill->status !== Bill::STATUS_UNPAID)) {
                throw new PaymentException('只能缴纳未缴费账单');
            }

            $subjects = $bills->map(fn (Bill $bill) => $bill->subject_type.':'.$bill->subject_id)->unique();

            if ($subjects->count() !== 1) {
                throw new PaymentException($this->sameSubjectMessage((string) $bills->first()->subject_type));
            }

            $shares = $this->allocate($bills->pluck('amount')->all(), $amount);
            $paidAt = now();
            $payment = Payment::query()->create([
                'subject_type' => $bills->first()->subject_type,
                'subject_id' => $bills->first()->subject_id,
                'admin_id' => $admin?->id,
                'amount' => $amount,
                'payment_method' => $method,
                'paid_at' => $paidAt,
                'remark' => $remark,
                'status' => Payment::STATUS_VALID,
            ]);

            $pivot = [];

            foreach ($bills as $index => $bill) {
                $share = $shares[$index];
                $bill->update([
                    'status' => Bill::STATUS_PAID,
                    'paid_at' => $paidAt,
                    'paid_amount' => $share,
                ]);
                $pivot[$bill->id] = ['amount' => $share];
            }

            $this->releaseVoidedBills($bills->modelKeys());
            $payment->bills()->attach($pivot);
            $this->receipts->store($payment, $periodStart, $periodEnd);

            return $payment->fresh()->load('bills:id,subject_type,subject_id,fee_standard_id,year,month,amount,status,paid_at,paid_amount');
        });
    }

    /**
     * 删除已缴费订单：本次有效缴费改为无效，关联账单全部回到未缴费。
     */
    public function void(Bill $bill): void
    {
        DB::transaction(function () use ($bill) {
            $locked = Bill::query()->whereKey($bill->id)->lockForUpdate()->first();

            if ($locked === null) {
                throw new PaymentException('账单不存在');
            }

            if (! in_array($locked->status, [Bill::STATUS_PAID, Bill::STATUS_PARTIAL], true)) {
                throw new PaymentException('只能删除已缴费订单');
            }

            $paymentIds = $locked->payments()
                ->where('payments.status', Payment::STATUS_VALID)
                ->pluck('payments.id');

            if ($paymentIds->isEmpty()) {
                throw new PaymentException('没有有效的缴费记录');
            }

            $payments = Payment::query()->whereIn('id', $paymentIds)->lockForUpdate()->get();
            $billIds = DB::table('bill_payment')->whereIn('payment_id', $paymentIds)->pluck('bill_id')->unique();
            $bills = Bill::query()->whereIn('id', $billIds)->lockForUpdate()->get();

            foreach ($bills as $item) {
                $item->update([
                    'status' => Bill::STATUS_UNPAID,
                    'paid_at' => null,
                    'paid_amount' => 0,
                ]);
            }

            foreach ($payments as $payment) {
                $payment->update(['status' => Payment::STATUS_INVALID]);
            }

            DB::table('bill_payment')->whereIn('payment_id', $paymentIds)->delete();
        });
    }

    /**
     * 已作废缴费如果还占着账单，bill_payment 的账单唯一约束会让再次缴费插不进去。
     *
     * @param  list<int>  $billIds
     */
    private function releaseVoidedBills(array $billIds): void
    {
        if ($billIds === []) {
            return;
        }

        $paymentIds = DB::table('bill_payment')
            ->whereIn('bill_id', $billIds)
            ->pluck('payment_id');

        if ($paymentIds->isEmpty()) {
            return;
        }

        $voidedIds = Payment::query()
            ->whereIn('id', $paymentIds)
            ->where('status', Payment::STATUS_INVALID)
            ->pluck('id');

        if ($voidedIds->isEmpty()) {
            return;
        }

        DB::table('bill_payment')
            ->whereIn('bill_id', $billIds)
            ->whereIn('payment_id', $voidedIds)
            ->delete();
    }

    private function sameSubjectMessage(string $type): string
    {
        return match ($type) {
            FeeStandard::TYPE_VEHICLE => '请选择同一车位的账单',
            FeeStandard::TYPE_STOREFRONT => '请选择同一门面房的账单',
            default => '请选择同一房屋的账单',
        };
    }

    /**
     * @param  list<mixed>  $amounts
     */
    private function sum(array $amounts): string
    {
        $total = '0.00';

        foreach ($amounts as $amount) {
            $total = function_exists('bcadd')
                ? bcadd($total, $this->money((string) $amount), 2)
                : $this->money((string) (((float) $total) + ((float) $amount)));
        }

        return $total;
    }

    /**
     * 按应收占比把实收拆到每张账单，最后一张吃掉余数，保证合计等于实收。
     *
     * @param  list<mixed>  $amounts
     * @return list<string>
     */
    private function allocate(array $amounts, string $received): array
    {
        $count = count($amounts);

        if ($count === 0) {
            return [];
        }

        $billCents = array_map(fn ($amount) => $this->toCents($this->money((string) $amount)), $amounts);
        $payableCents = array_sum($billCents);
        $receivedCents = $this->toCents($received);

        if ($payableCents === 0 || $payableCents === $receivedCents) {
            return array_map(fn ($amount) => $this->money((string) $amount), $amounts);
        }

        $shares = [];
        $used = 0;

        foreach ($billCents as $index => $cents) {
            if ($index === $count - 1) {
                $share = $receivedCents - $used;
            } else {
                $share = intdiv($receivedCents * $cents, $payableCents);
                $used += $share;
            }

            $shares[] = $this->fromCents($share);
        }

        return $shares;
    }

    private function toCents(string $amount): int
    {
        $money = $this->money($amount);

        if (function_exists('bcmul')) {
            return (int) bcmul($money, '100', 0);
        }

        return (int) round((float) $money * 100);
    }

    private function fromCents(int $cents): string
    {
        $sign = $cents < 0 ? '-' : '';
        $cents = abs($cents);

        return $sign.intdiv($cents, 100).'.'.str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT);
    }

    private function money(string $value): string
    {
        return number_format((float) $value, 2, '.', '');
    }
}
