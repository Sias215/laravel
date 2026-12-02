<?php

namespace App\Services;

use App\Exceptions\PaymentException;
use App\Models\Payment;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;

class ReceiptService
{
    /**
     * 生成收据 PDF，保存到本地 storage，并写回编号和路径。
     */
    public function store(Payment $payment): Payment
    {
        $fontPath = resource_path('fonts/NotoSansSC-Regular.otf');

        if (! is_file($fontPath)) {
            throw new PaymentException('收据字体文件不存在');
        }

        $this->prepareFontDirectory();
        $payment->load(['house.building', 'admin', 'bills.feeStandard']);

        $receiptNo = $this->receiptNo($payment);
        $relativePath = 'receipts/'.$payment->paid_at->format('Y/m').'/'.$receiptNo.'.pdf';
        $pdf = Pdf::loadView('receipts.payment', $this->viewData($payment, $receiptNo, $fontPath))
            ->setPaper('a4')
            ->setOption('isRemoteEnabled', false)
            ->setOption('defaultFont', 'receipt')
            ->setOption('enable_font_subsetting', true)
            ->setOption('chroot', base_path());

        $pdf->getDomPDF()->getFontMetrics()->registerFont([
            'family' => 'receipt',
            'style' => 'normal',
            'weight' => 'normal',
        ], $fontPath);

        $binary = $pdf->output();

        Storage::disk('local')->put($relativePath, $binary);

        $payment->forceFill([
            'receipt_no' => $receiptNo,
            'receipt_path' => $relativePath,
        ])->save();

        return $payment;
    }

    /**
     * dompdf 会把字体度量写到 storage/fonts，目录不存在时中文无法嵌入。
     */
    private function prepareFontDirectory(): void
    {
        $directory = storage_path('fonts');

        if (! is_dir($directory)) {
            mkdir($directory, 0755, true);
        }
    }

    /**
     * 编号按缴费日期和记录 ID 生成，同一天内不会重复。
     */
    private function receiptNo(Payment $payment): string
    {
        return 'SJ'.$payment->paid_at->format('Ymd').str_pad((string) $payment->id, 6, '0', STR_PAD_LEFT);
    }

    /**
     * @return array<string, mixed>
     */
    private function viewData(Payment $payment, string $receiptNo, string $fontPath): array
    {
        $house = $payment->house;
        $buildingName = $house->building?->name;
        $houseText = trim(implode(' ', array_filter([
            $buildingName,
            $house->unit,
            $house->floor.'层',
            $house->room_number,
        ])));

        $lines = [];
        $payable = '0.00';

        foreach ($payment->bills->sortBy([['year', 'asc'], ['month', 'asc'], ['id', 'asc']]) as $bill) {
            $amount = number_format((float) $bill->amount, 2, '.', '');
            $payable = function_exists('bcadd')
                ? bcadd($payable, $amount, 2)
                : number_format(((float) $payable) + ((float) $amount), 2, '.', '');
            $lines[] = [
                'name' => $bill->feeStandard?->name ?? '费用',
                'period' => sprintf('%d年%d月', $bill->year, $bill->month),
                'amount' => $amount,
            ];
        }

        return [
            'fontPath' => str_replace('\\', '/', $fontPath),
            'communityName' => (string) config('property.community_name'),
            'receiptNo' => $receiptNo,
            'paidAt' => $payment->paid_at->format('Y-m-d H:i:s'),
            'houseText' => $houseText,
            'ownerName' => $house->owner_name ?: '—',
            'paymentMethod' => $this->methodLabel($payment->payment_method),
            'operator' => $payment->admin?->name ?: '系统',
            'lines' => $lines,
            'payable' => $payable,
            'received' => number_format((float) $payment->amount, 2, '.', ''),
        ];
    }

    private function methodLabel(string $method): string
    {
        return match ($method) {
            Payment::METHOD_CASH => '现金',
            Payment::METHOD_WECHAT => '微信',
            Payment::METHOD_ALIPAY => '支付宝',
            Payment::METHOD_BANK => '银行转账',
            default => '其他',
        };
    }
}
