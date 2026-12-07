<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\ProductService;
use App\Support\Coupon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(Request $request, ProductService $productService): View
    {
        $columns = ['collection', 'primaryImage', 'variants.size'];

        // "Más vendidos": se ordena por unidades realmente vendidas.
        $bestSellerIds = $productService->bestSellingProductIds(8);

        $bestSellers = Product::with($columns)
            ->where('status', 'ACTIVE')
            ->whereIn('id', $bestSellerIds)
            ->get();

        $ranking = array_flip(array_map('intval', $bestSellerIds));

        $bestSellers = $bestSellers
            ->sortBy(fn ($product) => $ranking[(int) $product->id] ?? PHP_INT_MAX)
            ->values();

        // Si aún hay pocas ventas, completamos la vitrina con lo más reciente
        // para no dejar la sección vacía.
        if ($bestSellers->count() < 8) {
            $fallback = Product::with($columns)
                ->where('status', 'ACTIVE')
                ->whereNotIn('id', $bestSellers->pluck('id'))
                ->orderByDesc('created_at')
                ->take(8 - $bestSellers->count())
                ->get();

            $bestSellers = $bestSellers->concat($fallback);
        }

        $featuredProducts = $bestSellers;

        $newProducts = Product::with($columns)
            ->where('status', 'ACTIVE')
            ->orderByDesc('created_at')
            ->take(8)
            ->get();

        $coupon = Coupon::find('STYLE10');
        $couponExpiresLabel = $coupon ? Coupon::expirationLabel($coupon) : '';

        return view('shop.home', compact('featuredProducts', 'newProducts', 'bestSellerIds', 'coupon', 'couponExpiresLabel'));
    }
}
