<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\V1\CategoryResource;
use App\Models\Category;
use App\Shop\CategoryRules;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/**
 * Categories from the dashboard app's admin tab, owner only (CategoryPolicy), with the web admin's rules
 * (CategoryRules). The menu reads categories fresh on every request, so a change shows there at once.
 */
class CategoryController extends Controller
{
    /**
     * Every category in the menu's order (hidden ones included, those without an order last), with its product
     * count, and the order a new category gets.
     */
    public function index(): JsonResponse
    {
        $this->check('viewAny', Category::class);

        $categories = Category::query()->withCount(['sectionProducts', 'products'])
            ->orderByRaw('sort is null')->orderBy('sort')->orderBy('id')->get();

        return response()->json([
            'data' => CategoryResource::collection($categories),
            'next_sort' => CategoryRules::nextSort(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $this->check('create', Category::class);

        $data = $request->validate(CategoryRules::rules(), CategoryRules::messages());
        $category = Category::create([
            ...$data,
            'visible' => $data['visible'] ?? true,
            'sort' => array_key_exists('sort', $data) && $data['sort'] !== null ? $data['sort'] : CategoryRules::nextSort(),
        ]);

        return (new CategoryResource($category->loadCount(['sectionProducts', 'products'])))->response()->setStatusCode(201);
    }

    /**
     * Changes only the fields sent.
     */
    public function update(Request $request, Category $category): CategoryResource
    {
        $this->check('update', $category);

        $category->update($request->validate(CategoryRules::rules($category, partial: true), CategoryRules::messages()));

        return new CategoryResource($category->loadCount(['sectionProducts', 'products']));
    }

    /**
     * The "shown on the menu" switch.
     */
    public function visibility(Request $request, Category $category): CategoryResource
    {
        $this->check('update', $category);

        $category->update($request->validate(['visible' => ['required', 'boolean']]));

        return new CategoryResource($category->loadCount(['sectionProducts', 'products']));
    }

    /**
     * The menu section image or the tab icon (slot), sent already resized on the phone.
     */
    public function image(Request $request, Category $category): CategoryResource
    {
        $this->check('update', $category);

        $slot = $request->validate(['slot' => ['required', Rule::in(array_keys(CategoryRules::IMAGES))]])['slot'];
        $request->validate(['image' => CategoryRules::imageRules($slot)]);

        $category->update([$slot => Storage::disk('site_images')->putFile(CategoryRules::IMAGE_DIRECTORY, $request->file('image'))]);

        return new CategoryResource($category->loadCount(['sectionProducts', 'products']));
    }

    /**
     * Only an empty category can be deleted; otherwise the answer says why (422).
     */
    public function destroy(Category $category): Response
    {
        $this->check('delete', $category);

        $category->delete();

        return response()->noContent();
    }

    /**
     * Refuses with the policy's own reason, or "only the owner" (403).
     */
    private function check(string $ability, mixed $argument): void
    {
        $answer = Gate::inspect($ability, $argument);

        if ($answer->denied()) {
            abort($answer->status() ?? 403, $answer->status() ? (string) $answer->message() : __('ops.owner_only'));
        }
    }
}
