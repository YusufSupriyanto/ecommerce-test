<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Product;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use JWTAuth;
use Illuminate\Support\Facades\Http;

class CheckoutController extends Controller
{
    public function checkout(Request $request)
    {
        try {
            $user = JWTAuth::parseToken()->authenticate();

            $request->validate([
                'products' => 'required|array|min:1',
                'products.*.id' => 'required|uuid|exists:products,id',
                'products.*.quantity' => 'required|integer|min:1',
            ]);

            DB::beginTransaction();

            // Hitung total dan cek stock
            $total = 0;
            foreach ($request->products as $item) {
                $product = Product::find($item['id']);
                if ($product->stock < $item['quantity']) {
                    return response()->json([
                        'success'=>false,
                        'message'=>"Product {$product->name} stock not enough",
                        'errors'=>null
                    ], 400);
                }
                $total += $product->price * $item['quantity'];
            }

            // Buat order
            $order = Order::create([
                'id' => Str::uuid(),
                'user_id' => $user->id,
                'total' => $total,
                'status' => 'pending'
            ]);

            // Buat order items & kurangi stock
            foreach ($request->products as $item) {
                $product = Product::find($item['id']);
                OrderItem::create([
                    'id' => Str::uuid(),
                    'order_id' => $order->id,
                    'product_id' => $product->id,
                    'quantity' => $item['quantity'],
                    'price' => $product->price
                ]);
                $product->decrement('stock', $item['quantity']);
            }

            // Buat payment record pending
            $payment = Payment::create([
                'id' => Str::uuid(),
                'order_id' => $order->id,
                'provider' => 'midtrans',
                'status' => 'pending'
            ]);

            DB::commit();

            return response()->json([
                'success'=>true,
                'message'=>'Checkout created successfully',
                'data'=>[
                    'order_id'=>$order->id,
                    'total'=>$total,
                    'payment_id'=>$payment->id
                ]
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success'=>false,
                'message'=>'Something went wrong',
                'errors'=>$e->getMessage()
            ], 500);
        }
    }

    public function history(Request $request)
    {
        try {
            $user = JWTAuth::parseToken()->authenticate();

            $orders = Order::with(['items.product'])
                ->where('user_id', $user->id)
                ->orderBy('created_at', 'desc')
                ->get();

            if ($orders->isEmpty()) {
                return response()->json([
                    'success' => true,
                    'message' => 'No orders found',
                    'data'    => []
                ]);
            }

            $data = $orders->map(function ($order) {
                return [
                    'order_id'    => $order->id,
                    'order_number'=> $order->order_number ?? null,
                    'status'      => $order->status,
                    'total'       => $order->total,
                    'created_at'  => $order->created_at->toDateTimeString(),
                    'items'       => $order->items->map(function ($item) {
                        return [
                            'product_id'   => $item->product->id ?? null,
                            'product_name' => $item->product->name ?? 'Unknown',
                            'price'        => $item->price,
                            'quantity'     => $item->quantity,
                        ];
                    })
                ];
            });

            return response()->json([
                'success' => true,
                'message' => 'Order history retrieved successfully',
                'data'    => $data
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success'=>false,
                'message'=>'Something went wrong',
                'errors'=>$e->getMessage()
            ], 500);
        }
    }
}
