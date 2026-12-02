<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\RentalRequest;
use App\Http\Requests\ReturnRequest;
use App\Http\Resources\RentalResource;
use App\Models\Item;
use App\Models\Rental;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class RentalController extends Controller
{
    // shortcut: denda = 50% dari total tarif harian per hari terlambat; sesuaikan dengan kebijakan jika dosen/PRD menetapkan lain.
    private const FINE_PERCENT = 50;

    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Rental::with(['renter', 'items.item'])->latest('id');

        if ($request->user()->role === 'customer') {
            $query->where('renter_id', $request->user()->renter?->id);
        }

        return RentalResource::collection($query->paginate(10));
    }

    public function show(Request $request, Rental $rental): RentalResource
    {
        $this->ensureCanView($request, $rental);

        return new RentalResource($rental->load(['renter', 'items.item']));
    }

    // FR-05 + BR-01/02/04: validasi stok, kurangi stok, hitung biaya, semuanya dalam satu transaksi database.
    public function store(RentalRequest $request): JsonResponse
    {
        $user = $request->user();
        $isCustomer = $user->role === 'customer';
        $renterId = $isCustomer ? $user->renter?->id : $request->renter_id;

        abort_if(! $renterId, 422, 'Akun ini belum terhubung dengan data penyewa.');

        $rental = DB::transaction(function () use ($request, $renterId, $isCustomer, $user) {
            $days = max(1, (int) Carbon::parse($request->rental_date)->diffInDays(Carbon::parse($request->due_date)));

            $rental = Rental::create([
                'rental_code' => 'RNT-'.now()->format('Ymd').'-'.Str::upper(Str::random(5)),
                'renter_id' => $renterId,
                'handled_by' => $isCustomer ? null : $user->id,
                'rental_date' => $request->rental_date,
                'due_date' => $request->due_date,
                'status' => 'active',
            ]);

            $total = 0;
            foreach ($request->items as $line) {
                $item = Item::lockForUpdate()->findOrFail($line['item_id']);

                if ($item->condition_status === 'rusak' || $line['qty'] > $item->available_stock) {
                    throw ValidationException::withMessages([
                        'items' => "Stok {$item->name} tidak mencukupi atau barang tidak layak sewa.",
                    ]);
                }

                $item->decrement('available_stock', $line['qty']);

                $subtotal = $line['qty'] * $item->daily_rate * $days; // BR-04
                $total += $subtotal;

                $rental->items()->create([
                    'item_id' => $item->id,
                    'qty' => $line['qty'],
                    'daily_rate' => $item->daily_rate,
                    'subtotal' => $subtotal,
                ]);
            }

            $rental->update(['total_amount' => $total]);

            return $rental;
        });

        return (new RentalResource($rental->load(['renter', 'items.item'])))->response()->setStatusCode(201);
    }

    // FR-06 + BR-03/04/05: pulihkan stok, hitung denda, tolak pengembalian ganda.
    public function return(ReturnRequest $request, Rental $rental): RentalResource
    {
        DB::transaction(function () use ($request, $rental) {
            $rental = Rental::lockForUpdate()->findOrFail($rental->id);

            abort_if($rental->status !== 'active', 422, 'Transaksi sudah dikembalikan atau dibatalkan.');

            $returned = Carbon::parse($request->input('returned_date', today()->toDateString()));
            $conditions = collect($request->input('conditions', []))->pluck('return_condition', 'rental_item_id');

            $dailyTotal = 0;
            foreach ($rental->items as $line) {
                $condition = $conditions[$line->id] ?? 'baik';
                $line->update(['return_condition' => $condition]);
                $dailyTotal += $line->qty * $line->daily_rate;

                // Hanya barang kembali dalam kondisi baik yang menambah stok tersedia.
                if ($condition === 'baik') {
                    Item::whereKey($line->item_id)->increment('available_stock', $line->qty);
                }
            }

            $lateDays = max(0, (int) $rental->due_date->diffInDays($returned, false));

            $rental->update([
                'returned_date' => $returned->toDateString(),
                'fine_amount' => intdiv($lateDays * $dailyTotal * self::FINE_PERCENT, 100),
                'status' => $lateDays > 0 ? 'late' : 'returned',
            ]);
        });

        return new RentalResource($rental->fresh(['renter', 'items.item']));
    }

    private function ensureCanView(Request $request, Rental $rental): void
    {
        $user = $request->user();

        abort_if($user->role === 'customer' && $rental->renter_id !== $user->renter?->id, 403, 'Anda hanya dapat melihat penyewaan milik sendiri.');
    }
}
