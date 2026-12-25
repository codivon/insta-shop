<?php

namespace App\Support;

use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Shop;
use Symfony\Component\HttpFoundation\Response;

/**
 * Seller data export (v0.53.0) — «حفظ اطلاعات فروشنده»: even after the
 * subscription expires the seller can always download their catalog and
 * orders as CSV. Shared by the expired banner (Seller\Home), the shop page
 * (ShopIndex) and the orders page (OrdersPage).
 *
 * UTF-8 BOM first (Excel renders Persian correctly), formula-injection
 * guarded through Csv::row.
 */
class SellerExport
{
    public static function productsResponse(Shop $shop): Response
    {
        $products = Product::query()
            ->where('shop_id', $shop->id)
            ->withCount('variants')
            ->orderByDesc('id')
            ->get();

        return response()->streamDownload(function () use ($products) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['id', 'name', 'type', 'status', 'price', 'compare_at_price', 'stock', 'variants', 'special', 'created_at']);

            foreach ($products as $product) {
                fputcsv($out, Csv::row([
                    $product->id,
                    $product->name,
                    $product->type,
                    $product->status,
                    (int) $product->price,
                    $product->compare_at_price !== null ? (int) $product->compare_at_price : '',
                    (int) $product->stock,
                    (int) $product->variants_count,
                    $product->is_special ? 'yes' : 'no',
                    $product->created_at?->format('Y-m-d H:i'),
                ]));
            }

            fclose($out);
        }, 'mallona-products-'.now()->format('Ymd-His').'.csv');
    }

    public static function ordersResponse(Shop $shop): Response
    {
        $rows = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->leftJoin('customers', 'customers.id', '=', 'orders.customer_id')
            ->where('order_items.shop_id', $shop->id)
            ->orderByDesc('orders.id')
            ->get([
                'orders.id as order_id',
                'orders.status',
                'orders.created_at',
                'orders.paid_at',
                'orders.total_amount',
                'customers.full_name as customer_name',
                'order_items.product_name',
                'order_items.quantity',
                'order_items.unit_price',
            ]);

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['order_id', 'status', 'created_at', 'paid_at', 'order_total', 'customer', 'product', 'quantity', 'unit_price', 'line_total']);

            foreach ($rows as $row) {
                fputcsv($out, Csv::row([
                    $row->order_id,
                    $row->status,
                    $row->created_at?->format('Y-m-d H:i'),
                    $row->paid_at?->format('Y-m-d H:i'),
                    (int) $row->total_amount,
                    (string) $row->customer_name,
                    $row->product_name,
                    (int) $row->quantity,
                    (int) $row->unit_price,
                    (int) $row->unit_price * (int) $row->quantity,
                ]));
            }

            fclose($out);
        }, 'mallona-orders-'.now()->format('Ymd-His').'.csv');
    }
}
