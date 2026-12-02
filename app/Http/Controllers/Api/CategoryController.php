<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CategoryRequest;
use App\Http\Resources\CategoryResource;
use App\Models\Category;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

class CategoryController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return CategoryResource::collection(Category::withCount('items')->orderBy('name')->get());
    }

    public function store(CategoryRequest $request): JsonResponse
    {
        $category = Category::create($request->validated() + ['slug' => Str::slug($request->name)]);

        return (new CategoryResource($category))->response()->setStatusCode(201);
    }

    public function show(Category $category): CategoryResource
    {
        return new CategoryResource($category->loadCount('items'));
    }

    public function update(CategoryRequest $request, Category $category): CategoryResource
    {
        $category->update($request->validated() + ['slug' => Str::slug($request->name)]);

        return new CategoryResource($category);
    }

    // FR-03: kategori yang masih memiliki barang tidak boleh dihapus.
    public function destroy(Category $category): Response
    {
        abort_if($category->items()->exists(), 422, 'Kategori masih memiliki barang dan tidak dapat dihapus.');

        $category->delete();

        return response()->noContent();
    }
}
