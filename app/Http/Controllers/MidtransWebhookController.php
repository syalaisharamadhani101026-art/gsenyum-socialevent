<?php

namespace App\Http\Controllers;

use App\Exceptions\PaymentProblem;
use App\Models\PaymentAttempt;
use App\Support\MidtransGateway;
use App\Support\Payments;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MidtransWebhookController extends Controller
{
    public function __invoke(Request $request, MidtransGateway $gateway, Payments $payments): JsonResponse
    {
        try {
            if (! $gateway->validSignature($request->all())) {
                return response()->json(['message' => 'Signature tidak valid.'], 403);
            }
        } catch (PaymentProblem) {
            return response()->json(['message' => 'Konfigurasi Sandbox belum siap.'], 503);
        }
        $attempt = PaymentAttempt::where('order_id', $request->input('order_id'))->first();
        if (! $attempt) {
            return response()->json(['message' => 'Transaksi tidak ditemukan.'], 404);
        }
        try {
            $payments->assertMatches($attempt, $request->all());
            $payments->reconcile($attempt);
        } catch (PaymentProblem) {
            return response()->json(['message' => 'Pembayaran belum dapat diverifikasi.'], 422);
        }

        return response()->json(['message' => 'Notifikasi diperiksa melalui backend.']);
    }
}
