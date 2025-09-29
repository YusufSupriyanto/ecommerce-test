<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Support\Facades\Log;

class WebhookController extends Controller
{
    /**
     * Handle Midtrans webhook notification
     */
    public function handle(Request $request)
    {
        // Ambil payload
        $data = $request->all();
        Log::info('Midtrans webhook received', $data);

        if (!isset($data['order_id']) || !isset($data['transaction_status'])) {
            return response()->json(['message' => 'Invalid payload'], 400);
        }

        $order_id = $data['order_id'];
        $status   = $data['transaction_status']; // capture, settlement, pending, deny, cancel, expire


        if (strpos($order_id, '_') !== false) {
            $parts    = explode('_', $order_id);
            $order_id = end($parts);
        }


        $order = Order::where('order_number', $order_id)->first();
        if (!$order) {
            Log::error('Webhook: Order not found', ['order_id' => $order_id]);
            return response()->json(['message' => 'Order not found'], 404);
        }


        $payment = $order->payments()->first();
        if (!$payment) {
            $payment = new Payment();
            $payment->order_id = $order->id;
        }


        $payment->provider = 'midtrans';
        $payment->provider_payment_id = $data['order_id'];


        if (in_array($status, ['capture', 'settlement'])) {
            $payment->status = 'paid';
            $order->status   = 'paid';
        } elseif (in_array($status, ['deny', 'expire', 'cancel'])) {
            $payment->status = 'failed';
            $order->status   = 'failed';
        } else { // pending, etc
            $payment->status = 'pending';
            $order->status   = 'pending';
        }


        $payment->payload = $data;

        // Simpan ke database
        try {
            $payment->save();
            $order->save();
        } catch (\Exception $e) {
            Log::error('Webhook save error', ['exception' => $e]);
            return response()->json(['message' => 'Failed to update DB'], 500);
        }

        return response()->json(['success' => true]);
    }
}
