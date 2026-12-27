<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\SalesUnitKind;
use App\Http\Controllers\Controller;
use App\Http\Resources\V1\SalesUnitResource;
use App\Models\SalesUnit;
use App\Shop\QrCode;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * Tables and street units with their QR cards (the web admin's "Sales units"). Owner only (route middleware and
 * SalesUnitPolicy). The code, name and QR link follow the kind and number, as in the web admin; a unit with orders
 * cannot be deleted, only switched off.
 */
class SalesUnitController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return SalesUnitResource::collection(SalesUnit::withCount('orders')->orderBy('kind')->orderBy('number')->get());
    }

    public function store(Request $request): SalesUnitResource
    {
        Gate::authorize('create', SalesUnit::class);
        $unit = SalesUnit::create($this->validated($request));

        return new SalesUnitResource($unit->refresh()->loadCount('orders'));
    }

    public function update(Request $request, SalesUnit $salesUnit): SalesUnitResource
    {
        Gate::authorize('update', $salesUnit);
        $salesUnit->update($this->validated($request, $salesUnit));

        return new SalesUnitResource($salesUnit->loadCount('orders'));
    }

    public function destroy(SalesUnit $salesUnit): Response
    {
        abort_if($salesUnit->orders()->exists(), 409, __('admin.sales_unit.has_orders'));
        Gate::authorize('delete', $salesUnit);
        $salesUnit->delete();

        return response()->noContent();
    }

    /**
     * The QR code of the unit's link (the same code the web admin shows and prints): SVG, or with ?format=rows the
     * modules as rows of 0/1 for the app to draw.
     */
    public function qr(Request $request, SalesUnit $salesUnit): Response|JsonResponse
    {
        if ($request->query('format') === 'rows') {
            return response()->json(['url' => $salesUnit->qrUrl(), 'rows' => QrCode::rows($salesUnit->qrUrl())]);
        }

        return response(QrCode::svg($salesUnit->qrUrl(), true), 200, ['Content-Type' => 'image/svg+xml']);
    }

    /**
     * The web admin's form rules: kind, a number from 1 to 999 unique per kind, active.
     *
     * @return array{kind?: string, number?: int, active?: bool}
     */
    private function validated(Request $request, ?SalesUnit $unit = null): array
    {
        $creating = $unit === null;
        $kind = $request->input('kind', $unit?->kind->value);

        return $request->validate([
            'kind' => [$creating ? 'required' : 'sometimes', Rule::enum(SalesUnitKind::class)],
            'number' => [
                $creating ? 'required' : 'sometimes', 'integer', 'min:1', 'max:999',
                Rule::unique('sales_units', 'number')->where('kind', $kind)->ignore($unit?->id),
            ],
            'active' => ['sometimes', 'boolean'],
        ], ['number.unique' => __('admin.sales_unit.exists')]);
    }
}
