<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use App\Models\Products;
use Illuminate\Support\Facades\DB;

class FetchShopifyProducts extends Command
{
    /**
     * The name and signature of the console command.
     *
     * Run it with: php artisan shopify:fetch-products
     * 
     * @var string
     */
    protected $signature = 'shopify:fetch-products';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Fetch products from Shopify and store them in the local database';

    /**
     * Execute the console command.
     *
     * @return int
     */
  public function handle()
{
    $store = env('SHOPIFY_API_STORE');
    $accessToken = env('SHOPIFY_API_ACCESS_TOKEN');
    $version = env('SHOPIFY_API_VERSION');

    $baseUrl = "https://{$store}/admin/api/{$version}/products.json?limit=250";

    $nextUrl = $baseUrl;

    try {
        do {
            $response = Http::withOptions(['verify' => false])
                ->withHeaders([
                    'X-Shopify-Access-Token' => $accessToken,
                    'Content-Type' => 'application/json',
                ])
                ->get($nextUrl);

            if ($response->successful()) {
                $products = $response->json()['products'];

                foreach ($products as $product) {
                    // Insert product
                    DB::table('products')->updateOrInsert(
                        ['product_id' => $product['id']],
                        [
                            'title' => $product['title'] ?? null,
                            'body_html' => $product['body_html'] ?? null,
                            'vendor' => $product['vendor'] ?? null,
                            'product_type' => $product['product_type'] ?? null,
                            'handle' => $product['handle'] ?? null,
                            'template_suffix' => $product['template_suffix'] ?? null,
                            'published_scope' => $product['published_scope'] ?? null,
                            'status' => $product['status'] ?? 'active',
                            'admin_graphql_api_id' => $product['admin_graphql_api_id'] ?? null,
                            'shopify_created_at' => $product['created_at'] ?? null,
                            'shopify_updated_at' => $product['updated_at'] ?? null,
                            'image' => $product['image']['src'] ?? null,
                            'updated_at' => now()
                        ]
                    );

                    $localProductId = DB::table('products')
                        ->where('product_id', $product['id'])
                        ->value('id');

                    // Insert variants
                    foreach ($product['variants'] as $variant) {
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
                                'shopify_created_at' => $variant['created_at'] ?? null,
                                'shopify_updated_at' => $variant['updated_at'] ?? null,
                                'updated_at' => now()
                            ]
                        );
                    }

                    // Insert images
                    foreach ($product['images'] as $image) {
                        DB::table('product_images')->updateOrInsert(
                            ['image_id' => $image['id']],
                            [
                                'product_id' => $localProductId,
                                'src' => $image['src'] ?? null,
                                'position' => $image['position'] ?? null,
                                'width' => $image['width'] ?? null,
                                'height' => $image['height'] ?? null,
                                'admin_graphql_api_id' => $image['admin_graphql_api_id'] ?? null,
                                'shopify_created_at' => $image['created_at'] ?? null,
                                'shopify_updated_at' => $image['updated_at'] ?? null,
                                'updated_at' => now()
                            ]
                        );
                    }
                }

                // Pagination: Parse 'Link' header for next page
                $linkHeader = $response->header('Link');
                $nextUrl = null;

                if ($linkHeader) {
                    foreach (explode(',', $linkHeader) as $part) {
                        if (strpos($part, 'rel="next"') !== false) {
                            preg_match('/<(.+?)>/', $part, $matches);
                            $nextUrl = $matches[1] ?? null;
                        }
                    }
                }
            } else {
                $this->error('Failed response: ' . $response->body());
                break;
            }
        } while ($nextUrl);

        $this->info('All products imported successfully.');
    } catch (\Exception $e) {
        $this->error('Exception: ' . $e->getMessage());
    }

    return 0;
}




}