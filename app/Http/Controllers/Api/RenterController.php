<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\RenterRequest;
use App\Http\Resources\RenterResource;
use App\Models\Renter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class RenterController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return RenterResource::collection(Renter::orderBy('name')->paginate(10));
    }

    public function store(RenterRequest $request): JsonResponse
    {
        return (new RenterResource(Renter::create($request->validated())))->response()->setStatusCode(201);
    }

    public function show(Renter $renter): RenterResource
    {
        return new RenterResource($renter);
    }

    public function update(RenterRequest $request, Renter $renter): RenterResource
    {
        $renter->update($request->validated());

        return new RenterResource($renter);
    }

    public function destroy(Renter $renter): Response
    {
        abort_if($renter->rentals()->exists(), 422, 'Penyewa sudah memiliki riwayat transaksi dan tidak dapat dihapus.');

        $renter->delete();

        return response()->noContent();
    }
}
