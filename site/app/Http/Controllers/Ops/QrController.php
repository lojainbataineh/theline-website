<?php

namespace App\Http\Controllers\Ops;

use App\Enums\SalesUnitKind;
use App\Http\Controllers\Controller;
use App\Models\SalesUnit;
use App\Shop\QrCode;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

/**
 * Printable QR cards for every active sales unit, in the platform's link format (?table=…&source=qr).
 */
class QrController extends Controller
{
    public function index(): View
    {
        $kindOrder = array_flip(array_map(fn (SalesUnitKind $kind): string => $kind->value, SalesUnitKind::cases()));

        $units = SalesUnit::where('active', true)->orderBy('number')->get()
            ->sortBy(fn (SalesUnit $unit): int => $kindOrder[$unit->kind->value], SORT_NUMERIC, false)
            ->map(fn (SalesUnit $unit): array => [
                'unit' => $unit,
                'url' => $unit->qrUrl(),
                'svg' => QrCode::svg($unit->qrUrl()),
            ])
            ->groupBy(fn (array $card): string => $card['unit']->kind->value);

        return view('ops.qr', ['groups' => $units]);
    }

    /**
     * One unit's QR as an SVG file, for print shops.
     */
    public function download(SalesUnit $salesUnit): Response
    {
        return response(QrCode::svg($salesUnit->qrUrl(), xmlHeader: true), 200, [
            'Content-Type' => 'image/svg+xml',
            'Content-Disposition' => 'attachment; filename="theline-qr-'.Str::slug($salesUnit->code).'.svg"',
        ]);
    }
}
