<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Item;
use App\Models\Rental;
use Illuminate\Http\JsonResponse;

class DashboardController extends Controller
{
    private const LOW_STOCK_LIMIT = 3; // barang dengan stok tersedia <= angka ini dianggap menipis

    public function __invoke(): JsonResponse
    {
        $overdueActive = Rental::where('status', 'active')->whereDate('due_date', '<', today())->count();

        return response()->json(['data' => [
            'categories' => Category::count(),
            'item_types' => Item::count(),
            'total_available_stock' => (int) Item::sum('available_stock'),
            'active_rentals' => Rental::where('status', 'active')->count(),
            'completed_rentals' => Rental::where('status', 'returned')->count(),
            'late_rentals' => Rental::where('status', 'late')->count() + $overdueActive,
            'low_stock_items' => Item::where('available_stock', '<=', self::LOW_STOCK_LIMIT)
                ->orderBy('available_stock')
                ->get(['id', 'code', 'name', 'available_stock', 'total_stock']),
        ]]);
    }
}
