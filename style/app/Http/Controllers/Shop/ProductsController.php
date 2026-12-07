<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Collection;
use App\Models\Color;
use App\Models\Product;
use App\Models\Size;
use App\Services\ProductService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductsController extends Controller
{
    public function index(Request $request): View
    {
        $query = Product::query();

        $categories = array_values(array_filter((array) $request->input('category', [])));
        $collections = array_values(array_filter((array) $request->input('collection', [])));
        $sizes = array_values(array_filter((array) $request->input('size', [])));
        $colors = array_values(array_filter((array) $request->input('color', [])));

        if ($categories) {
            $query->whereHas('category', fn ($q) => $q->whereIn('slug', $categories));
        }

        if ($collections) {
            $query->whereHas('collection', fn ($q) => $q->whereIn('slug', $collections));
        }

        if ($sizes) {
            $query->whereHas('sizes', fn ($q) => $q->whereIn('name', $sizes));
        }

        if ($colors) {
            $query->whereHas('color', fn ($q) => $q->whereIn('name', $colors));
        }

        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'like', '%'.$request->search.'%')
                    ->orWhere('description', 'like', '%'.$request->search.'%');
            });
        }

        if ($request->filled('min_price')) {
            $query->where('price', '>=', (float) $request->input('min_price'));
        }

        if ($request->filled('max_price')) {
            $query->where('price', '<=', (float) $request->input('max_price'));
        }

        $sort = $request->input('sort', 'latest');
        match ($sort) {
            'price_asc' => $query->orderBy('price'),
            'price_desc' => $query->orderByDesc('price'),
            'name' => $query->orderBy('name'),
            default => $query->orderByDesc('created_at'),
        };

        $products = $query->with(['category', 'collection', 'primaryImage', 'variants.size'])->paginate(12)->withQueryString();
        $bestSellerIds = app(ProductService::class)->bestSellingProductIds(8);
        $categoryOptions = Category::withCount('products')->orderBy('name')->get();
        $collectionOptions = Collection::withCount('products')->orderBy('name')->get();
        $sizeOptions = Size::orderBy('name')->get();
        $colorOptions = Color::withCount('products')->orderBy('name')->get();
        $priceRange = [
            'min' => (float) (Product::min('price') ?? 0),
            'max' => (float) (Product::max('price') ?? 0),
        ];

        return view('shop.products.index', compact('products', 'categoryOptions', 'collectionOptions', 'sizeOptions', 'colorOptions', 'priceRange', 'bestSellerIds'));
    }

    public function show(string $slug): View
    {
        $product = Product::where('slug', $slug)->firstOrFail();

        $product->loadMissing(['images', 'color', 'collection', 'category', 'variants.size']);

        $previousProduct = Product::query()
            ->where('id', '<', $product->id)
            ->orderByDesc('id')
            ->first(['id', 'slug']);

        $nextProduct = Product::query()
            ->where('id', '>', $product->id)
            ->orderBy('id')
            ->first(['id', 'slug']);

        $sizeOrder = ['S' => 1, 'M' => 2, 'L' => 3, 'XL' => 4];
        $sizeVariants = $product->variants
            ->filter(fn ($variant) => $variant->size && ($variant->status ?? 'ACTIVE') === 'ACTIVE')
            ->map(fn ($variant) => [
                'size_id' => $variant->size->id,
                'name' => $variant->size->name,
                'stock' => max(0, (int) ($variant->stock ?? 0)),
                'minimum_stock' => max(0, (int) ($variant->minimum_stock ?? 0)),
            ])
            ->sortBy(fn ($variant) => $sizeOrder[strtoupper($variant['name'])] ?? 99)
            ->values();

        $relatedProducts = Product::query()
            ->where('id', '!=', $product->id)
            ->when($product->collection_id, function ($query) use ($product) {
                $query->where('collection_id', $product->collection_id);
            })
            ->with(['category', 'collection', 'primaryImage', 'variants.size'])
            ->inRandomOrder()
            ->limit(4)
            ->get();

        return view('shop.products.show', compact('product', 'relatedProducts', 'sizeVariants', 'previousProduct', 'nextProduct'));
    }

    public function collections(): View
    {
        $collections = Collection::all();

        return view('shop.collections.index', compact('collections'));
    }
}
