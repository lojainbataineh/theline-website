<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

/**
 * «فروعنا» for the app: the shop's branches with every field of the web admin's form (BranchResource) and its
 * limits (Branch::rules). Owner only (route group and BranchPolicy). A switched-off branch leaves the site.
 */
class BranchController extends Controller
{
    public function index(): JsonResponse
    {
        Gate::authorize('viewAny', Branch::class);

        return response()->json(['data' => Branch::query()->orderBy('sort')->orderBy('id')->get()->map(fn (Branch $b): array => $this->row($b))->values()]);
    }

    public function store(Request $request): JsonResponse
    {
        Gate::authorize('create', Branch::class);
        $data = $request->validate(Branch::rules());
        $data['sort'] ??= (int) Branch::max('sort') + 1;
        $data['active'] ??= true;

        return response()->json(['data' => $this->row(Branch::create($data))], 201);
    }

    public function update(Request $request, Branch $branch): JsonResponse
    {
        Gate::authorize('update', $branch);
        $branch->update($request->validate(Branch::rules()));

        return response()->json(['data' => $this->row($branch)]);
    }

    /** The quick switch on the list row. */
    public function active(Request $request, Branch $branch): JsonResponse
    {
        Gate::authorize('update', $branch);
        $branch->update($request->validate(['active' => ['required', 'boolean']]));

        return response()->json(['data' => $this->row($branch)]);
    }

    public function image(Request $request, Branch $branch): JsonResponse
    {
        Gate::authorize('update', $branch);
        $request->validate(['image' => ['required', 'image', 'max:4096']]);
        $branch->update(['image' => Storage::disk('site_images')->putFile('images/uploads/branches', $request->file('image'))]);

        return response()->json(['data' => $this->row($branch)]);
    }

    public function destroy(Branch $branch): JsonResponse
    {
        Gate::authorize('delete', $branch);
        $branch->delete();

        return response()->json(['ok' => true]);
    }

    /** @return array<string, mixed> */
    private function row(Branch $b): array
    {
        return [
            'id' => $b->id,
            'name_ar' => $b->name_ar,
            'name_en' => $b->name_en,
            'name' => $b->tr('name'),
            'address_ar' => $b->address_ar,
            'address_en' => $b->address_en,
            'hours_ar' => $b->hours_ar,
            'hours_en' => $b->hours_en,
            'phone' => $b->phone,
            'lat' => $b->lat,
            'lng' => $b->lng,
            'map_url' => $b->mapUrl(),
            'image_url' => $b->imageUrl() ? url($b->imageUrl()) : null,
            'sort' => $b->sort,
            'active' => $b->active,
        ];
    }
}
