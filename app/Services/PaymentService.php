<?php

namespace App\Services;

use App\Exceptions\PaymentException;
use App\Models\Admin;
use App\Models\FeeStandard;
use App\Models\Payment;
use App\Support\ChargeRule;
use App\Support\ChargeSubject;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class PaymentService
{
    public function __construct(
        private readonly ReceiptService $receipts,
        private readonly PeriodCharge $charges,
    ) {}

    /**
     * 缴纳一个房屋、车位或门面房。缴费后有效期写成收费结束日，并记下缴费前的有效期，删除时能退回去。
     */
    public function pay(
        string $subjectType,
        int $subjectId,
        int $feeStandardId,
        string $amount,
        ?string $payableAmount,
        string $method,
        ?string $remark,
        ?Admin $admin,
        string $periodStart,
        string $periodEnd,
    ): Payment {
        $amount = $this->money($amount);
        $payableAmount = $payableAmount === null || $payableAmount === '' ? null : $this->money($payableAmount);
        $periodStart = Carbon::parse($periodStart, 'Asia/Shanghai')->toDateString();
        $periodEnd = Carbon::parse($periodEnd, 'Asia/Shanghai')->toDateString();

        if ($periodEnd < $periodStart) {
            throw new PaymentException('收费结束不能早于收费开始');
        }

        return DB::transaction(function () use ($subjectType, $subjectId, $feeStandardId, $amount, $payableAmount, $method, $remark, $admin, $periodStart, $periodEnd) {
            $subject = $this->lockSubject($subjectType, $subjectId);
            $standard = FeeStandard::query()->whereKey($feeStandardId)->lockForUpdate()->first();

            if ($standard === null) {
                throw new PaymentException('收费标准不存在');
            }

            if ($standard->type !== $subjectType) {
                throw new PaymentException('收费标准和缴费对象类型不一致');
            }

            if ((int) $standard->status !== 1) {
                throw new PaymentException('收费标准已停用');
            }

            $this->charges->forPeriod($standard, $subject, Carbon::parse($periodStart), Carbon::parse($periodEnd));

            $column = ChargeSubject::validityAttribute($subjectType);
            $previous = ChargeSubject::readValidity($subject);
            $periodic = ChargeRule::periodic((string) $standard->charge_method);

            if ($periodic) {
                if ($previous !== null && $periodEnd <= $previous) {
                    throw new PaymentException('缴费后有效期必须晚于当前有效期');
                }

                $subject->update([$column => $periodEnd]);
            }

            $payment = Payment::query()->create([
                'subject_type' => $subjectType,
                'subject_id' => $subjectId,
                'fee_standard_id' => $standard->id,
                'previous_valid_until' => $previous,
                'valid_until' => $periodEnd,
                'period_start' => $periodStart,
                'admin_id' => $admin?->id,
                'amount' => $amount,
                'payable_amount' => $payableAmount,
                'payment_method' => $method,
                'paid_at' => now(),
                'remark' => $remark,
                'status' => Payment::STATUS_VALID,
            ]);

            $this->receipts->store($payment);

            return $payment->fresh()->load('feeStandard:id,name,type,charge_method,unit_price,fixed_amount');
        });
    }

    /**
     * 删除最近一条有效缴费，并把有效期退回这条记录里的缴费前日期。
     * 当前有效期如果已经被人改过，或者后面还有更新的缴费，就不退。
     */
    public function void(Payment $payment): void
    {
        DB::transaction(function () use ($payment): void {
            $locked = Payment::query()->whereKey($payment->id)->lockForUpdate()->first();

            if ($locked === null) {
                throw new PaymentException('缴费记录不存在');
            }

            if ((int) $locked->status !== Payment::STATUS_VALID) {
                throw new PaymentException('只能删除有效的缴费记录');
            }

            $locked->load('feeStandard:id,charge_method');
            $periodic = $locked->feeStandard === null || ChargeRule::periodic((string) $locked->feeStandard->charge_method);

            if ($periodic && $locked->valid_until === null) {
                throw new PaymentException('这条缴费没有有效期，不能回退');
            }

            $subject = $this->lockSubject((string) $locked->subject_type, (int) $locked->subject_id);
            $latestId = Payment::query()
                ->where('subject_type', $locked->subject_type)
                ->where('subject_id', $locked->subject_id)
                ->where('status', Payment::STATUS_VALID)
                ->orderByDesc('id')
                ->lockForUpdate()
                ->value('id');

            if ((int) $latestId !== (int) $locked->id) {
                throw new PaymentException('只能删除该对象最近一条缴费');
            }

            if ($periodic) {
                $current = ChargeSubject::readValidity($subject);
                $restored = $locked->valid_until->toDateString();

                if ($current !== $restored) {
                    throw new PaymentException('有效期已变动，不能回退');
                }

                $column = ChargeSubject::validityAttribute((string) $locked->subject_type);
                $previous = $locked->previous_valid_until?->toDateString();
                $subject->update([$column => $previous]);
            }

            $locked->update(['status' => Payment::STATUS_INVALID]);
        });
    }

    private function lockSubject(string $type, int $id): Model
    {
        $class = ChargeSubject::modelClass($type);

        if ($class === null) {
            throw new PaymentException('类型只能是房屋、车辆或门面房');
        }

        $subject = $class::query()->whereKey($id)->lockForUpdate()->first();

        if ($subject === null) {
            throw new PaymentException('缴费对象不存在');
        }

        return $subject;
    }

    private function area(Model $subject): ?string
    {
        $area = $subject->getAttribute('area');

        return $area === null || $area === '' ? null : (string) $area;
    }

    private function money(string $value): string
    {
        return number_format((float) $value, 2, '.', '');
    }
};
