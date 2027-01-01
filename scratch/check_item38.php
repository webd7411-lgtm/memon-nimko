<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

$p = App\Models\Product::where('item_code', 'ITEM-38')->with('variants')->first();
echo json_encode([
    'product_id' => $p?->id,
    'wholesale'  => $p?->wholesale_price,
    'variants'   => $p?->variants->map(fn($v) => [
        'id'   => $v->id,
        'name' => $v->variant_name,
        'size' => $v->size_label,
        'cost' => $v->cost_price,
        'sale' => $v->price,
    ]),
    'purchase_items' => $p ? DB::table('purchase_items')->where('product_id', $p->id)->orderBy('id', 'desc')->limit(5)->get(['id', 'variant_id', 'price', 'qty']) : [],
], JSON_PRETTY_PRINT);
