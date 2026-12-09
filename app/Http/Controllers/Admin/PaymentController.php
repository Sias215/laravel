<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\PaymentException;
use App\Http\Requests\Admin\StorePaymentRequest;
use App\Models\Admin;
use App\Models\Payment;
use App\Services\PaymentService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PaymentController extends AdminController
{
    /**
     * 缴纳一张或多张未缴费账单。
     */
    public function store(StorePaymentRequest $request, PaymentService $payments): JsonResponse
    {
        $admin = $request->user();

        try {
            $payment = $payments->pay(
                array_map('intval', $request->validated('bill_ids')),
                (string) $request->validated('amount'),
                (string) $request->validated('payment_method'),
                $request->validated('remark'),
                $admin instanceof Admin ? $admin : null,
                $request->validated('period_start'),
                $request->validated('period_end'),
            );
        } catch (PaymentException $exception) {
            return ApiResponse::error($exception->getMessage());
        }

        return ApiResponse::success($payment, '缴费成功', 201);
    }

    /**
     * 下载某次缴费已经生成的 PDF 收据。
     */
    public function receipt(Payment $payment): StreamedResponse|JsonResponse
    {
        if ($payment->receipt_path === null || ! Storage::disk('local')->exists($payment->receipt_path)) {
            return ApiResponse::error('收据文件不存在', 404);
        }

        return Storage::disk('local')->download(
            $payment->receipt_path,
            $payment->receipt_no.'.pdf',
            ['Content-Type' => 'application/pdf']
        );
    }
}
