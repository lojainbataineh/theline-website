<?php

namespace App\Shop;

use App\Models\Order;
use App\Models\OrderLine;
use Illuminate\Database\Eloquent\Builder;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The orders list as CSV (platform: export CSV / Excel). UTF-8 with a byte-order mark so Excel shows Arabic.
 */
final class OrdersCsv
{
    public static function download(Builder $query): StreamedResponse
    {
        $locale = app()->getLocale();

        return response()->streamDownload(function () use ($query, $locale): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, self::headings($locale));

            $query->clone()->with(['lines', 'salesUnit'])->chunk(200, function ($orders) use ($out, $locale): void {
                foreach ($orders as $order) {
                    fputcsv($out, self::row($order, $locale));
                }
            });

            fclose($out);
        }, 'theline-orders-'.now()->format('Y-m-d-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * @return list<string>
     */
    private static function headings(string $locale): array
    {
        return array_map(fn (string $key): string => __('admin.order.'.$key, [], $locale), [
            'number', 'created_at', 'status', 'channel', 'sales_unit', 'table_code', 'customer', 'phone', 'address',
            'car', 'payment_method', 'payment_status', 'payment_reference', 'subtotal', 'delivery_fee', 'people', 'person_fee', 'discount',
            'total', 'lines', 'notes', 'reference',
        ]);
    }

    /**
     * @return list<string|int|float|null>
     */
    private static function row(Order $order, string $locale): array
    {
        $address = $order->address ?? [];

        return [
            $order->number,
            $order->created_at->format('Y-m-d H:i'),
            $order->status->label($locale),
            $order->channel->label($locale),
            $order->sales_unit_name,
            $order->table_code,
            $order->customer_name,
            $order->customer_phone,
            collect([$address['building'] ?? null, $address['street'] ?? null, $address['apartment'] ?? null, $address['floor'] ?? null, $address['directions'] ?? null])->filter()->implode(', '),
            $order->car_type ? $order->car_type.' / '.$order->car_color : null,
            $order->payment_method->label($locale),
            $order->payment_status->label($locale),
            $order->payment_reference,
            (float) $order->subtotal,
            (float) $order->delivery_fee,
            $order->people,
            (float) $order->person_fee,
            (float) $order->discount,
            (float) $order->total,
            $order->lines->map(fn (OrderLine $line): string => $line->qty.'× '.($locale === 'en' ? $line->name_en : $line->name_ar)
                .(($options = $line->optionsText($locale)) ? ' ('.$options.')' : '')
                .($line->note ? ' — '.$line->note : ''))->implode(' | '),
            $order->notes,
            $order->reference,
        ];
    }
}
