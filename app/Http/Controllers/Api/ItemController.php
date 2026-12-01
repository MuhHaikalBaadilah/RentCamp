<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ItemRequest;
use App\Http\Resources\ItemResource;
use App\Models\Item;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class ItemController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return ItemResource::collection(Item::with('category')->orderBy('name')->paginate(10));
    }

    public function store(ItemRequest $request): JsonResponse
    {
        $item = Item::create($request->validated());

        return (new ItemResource($item->load('category')))->response()->setStatusCode(201);
    }

    public function show(Item $item): ItemResource
    {
        return new ItemResource($item->load('category'));
    }

    public function update(ItemRequest $request, Item $item): ItemResource
    {
        $item->update($request->validated());

        return new ItemResource($item->load('category'));
    }

    // Barang yang pernah disewa dipertahankan demi riwayat transaksi.
    public function destroy(Item $item): Response
    {
        abort_if($item->rentalItems()->exists(), 422, 'Barang sudah pernah disewa dan tidak dapat dihapus.');

        $item->delete();

        return response()->noContent();
    }
}
