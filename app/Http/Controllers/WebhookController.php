<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use App\Models\Products;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class WebhookController extends Controller
{
    //
public function handleProductCreate(Request $request)
{
    $product = $request->all();

    // Fix datetime conversion
    $createdAt = Carbon::parse($request->shopify_created_at)->format('Y-m-d H:i:s');
    $updatedAt = Carbon::parse($request->shopify_updated_at)->format('Y-m-d H:i:s');

    // Fix image field (extract 'src' if image is an array)
    $imageSrc = is_array($request->image) ? ($request->image['src'] ?? null) : $request->image;

    // Insert into products table
    DB::table('products')->insert([
        'product_id' => $request->product_id,
        'title' => $request->title,
        'body_html' => $request->body_html,
        'vendor' => $request->vendor,
        'product_type' => $request->product_type,
        'handle' => $request->handle,
        'template_suffix' => $request->template_suffix,
        'published_scope' => $request->published_scope,
        'status' => $request->status,
        'admin_graphql_api_id' => $request->admin_graphql_api_id,
        'shopify_created_at' => $createdAt,
        'shopify_updated_at' => $updatedAt,
        'image' => $imageSrc,
        'updated_at' => now(),
    ]);

    // Get local product ID
    $localProductId = DB::table('products')
        ->where('product_id', $product['id'])
        ->value('id');

    // Insert variants
    foreach ($product['variants'] ?? [] as $variant) {
        DB::table('product_variants')->updateOrInsert(
            ['variant_id' => $variant['id']],
            [
                'product_id' => $localProductId,
                'title' => $variant['title'] ?? null,
                'price' => $variant['price'] ?? null,
                'compare_at_price' => $variant['compare_at_price'] ?? null,
                'option1' => $variant['option1'] ?? null,
                'option2' => $variant['option2'] ?? null,
                'option3' => $variant['option3'] ?? null,
                'sku' => $variant['sku'] ?? null,
                'inventory_policy' => $variant['inventory_policy'] ?? null,
                'inventory_management' => $variant['inventory_management'] ?? null,
                'inventory_quantity' => $variant['inventory_quantity'] ?? 0,
                'fulfillment_service' => $variant['fulfillment_service'] ?? null,
                'requires_shipping' => $variant['requires_shipping'] ?? true,
                'weight' => $variant['weight'] ?? 0,
                'weight_unit' => $variant['weight_unit'] ?? 'lb',
                'admin_graphql_api_id' => $variant['admin_graphql_api_id'] ?? null,
                'shopify_created_at' => isset($variant['created_at']) ? Carbon::parse($variant['created_at'])->format('Y-m-d H:i:s') : null,
                'shopify_updated_at' => isset($variant['updated_at']) ? Carbon::parse($variant['updated_at'])->format('Y-m-d H:i:s') : null,
                'updated_at' => now()
            ]
        );
    }

    // Insert images
    foreach ($product['images'] ?? [] as $image) {
        DB::table('product_images')->updateOrInsert(
            ['image_id' => $image['id']],
            [
                'product_id' => $localProductId,
                'src' => $image['src'] ?? null,
                'position' => $image['position'] ?? null,
                'width' => $image['width'] ?? null,
                'height' => $image['height'] ?? null,
                'admin_graphql_api_id' => $image['admin_graphql_api_id'] ?? null,
                'shopify_created_at' => isset($image['created_at']) ? Carbon::parse($image['created_at'])->format('Y-m-d H:i:s') : null,
                'shopify_updated_at' => isset($image['updated_at']) ? Carbon::parse($image['updated_at'])->format('Y-m-d H:i:s') : null,
                'updated_at' => now()
            ]
        );
    }

    return response()->json(['status' => 'Product stored successfully'], 200);
}
public function handleProductUpdate(Request $request)
{
    try {
        $product = $request->all();
        Log::info('Shopify Product Update Payload:', $product);

        $createdAt = Carbon::parse($product['created_at'])->format('Y-m-d H:i:s');
        $updatedAt = Carbon::parse($product['updated_at'])->format('Y-m-d H:i:s');

        // Image can be null or array
        $imageSrc = null;
        if (!empty($product['image']) && is_array($product['image']) && isset($product['image']['src'])) {
            $imageSrc = $product['image']['src'];
        }

        // Upsert product
        DB::table('products')->updateOrInsert(
            ['product_id' => $product['id']],
            [
                'title' => $product['title'],
                'body_html' => $product['body_html'],
                'vendor' => $product['vendor'],
                'product_type' => $product['product_type'],
                'handle' => $product['handle'],
                'template_suffix' => $product['template_suffix'],
                'published_scope' => $product['published_scope'],
                'status' => $product['status'],
                'admin_graphql_api_id' => $product['admin_graphql_api_id'],
                'shopify_created_at' => $createdAt,
                'shopify_updated_at' => $updatedAt,
                'image' => $imageSrc,
                'updated_at' => now(),
            ]
        );

        // Get local product DB ID
        $localProductId = DB::table('products')
            ->where('product_id', $product['id'])
            ->value('id');

        if (!$localProductId) {
            Log::error('Local product ID not found for Shopify ID: ' . $product['id']);
            return response()->json(['error' => 'Product insert failed'], 500);
        }

        // Upsert variants
        foreach ($product['variants'] ?? [] as $variant) {
            DB::table('product_variants')->updateOrInsert(
                ['variant_id' => $variant['id']],
                [
                    'product_id' => $localProductId,
                    'title' => $variant['title'] ?? null,
                    'price' => $variant['price'] ?? null,
                    'compare_at_price' => $variant['compare_at_price'] ?? null,
                    'option1' => $variant['option1'] ?? null,
                    'option2' => $variant['option2'] ?? null,
                    'option3' => $variant['option3'] ?? null,
                    'sku' => $variant['sku'] ?? null,
                    'inventory_policy' => $variant['inventory_policy'] ?? null,
                    'inventory_management' => $variant['inventory_management'] ?? null,
                    'inventory_quantity' => $variant['inventory_quantity'] ?? 0,
                    'fulfillment_service' => $variant['fulfillment_service'] ?? null,
                    'requires_shipping' => $variant['requires_shipping'] ?? true,
                    'weight' => $variant['weight'] ?? 0,
                    'weight_unit' => $variant['weight_unit'] ?? 'lb',
                    'admin_graphql_api_id' => $variant['admin_graphql_api_id'] ?? null,
                    'shopify_created_at' => isset($variant['created_at']) ? Carbon::parse($variant['created_at'])->format('Y-m-d H:i:s') : null,
                    'shopify_updated_at' => isset($variant['updated_at']) ? Carbon::parse($variant['updated_at'])->format('Y-m-d H:i:s') : null,
                    'updated_at' => now()
                ]
            );
        }

        // Upsert images
        foreach ($product['images'] ?? [] as $image) {
            DB::table('product_images')->updateOrInsert(
                ['image_id' => $image['id']],
                [
                    'product_id' => $localProductId,
                    'src' => $image['src'] ?? null,
                    'position' => $image['position'] ?? null,
                    'width' => $image['width'] ?? null,
                    'height' => $image['height'] ?? null,
                    'admin_graphql_api_id' => $image['admin_graphql_api_id'] ?? null,
                    'shopify_created_at' => isset($image['created_at']) ? Carbon::parse($image['created_at'])->format('Y-m-d H:i:s') : null,
                    'shopify_updated_at' => isset($image['updated_at']) ? Carbon::parse($image['updated_at'])->format('Y-m-d H:i:s') : null,
                    'updated_at' => now()
                ]
            );
        }

        Log::info("Product {$product['id']} updated successfully.");
        return response()->json(['status' => 'Product updated successfully'], 200);

    } catch (\Throwable $e) {
        Log::error('Webhook Update Failed: ' . $e->getMessage(), [
            'line' => $e->getLine(),
            'file' => $e->getFile(),
            'trace' => $e->getTraceAsString()
        ]);
        return response()->json(['error' => 'Webhook failed'], 500);
    }
}


}
