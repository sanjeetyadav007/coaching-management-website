<?php

namespace App\Services;

use App\Models\FeePayment;
use Barryvdh\DomPDF\Facade\Pdf;

/** Fee receipt PDF generation (Dompdf). */
class ReceiptService
{
    public static function receiptPdf(FeePayment $payment)
    {
        $payment->load(['student', 'school', 'allocations.feeDemand']);
        $html = view('fees.receipt-pdf', ['payment' => $payment])->render();

        return Pdf::loadHTML($html)->setPaper('a4')->download('receipt-'.$payment->receipt_no.'.pdf');
    }

    public static function receiptHtml(FeePayment $payment): string
    {
        $payment->load(['student', 'school', 'allocations.feeDemand']);

        return view('fees.receipt-pdf', ['payment' => $payment])->render();
    }
}
