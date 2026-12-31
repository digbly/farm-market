<?php

namespace Tests\Feature\Storefront;

use Digbly\Core\Blog\Enums\PostStatus;
use Digbly\Core\Blog\Models\Category as BlogCategory;
use Digbly\Core\Blog\Models\Post;
use Digbly\Core\Facades\Setting;
use Digbly\Core\Models\Language;
use Digbly\Core\Models\Pages\Page;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Ecommerce\Models\Cart;
use Modules\Ecommerce\Models\Category;
use Modules\Ecommerce\Models\Coupon;
use Modules\Ecommerce\Models\Order;
use Modules\Ecommerce\Models\PaymentMethod;
use Modules\Ecommerce\Models\Product;
use Modules\Ecommerce\Models\ShippingRate;
use Modules\Ecommerce\Models\ShippingZone;
use Modules\Ecommerce\Models\Variant;
use Tests\TestCase;

class StorefrontTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Setting::set('language', 'en');
        Setting::set('multiple_language', 'none');
    }

    protected function makeProduct(string $slug = 'sony-tv', int $price = 19000, int $compare = 22000, int $stock = 10, array $attributes = []): array
    {
        $product = Product::query()->create(array_merge([
            'status' => Product::STATUS_PUBLISHED,
            'brand' => 'Sony',
            'options' => [],
            'images' => [],
            'rating_avg' => 4.5,
            'rating_count' => 12,
        ], $attributes));

        $product->translations()->create([
            'locale' => 'en',
            'name' => 'Sony Bravia '.$slug,
            'slug' => $slug,
            'description' => 'A great television.',
            'content' => '<p>Rich detail and vivid colour.</p>',
        ]);

        $variant = Variant::query()->create([
            'product_id' => $product->id,
            'sku' => strtoupper($slug).'-1',
            'options' => [],
            'price' => $price,
            'compare_at_price' => $compare ? $compare : null,
            'stock' => $stock,
            'is_active' => true,
            'position' => 0,
        ]);

        return [$product, $variant];
    }

    protected function makeCategory(string $slug = 'tvs', string $name = 'TVs'): Category
    {
        $category = Category::query()->create(['position' => 0]);

        $category->translations()->create([
            'locale' => 'en',
            'name' => $name,
            'slug' => $slug,
            'description' => 'Televisions and sound.',
        ]);

        return $category;
    }

    protected function seedPaymentAndShipping(): array
    {
        $cod = PaymentMethod::query()->create([
            'driver' => 'cod',
            'config' => [],
            'is_active' => true,
            'position' => 0,
        ]);
        $cod->translations()->create(['locale' => 'en', 'name' => 'Cash on delivery']);

        $zone = ShippingZone::query()->create([
            'name' => 'Vietnam',
            'countries' => ['VN'],
            'regions' => null,
            'is_active' => true,
            'position' => 0,
        ]);

        $rate = ShippingRate::query()->create([
            'zone_id' => $zone->id,
            'name' => 'Standard',
            'type' => ShippingRate::TYPE_FLAT,
            'price' => 3000,
            'is_active' => true,
            'position' => 0,
        ]);

        return [$cod, $rate];
    }

    public function test_catalog_lists_published_products_with_filters(): void
    {
        [$product, $variant] = $this->makeProduct('sony-tv', 19000, 22000, 10);
        $category = $this->makeCategory();
        $product->categories()->sync([$category->id]);

        $draft = Product::query()->create([
            'status' => Product::STATUS_DRAFT,
            'options' => [],
            'images' => [],
        ]);
        $draft->translations()->create([
            'locale' => 'en',
            'name' => 'Hidden product',
            'slug' => 'hidden',
        ]);

        $this->get('/collections/all')
            ->assertOk()
            ->assertViewIs('frontend.pages.catalog')
            ->assertSee('Sony Bravia sony-tv')
            ->assertSee('$190.00')
            ->assertDontSee('Hidden product');

        $this->get('/collections/'.$category->translations()->first()->slug)
            ->assertOk()
            ->assertViewIs('frontend.pages.catalog')
            ->assertSee('Sony Bravia sony-tv');

        // The sidebar still lists best sellers, so check the filtered grid itself.
        $this->get('/collections/all?min_price=200')
            ->assertOk()
            ->assertViewHas('products', fn (array $products): bool => $products['data'] === []);
    }

    public function test_product_page_shows_variants_and_allows_review_submission(): void
    {
        [$product, $variant] = $this->makeProduct('sony-tv', 19000, 22000, 10);

        $this->get('/products/sony-tv')
            ->assertOk()
            ->assertViewIs('frontend.pages.product')
            ->assertSee('Sony Bravia sony-tv')
            ->assertSee('Rich detail and vivid colour.', false)
            ->assertSee('Write a review');

        $this->post("/products/{$product->id}/reviews", [
            'rating' => 5,
            'title' => 'Excellent picture',
            'body' => 'Very happy with this TV.',
        ])->assertRedirect();

        $this->assertDatabaseHas('ecommerce_product_reviews', [
            'product_id' => $product->id,
            'rating' => 5,
            'is_approved' => false,
        ]);
    }

    public function test_guest_cart_add_update_apply_coupon_and_remove(): void
    {
        [, $variant] = $this->makeProduct('sony-tv', 19000, 22000, 10);
        Coupon::query()->create([
            'code' => 'SAVE10',
            'type' => Coupon::TYPE_PERCENT,
            'value' => 10,
            'is_active' => true,
        ]);

        $this->post('/cart/items', ['variant_id' => $variant->id, 'quantity' => 2])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->get('/cart')
            ->assertOk()
            ->assertViewIs('frontend.pages.cart')
            ->assertSee('Sony Bravia sony-tv')
            ->assertSee('$380.00');

        $this->patch("/cart/items/{$variant->id}", ['quantity' => 1])->assertRedirect('/cart');
        $this->get('/cart')->assertSee('$190.00');

        $this->post('/cart/coupon', ['coupon_code' => 'SAVE10'])->assertRedirect();
        $this->get('/cart')->assertSee('$19.00');

        $this->delete("/cart/items/{$variant->id}")->assertRedirect('/cart');
        $this->delete('/cart/coupon')->assertRedirect();
        $this->assertSame(0, Cart::query()->first()?->items()->count() ?? 0);
    }

    public function test_guest_can_checkout_with_cash_on_delivery(): void
    {
        [$product, $variant] = $this->makeProduct('sony-tv', 19000, 22000, 5);
        [$method, $rate] = $this->seedPaymentAndShipping();

        $this->post('/cart/items', ['variant_id' => $variant->id, 'quantity' => 1]);

        $this->get('/checkout')
            ->assertOk()
            ->assertViewIs('frontend.pages.checkout')
            ->assertSee('Cash on delivery')
            ->assertSee('Shipping')
            ->assertSee('$30.00')
            ->assertSee('$220.00')
            ->assertSee('shipping = 3000', false);

        $response = $this->post('/checkout', [
            'customer_name' => 'Nguyen Van A',
            'customer_email' => 'a@example.com',
            'customer_phone' => '0900000000',
            'customer_address' => '1 Test Street',
            'shipping_country' => 'VN',
            'shipping_rate_id' => $rate->id,
            'payment_method_id' => $method->id,
        ]);

        $order = Order::query()->firstOrFail();
        $response->assertRedirect('/orders/'.$order->number);

        $this->assertSame(Order::query()->count(), 1);
        $this->assertSame('Nguyen Van A', $order->customer_name);
        $this->assertSame(19000 + 3000, (int) $order->total);
        $this->assertSame(4, (int) $variant->fresh()->stock);

        $this->get('/orders/'.$order->number)
            ->assertOk()
            ->assertViewIs('frontend.pages.order-success')
            ->assertSee($order->number)
            ->assertSee('Nguyen Van A');
    }

    public function test_checkout_summary_shows_shipping_in_both_locales_and_updates_with_rate(): void
    {
        [, $variant] = $this->makeProduct('sony-tv', 19000, 22000, 5);
        [, $rate] = $this->seedPaymentAndShipping();

        $zone = ShippingZone::query()->firstOrFail();
        $freeRate = ShippingRate::query()->create([
            'zone_id' => $zone->id,
            'name' => 'Free',
            'type' => ShippingRate::TYPE_FREE,
            'price' => 0,
            'is_active' => true,
            'position' => 1,
        ]);

        $this->post('/cart/items', ['variant_id' => $variant->id, 'quantity' => 1]);

        Setting::set('multiple_language', 'prefix');
        Language::query()->firstOrCreate(
            ['code' => 'vi'],
            ['name' => 'Tiếng Việt', 'is_default' => false],
        );

        $response = $this->get('/vi/checkout')
            ->assertOk()
            ->assertViewIs('frontend.pages.checkout')
            ->assertViewHas('shippingRates', fn (array $rates): bool => count($rates) === 2)
            ->assertSee('Vận chuyển')
            ->assertSee('30,00 US$')
            ->assertSee('220,00 US$')
            ->assertSee('shipping = 3000', false);

        $response->assertSee('value="'.$rate->id.'"', false)
            ->assertSee('value="'.$freeRate->id.'"', false)
            ->assertSee('shipping = 0', false);
    }

    public function test_checkout_summary_honours_free_shipping_coupon(): void
    {
        [, $variant] = $this->makeProduct('sony-tv', 19000, 22000, 5);
        $this->seedPaymentAndShipping();

        Coupon::query()->create([
            'code' => 'FARMSHIP',
            'type' => Coupon::TYPE_FIXED,
            'value' => 0,
            'is_active' => true,
            'free_shipping' => true,
        ]);

        $this->post('/cart/items', ['variant_id' => $variant->id, 'quantity' => 1]);
        $this->post('/cart/coupon', ['coupon_code' => 'FARMSHIP'])->assertRedirect();

        $this->get('/checkout')
            ->assertOk()
            ->assertViewHas('cartSummary', fn (array $summary): bool => ($summary['free_shipping'] ?? null) === true
                && $summary['discount'] === 0)
            ->assertSee('$190.00')
            ->assertSee('$0.00');
    }

    public function test_home_blocks_render_dynamic_storefront_content(): void
    {
        [$product] = $this->makeProduct('sony-tv', 19000, 22000, 10);
        $category = $this->makeCategory();
        $product->categories()->sync([$category->id]);

        Coupon::query()->create([
            'code' => 'EGA15',
            'type' => Coupon::TYPE_PERCENT,
            'value' => 15,
            'min_subtotal' => 2000,
            'is_active' => true,
        ]);

        $page = Page::query()->create(['status' => 'published', 'template' => 'landing']);
        $page->translations()->create(['locale' => 'en', 'title' => 'Home', 'slug' => 'home']);

        foreach ([
            ['promo_codes', ['title' => 'Exclusive offers', 'limit' => 4]],
            ['new_arrivals', ['title' => 'Fresh in', 'limit' => 4]],
            ['categories', ['title' => 'Shop by category']],
            ['best_sellers', ['title' => 'Recommended for you']],
            ['spotlight', ['title' => 'Jar of the week']],
            ['process', ['title' => 'How we work']],
            ['services', ['title' => 'Why shop with us']],
        ] as $order => [$key, $data]) {
            $block = $page->blocks()->create([
                'block' => $key,
                'container' => 'content',
                'display_order' => $order + 1,
                'data' => $data,
            ]);
            $block->translations()->create(['locale' => 'en', 'label' => $data['title']]);
        }

        theme_setting()->set('home_page', $page->id);

        $this->get('/')
            ->assertOk()
            ->assertViewIs('frontend.pages.home')
            ->assertSee('Exclusive offers')
            ->assertSee('EGA15')
            ->assertSee('Fresh in')
            ->assertSee('Shop by category')
            ->assertSee('Recommended for you')
            ->assertSee('Jar of the week')
            ->assertSee('How we work')
            ->assertSee('Why shop with us')
            ->assertSee('Sony Bravia sony-tv');
    }

    public function test_prefix_mode_serves_vietnamese_storefront_routes(): void
    {
        Setting::set('multiple_language', 'prefix');
        Setting::set('language', 'en');

        $product = Product::query()->create([
            'status' => Product::STATUS_PUBLISHED,
            'options' => [],
            'images' => [],
        ]);
        $product->translations()->create(['locale' => 'en', 'name' => 'English TV', 'slug' => 'en-tv']);
        $product->translations()->create(['locale' => 'vi', 'name' => 'Tivi tiếng Việt', 'slug' => 'vi-tv']);
        Variant::query()->create([
            'product_id' => $product->id,
            'sku' => 'VI-TV',
            'options' => [],
            'price' => 100000,
            'stock' => 3,
            'is_active' => true,
        ]);

        $this->get('/vi/collections/all')
            ->assertOk()
            ->assertViewIs('frontend.pages.catalog');

        $this->get('/vi/products/vi-tv')
            ->assertOk()
            ->assertViewIs('frontend.pages.product')
            ->assertSee('Tivi tiếng Việt');
    }

    public function test_legacy_products_index_redirects_to_all_collections_with_query(): void
    {
        $this->get('/products?sort=price_asc')
            ->assertStatus(301)
            ->assertRedirect('/collections/all?sort=price_asc');

        Setting::set('multiple_language', 'prefix');
        Setting::set('language', 'en');
        Language::query()->firstOrCreate(['code' => 'vi'], ['name' => 'Tiếng Việt', 'is_default' => false]);

        $this->get('/vi/products?sort=price_asc')
            ->assertStatus(301)
            ->assertRedirect('/vi/collections/all?sort=price_asc');
    }

    public function test_cross_locale_slugs_redirect_to_translated_canonical_urls(): void
    {
        Setting::set('multiple_language', 'prefix');
        Setting::set('language', 'en');
        Language::query()->firstOrCreate(['code' => 'vi'], ['name' => 'Tiếng Việt', 'is_default' => false]);

        [$product] = $this->makeProduct('en-tv', 19000, 22000, 10);
        $product->translations()->create(['locale' => 'vi', 'name' => 'Tivi', 'slug' => 'vi-tv', 'description' => 'Tivi mô tả']);

        $category = $this->makeCategory('en-cat', 'English cat');
        $category->translations()->create(['locale' => 'vi', 'name' => 'Danh mục', 'slug' => 'vi-cat']);

        $blogCategory = BlogCategory::query()->create(['is_home' => false]);
        $blogCategory->translations()->create(['locale' => 'en', 'name' => 'Journal', 'slug' => 'journal']);
        $blogCategory->translations()->create(['locale' => 'vi', 'name' => 'Nhật ký', 'slug' => 'nhat-ky']);

        $post = Post::query()->create(['status' => PostStatus::Published, 'views' => 0]);
        $post->translations()->create(['locale' => 'en', 'title' => 'Story', 'slug' => 'story', 'content' => '<p>Body</p>']);
        $post->translations()->create(['locale' => 'vi', 'title' => 'Chuyện', 'slug' => 'chuyen', 'content' => '<p>Nội dung</p>']);

        $page = Page::query()->create(['status' => 'published']);
        $page->translations()->create(['locale' => 'en', 'title' => 'About', 'slug' => 'about-us']);
        $page->translations()->create(['locale' => 'vi', 'title' => 'Giới thiệu', 'slug' => 'gioi-thieu']);

        $this->get('/vi/products/en-tv?ref=1')->assertStatus(301)->assertRedirect('/vi/products/vi-tv?ref=1');
        $this->get('/products/vi-tv')->assertStatus(301)->assertRedirect('/products/en-tv');
        $this->get('/vi/collections/en-cat')->assertStatus(301)->assertRedirect('/vi/collections/vi-cat');
        $this->get('/collections/vi-cat')->assertStatus(301)->assertRedirect('/collections/en-cat');
        $this->get('/vi/categories/journal')->assertStatus(301)->assertRedirect('/vi/categories/nhat-ky');
        $this->get('/categories/nhat-ky')->assertStatus(301)->assertRedirect('/categories/journal');
        $this->get('/vi/posts/story')->assertStatus(301)->assertRedirect('/vi/posts/chuyen');
        $this->get('/posts/chuyen')->assertStatus(301)->assertRedirect('/posts/story');
        $this->get('/vi/about-us')->assertStatus(301)->assertRedirect('/vi/gioi-thieu');
        $this->get('/gioi-thieu')->assertStatus(301)->assertRedirect('/about-us');

        $this->get('/vi/products/vi-tv')->assertOk()->assertSee('Tivi');
    }

    public function test_language_switcher_and_metadata_use_translated_slugs_and_page_copy(): void
    {
        Setting::set('multiple_language', 'prefix');
        Setting::set('language', 'en');
        Setting::set('sitename', 'Amber Meadow');
        Setting::locale('en')->set('description', 'English site description');
        Language::query()->firstOrCreate(['code' => 'vi'], ['name' => 'Tiếng Việt', 'is_default' => false]);
        Setting::locale('vi')->set('description', 'Mô tả trang web tiếng Việt');

        [$product] = $this->makeProduct('en-tv', 19000, 22000, 10);
        $product->translations()->create([
            'locale' => 'vi',
            'name' => 'Tivi',
            'slug' => 'vi-tv',
            'description' => 'Mô tả sản phẩm',
        ]);

        $english = $this->get('/products/en-tv')
            ->assertOk()
            ->assertSee('<meta name="description" content="A great television.">', false)
            ->assertSee('<link rel="canonical" href="'.url('/products/en-tv').'">', false)
            ->assertSee('<meta property="og:type" content="product">', false)
            ->assertSee('<meta property="og:title" content="Sony Bravia en-tv · Amber Meadow">', false)
            ->assertSee('<meta property="og:locale" content="en_US">', false)
            ->assertSee('href="'.url('/vi/products/vi-tv').'"', false);

        $english->assertSee('hreflang="vi"', false);

        $this->get('/vi/products/vi-tv')
            ->assertOk()
            ->assertSee('<meta name="description" content="Mô tả sản phẩm">', false)
            ->assertSee('<link rel="canonical" href="'.url('/vi/products/vi-tv').'">', false)
            ->assertSee('<meta property="og:locale" content="vi_VN">', false)
            ->assertSee('href="'.url('/products/en-tv').'"', false)
            ->assertSee('hreflang="en"', false);

        $this->get('/vi')
            ->assertOk()
            ->assertSee('<meta name="description" content="Mô tả trang web tiếng Việt">', false)
            ->assertSee('<link rel="canonical" href="'.url('/vi').'">', false)
            ->assertSee('hreflang="en"', false);
    }

    public function test_vietnamese_prices_use_locale_aware_formatting(): void
    {
        Setting::set('multiple_language', 'prefix');
        Setting::set('language', 'en');
        Language::query()->firstOrCreate(['code' => 'vi'], ['name' => 'Tiếng Việt', 'is_default' => false]);

        [, $variant] = $this->makeProduct('en-honey', 900, 1100, 5);
        $product = $variant->product;
        $product->translations()->create(['locale' => 'vi', 'name' => 'Mật ong', 'slug' => 'mat-ong', 'description' => 'Mô tả']);

        $this->get('/vi/products/mat-ong')
            ->assertOk()
            ->assertSee('9,00 US$')
            ->assertDontSee('$9.00');

        $this->post('/vi/cart/items', ['variant_id' => $variant->id, 'quantity' => 1])->assertRedirect();
        $this->get('/vi/cart')->assertOk()->assertSee('9,00 US$')->assertDontSee('$9.00');
        $this->get('/vi/checkout')->assertOk()->assertSee('9,00 US$')->assertDontSee('$9.00');
    }
}
