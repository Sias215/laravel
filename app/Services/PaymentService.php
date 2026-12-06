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
     * 一次缴纳同一房屋的多张未缴账单，并只生成一条缴费记录。
     * 实收金额必须等于这些账单的应收合计。成功后生成 PDF 收据。
     *
     * @param  list<int>  $billIds
     */
    public function pay(array $billIds, string $amount, string $method, ?string $remark, ?Admin $admin): Payment
    {
        $amount = $this->money($amount);

        return DB::transaction(function () use ($billIds, $amount, $method, $remark, $admin) {
            $bills = Bill::query()->whereIn('id', $billIds)->lockForUpdate()->get();

            if ($bills->count() !== count($billIds)) {
                throw new PaymentException('账单不存在');
            }

            if ($bills->contains(fn (Bill $bill) => $bill->status !== Bill::STATUS_UNPAID)) {
                throw new PaymentException('只能缴纳未缴费账单');
            }

            $subjects = $bills->map(fn (Bill $bill) => $bill->subject_type.':'.$bill->subject_id)->unique();

            if ($subjects->count() !== 1) {
                throw new PaymentException($this->sameSubjectMessage((string) $bills->first()->subject_type));
            }

            $payable = $this->sum($bills->pluck('amount')->all());

            if (! $this->sameMoney($payable, $amount)) {
                throw new PaymentException('实收金额与应收合计不一致');
            }

            $paidAt = now();
            $payment = Payment::query()->create([
                'subject_type' => $bills->first()->subject_type,
                'subject_id' => $bills->first()->subject_id,
                'admin_id' => $admin?->id,
                'amount' => $amount,
                'payment_method' => $method,
                'paid_at' => $paidAt,
                'remark' => $remark,
            ]);

            $pivot = [];

            foreach ($bills as $bill) {
                $bill->update([
                    'status' => Bill::STATUS_PAID,
                    'paid_at' => $paidAt,
                    'paid_amount' => $bill->amount,
                ]);
                $pivot[$bill->id] = ['amount' => $bill->amount];
            }

            $payment->bills()->attach($pivot);
            $this->receipts->store($payment);

            return $payment->fresh()->load('bills:id,subject_type,subject_id,fee_standard_id,year,month,amount,status,paid_at,paid_amount');
        });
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

    private function sameMoney(string $left, string $right): bool
    {
        if (function_exists('bccomp')) {
            return bccomp($this->money($left), $this->money($right), 2) === 0;
        }

        return $this->money($left) === $this->money($right);
    }

    private function money(string $value): string
    {
        return number_format((float) $value, 2, '.', '');
    }
}
