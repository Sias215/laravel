<?php

namespace App\Services;

use App\Exceptions\PaymentException;
use App\Models\Bill;
use App\Models\FeeStandard;
use App\Models\House;
use App\Models\Payment;
use App\Support\ChargeSubject;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Support\Facades\Storage;

class ReceiptService
{
    /** 三等分连续纸，一截 241mm × 93mm。 */
    public const PAPER_WIDTH_MM = 241.0;

    public const PAPER_HEIGHT_MM = 93.0;

    public function __construct(private readonly PeriodCharge $charges) {}

    /**
     * 生成收据 PDF，保存到本地 storage，并写回编号和路径。
     */
    public function store(Payment $payment, ?string $periodStart = null, ?string $periodEnd = null): Payment
    {
        $fontPath = resource_path('fonts/NotoSansSC-Regular.ttf');

        if (! is_file($fontPath)) {
            throw new PaymentException('收据字体文件不存在');
        }

        $this->prepareFontDirectory();
        $payment->load(['admin', 'bills.feeStandard']);
        $payment->loadMorph('subject', [
            House::class => ['building'],
        ]);

        $receiptNo = $this->receiptNo($payment);
        $relativePath = 'receipts/'.$payment->paid_at->format('Y/m').'/'.$receiptNo.'.pdf';
        $pdf = Pdf::loadView('receipts.payment', $this->viewData($payment, $receiptNo, $fontPath, $periodStart, $periodEnd))
            ->setPaper([0, 0, $this->paperPoints(self::PAPER_WIDTH_MM), $this->paperPoints(self::PAPER_HEIGHT_MM)])
            ->setOption('isRemoteEnabled', false)
            ->setOption('defaultFont', 'receipt')
            ->setOption('enable_font_subsetting', true)
            ->setOption('chroot', base_path());

        $metrics = $pdf->getDomPDF()->getFontMetrics();

        foreach (['normal', 'bold'] as $weight) {
            $metrics->registerFont([
                'family' => 'receipt',
                'style' => 'normal',
                'weight' => $weight,
            ], $fontPath);
        }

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
    private function viewData(Payment $payment, string $receiptNo, string $fontPath, ?string $periodStart = null, ?string $periodEnd = null): array
    {
        $header = ChargeSubject::describe((string) $payment->subject_type, $payment->subject);
        $method = $this->methodLabel($payment->payment_method);
        $lines = $this->lines($payment, $this->periodDate($periodStart), $this->periodDate($periodEnd));
        $payable = '0.00';

        foreach ($lines as $line) {
            $payable = $this->add($payable, str_replace(',', '', $line['payable']));
        }

        $received = $this->money((string) $payment->amount);
        $kind = ChargeSubject::receiptKind((string) $payment->subject_type);

        return [
            'fontPath' => str_replace('\\', '/', $fontPath),
            'paperWidthMm' => self::PAPER_WIDTH_MM,
            'paperHeightMm' => self::PAPER_HEIGHT_MM,
            'title' => config('property.community_name').$kind.'电子收款凭证',
            'receiptNo' => $receiptNo,
            'codeLabel' => $header['code_label'],
            'code' => $header['code'],
            'metricLabel' => $header['metric_label'],
            'metric' => $header['metric'],
            'nameLabel' => $header['name_label'],
            'name' => $header['name'],
            'paymentMethod' => $method,
            'issuedOn' => $payment->paid_at->format('Y-m-d'),
            'operator' => $payment->admin?->name ?: '',
            'remark' => $payment->remark ?: '',
            'lines' => $lines,
            'payable' => $this->grouped($payable),
            'payableChinese' => $this->chineseAmount($payable),
            'received' => $this->grouped($received),
            'receivedChinese' => $this->chineseAmount($received),
        ];
    }

    /**
     * 同一收费项目合并成一行，时段取最早月初到最晚月末。
     *
     * @return list<array<string, string>>
     */
    private function lines(Payment $payment, ?Carbon $periodStart, ?Carbon $periodEnd): array
    {
        $groups = [];

        foreach ($payment->bills->sortBy([['year', 'asc'], ['month', 'asc'], ['id', 'asc']]) as $bill) {
            $key = (string) $bill->fee_standard_id;

            if (! isset($groups[$key])) {
                $groups[$key] = [
                    'name' => $bill->feeStandard?->name ?? '费用',
                    'standard' => $bill->feeStandard,
                    'bills' => [],
                ];
            }

            $groups[$key]['bills'][] = $bill;
        }

        $lines = [];

        foreach ($groups as $group) {
            /** @var list<Bill> $bills */
            $bills = $group['bills'];
            $first = $bills[0];
            $last = $bills[array_key_last($bills)];
            $start = $periodStart ?? Carbon::create($first->year, $first->month, 1);
            $end = $periodEnd ?? Carbon::create($last->year, $last->month, 1)->endOfMonth();
            $payable = '0.00';
            $received = '0.00';

            foreach ($bills as $bill) {
                $payable = $this->add($payable, $this->money((string) $bill->amount));
                $received = $this->add($received, $this->money((string) ($bill->pivot->amount ?? $bill->amount)));
            }

            $usage = $this->usage($group['standard'], $first);
            $unitPrice = $this->unitPrice($group['standard']);

            if ($periodStart !== null && $periodEnd !== null) {
                $payable = $this->charges->forBills(collect($bills), $periodStart, $periodEnd);
            }

            $lines[] = [
                'name' => $group['name'],
                'period' => $start->format('Ymd').'-'.$end->format('Ymd'),
                'usage' => $usage === '' ? '' : $usage.'（㎡）',
                'unit_price' => $unitPrice === '' ? '' : $unitPrice.'元/㎡/月',
                'payable' => $payable,
                'late_fee' => '0.00',
                'received' => $this->grouped($received),
            ];
        }

        return $lines;
    }

    private function usage(?FeeStandard $standard, Bill $bill): string
    {
        if ($standard?->charge_method === FeeStandard::CHARGE_AREA && $bill->area !== null) {
            return $this->money((string) $bill->area);
        }

        return '';
    }

    private function unitPrice(?FeeStandard $standard): string
    {
        if ($standard === null) {
            return '';
        }

        $price = $standard->charge_method === FeeStandard::CHARGE_FIXED
            ? $standard->fixed_amount
            : $standard->unit_price;

        return $price === null ? '' : $this->money((string) $price);
    }

    private function money(string $amount): string
    {
        return number_format((float) $amount, 2, '.', '');
    }

    private function grouped(string $amount): string
    {
        return number_format((float) $amount, 2, '.', ',');
    }

    private function add(string $left, string $right): string
    {
        if (function_exists('bcadd')) {
            return bcadd($left, $right, 2);
        }

        return $this->money((string) (((float) $left) + ((float) $right)));
    }

    /**
     * 人民币大写。零金额写成「零」，有角无分时以「整」收尾。
     */
    private function chineseAmount(string $amount): string
    {
        $amount = $this->money($amount);

        if ($amount === '0.00') {
            return '零';
        }

        [$yuan, $cent] = explode('.', $amount);
        $text = ((int) $yuan) > 0 ? $this->chineseInteger((int) $yuan).'元' : '';
        $jiao = (int) $cent[0];
        $fen = (int) $cent[1];
        $digits = ['零', '壹', '贰', '叁', '肆', '伍', '陆', '柒', '捌', '玖'];

        if ($jiao === 0 && $fen === 0) {
            return $text.'整';
        }

        if ((int) $yuan > 0 && $jiao === 0) {
            $text .= '零';
        }

        if ($jiao > 0) {
            $text .= $digits[$jiao].'角';
        }

        if ($fen > 0) {
            return $text.$digits[$fen].'分';
        }

        return $text.'整';
    }

    private function chineseInteger(int $number): string
    {
        $digits = ['零', '壹', '贰', '叁', '肆', '伍', '陆', '柒', '捌', '玖'];
        $units = ['', '拾', '佰', '仟'];
        $sections = ['', '万', '亿'];
        $result = '';
        $needZero = false;
        $sectionIndex = 0;

        while ($number > 0) {
            $section = $number % 10000;

            if ($needZero) {
                $result = '零'.$result;
            }

            if ($section !== 0) {
                $result = $this->chineseSection($section, $digits, $units).$sections[$sectionIndex].$result;
            }

            $needZero = $section > 0 && $section < 1000;
            $number = intdiv($number, 10000);
            $sectionIndex++;
        }

        return $result;
    }

    /**
     * @param  list<string>  $digits
     * @param  list<string>  $units
     */
    private function chineseSection(int $section, array $digits, array $units): string
    {
        $text = '';
        $zero = true;

        for ($i = 0; $i < 4; $i++) {
            $digit = $section % 10;

            if ($digit === 0) {
                if (! $zero) {
                    $zero = true;
                    $text = '零'.$text;
                }
            } else {
                $zero = false;
                $text = $digits[$digit].$units[$i].$text;
            }

            $section = intdiv($section, 10);
        }

        return $text;
    }

    private function paperPoints(float $millimeters): float
    {
        return $millimeters * 72 / 25.4;
    }

    private function methodLabel(string $method): string
    {
        return Payment::methods()[$method] ?? '其他';
    }

    private function periodDate(?string $value): ?Carbon
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        return Carbon::parse($value)->startOfDay();
    }
}
