<?php

namespace App\Http\Controllers;

use App\Models\OrderItem;
use Illuminate\Http\Request;
use App\Models\Order;
use App\Models\Payment;
use Midtrans\Snap;
use Midtrans\Config;

class PaymentController extends Controller
{
    public function createPayment(Request $request)
    {
        $request->validate([
            'order_id' => 'required|uuid|exists:orders,id',
        ]);

        $order = Order::find($request->order_id);
        $payment = $order->payments()->first();

        if ($payment && $payment->status === 'paid') {
            return response()->json([
                'success'=>false,
                'message'=>'Payment already completed',
            ], 400);
        }

        // Konfigurasi Midtrans
        Config::$serverKey = env('MIDTRANS_SERVER_KEY');
        Config::$isProduction = false;
        Config::$isSanitized = true;
        Config::$is3ds = true;

        $order_number = 'ORD-' . strtoupper(substr($order->id, 0, 8));

        $transaction_details = [
            'order_id'     => $order->order_number,
            'gross_amount' => (int) round($order->total)
        ];

        $order_items = OrderItem::where('order_id', $request->order_id)->get();

        $items = [];
        foreach($order_items as $item){
            $items[] = [
                'id' => $item->product_id,
                'price' => (int) round($item->price),
                'quantity' => $item->quantity,
                'name' => $item->product->name
            ];
        }

        $params = [
            'transaction_details' => $transaction_details,
            'item_details' => $items,
            'customer_details' => [
                'email' => $order->user->email,
                'first_name' => $order->user->name
            ]
        ];

        // Buat transaction langsung agar dapat URL
        $transaction = Snap::createTransaction($params);

        $snapToken = $transaction->token;
        $snapUrl   = $transaction->redirect_url;

        // Update / simpan payment record
        if (!$payment) {
            $payment = new Payment();
            $payment->order_id = $order->order_number;
        }

        $payment->provider = 'midtrans';
        $payment->provider_payment_id = $order_number;
        $payment->status = 'pending';
        $payment->payload = $params;
        $payment->save();

        return response()->json([
            'success' => true,
            'message' => 'Payment token created',
            'data' => [
                'snap_token'   => $snapToken,
                'redirect_url' => $snapUrl
            ]
        ]);
    }

    public function status($order_id)
    {
        $order = Order::find($order_id);
        $payment = $order->payments()->first();

        if (!$payment) {
            return response()->json([
                'success'=>false,
                'message'=>'Payment not found'
            ], 404);
        }

        return response()->json([
            'success'=>true,
            'message'=>'Payment status retrieved',
            'data'=>[
                'status'=>$payment->status,
                'payload'=>$payment->payload
            ]
        ]);
    }
}
