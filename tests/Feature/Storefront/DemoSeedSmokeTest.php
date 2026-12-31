<?php

namespace Tests\Feature\Storefront;

use App\Support\NavigationData;
use Digbly\Core\Auth\Models\User;
use Digbly\Core\Models\MediaItem;
use Digbly\Core\Models\Menus\Menu;
use Digbly\Core\Models\Pages\Page;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Ecommerce\Models\Product;
use Modules\Ecommerce\Models\Variant;
use Modules\Ecommerce\Support\Currency;
use Tests\TestCase;

class DemoSeedSmokeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->artisan('demo:seed')->assertSuccessful();
    }

    public function test_seeded_storefront_pages_render_in_english_and_vietnamese(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertViewIs('frontend.pages.home')
            ->assertSee('Amber Meadow')
            ->assertSee('Raw honey from forest and meadow')
            ->assertSeeInOrder(['Wildflower honey', 'Our best-selling honey', 'From hive to jar', 'News from the farm'])
            ->assertSee('Honey with comb in the jar');

        $this->get('/vi')
            ->assertOk()
            ->assertSee('Mật ong nguyên chất từ rừng và đồng hoa')
            ->assertSee('Quy trình làm ra mật ong')
            ->assertSee('href="/vi/contact"', false)
            ->assertSee('Mật ong hoa đồng');

        $this->assertSame('USD', Currency::base());

        $this->get('/collections/all')->assertOk()->assertViewIs('frontend.pages.catalog')->assertSee('products');
        $this->get('/vi/collections/mat-ong-nguyen-chat')->assertOk()->assertSee('Mật ong hoa đồng');
        $this->get('/collections/fresh-produce')->assertOk()->assertSee('Highland strawberries');
        $this->get('/products/wildflower-honey')
            ->assertOk()
            ->assertViewIs('frontend.pages.product')
            ->assertSee('$16.00')
            ->assertSee('500g');
        $this->get('/vi/products/mat-ong-hoa-dong')
            ->assertOk()
            ->assertSee('Kích thước')
            ->assertSee('16,00 US$')
            ->assertSee('href="'.url('/products/wildflower-honey').'"', false);
        $this->get('/search?q=honey')->assertOk()->assertViewIs('frontend.pages.search')->assertSee('Dark forest honey');
        $this->get('/cart')->assertOk()->assertViewIs('frontend.pages.cart');
        $this->get('/categories/journal')->assertOk()->assertViewIs('frontend.pages.category')->assertSee('Popular stories');
        $this->get('/posts/why-honey-crystallises')->assertOk()->assertViewIs('frontend.pages.post');
        $this->get('/about')->assertOk()->assertViewIs('frontend.pages.page');
        $this->get('/vi/gioi-thieu')->assertOk()->assertViewIs('frontend.pages.page');
        $this->get('/does-not-exist')->assertNotFound()->assertSee('Page not found');
    }

    public function test_metadata_sidebars_footer_accordions_and_locale_switcher_use_localized_canonical_urls(): void
    {
        $home = $this->get('/')->assertOk();
        $home->assertSee('<meta name="description" content="Honey and farm food.">', false)
            ->assertSee('<link rel="canonical" href="'.url('/').'">', false)
            ->assertSee('<meta property="og:title" content="Amber Meadow">', false)
            ->assertSee('<meta property="og:description" content="Honey and farm food.">', false)
            ->assertSee('hreflang="vi" href="'.url('/vi').'"', false)
            ->assertSee('<meta property="og:image" content="', false)
            ->assertSee('aria-controls="footer-support-menu"', false)
            ->assertSee('id="footer-support-menu"', false)
            ->assertSee('aria-controls="footer-policy-menu"', false)
            ->assertSee('id="footer-policy-menu"', false);

        $this->get('/vi')
            ->assertOk()
            ->assertSee('<meta name="description" content="Mật ong và nông sản.">', false)
            ->assertSee('<meta property="og:locale" content="vi_VN">', false)
            ->assertSee('hreflang="en" href="'.url('/').'"', false);

        $this->get('/vi/categories/nhat-ky')
            ->assertOk()
            ->assertSee('Nhật ký nông trại')
            ->assertSee('href="'.url('/vi/categories/nhat-ky').'"', false)
            ->assertSee('hreflang="en" href="'.url('/categories/journal').'"', false);

        app()->setLocale('vi');
        config(['translatable.locale' => 'vi']);
        $shopLabels = array_column(app(NavigationData::class)->menu('shop_sidebar'), 'label');
        $blogLabels = array_column(app(NavigationData::class)->menu('blog_sidebar'), 'label');

        $this->assertContains('Tất cả sản phẩm', $shopLabels);
        $this->assertContains('Mật ong nguyên chất', $shopLabels);
        $this->assertNotContains('Tin tức', $shopLabels);
        $this->assertNotContains('Liên hệ', $shopLabels);
        $this->assertSame(['Nhật ký nông trại'], $blogLabels);

        $this->get('/products?sort=price_asc')
            ->assertStatus(301)
            ->assertRedirect('/collections/all?sort=price_asc');
    }

    public function test_reseeding_is_idempotent(): void
    {
        $counts = fn (): array => [Product::query()->count(), Variant::query()->count(), MediaItem::query()->count(), Menu::query()->count(), Page::query()->count()];
        $before = $counts();

        $this->artisan('demo:seed')->assertSuccessful();

        $this->assertSame($before, $counts());
    }

    public function test_seeded_menus_resolve_category_urls(): void
    {
        $response = $this->get('/')->assertOk();

        $response->assertViewHas('navMenu', function (array $items): bool {
            return count($items) > 0
                && collect($items)->contains(fn (array $item) => is_string($item['url'] ?? null) && str_contains($item['url'], '/collections/'));
        });
    }

    public function test_customizer_copy_overrides_translated_defaults(): void
    {
        theme_setting()->set('hero_title', 'A custom headline');
        theme_setting()->set('best_sellers_count', '1');

        $this->get('/')
            ->assertOk()
            ->assertSee('A custom headline')
            ->assertDontSee('Raw honey from forest and meadow')
            ->assertViewHas('blocks', fn (array $blocks): bool => count(collect($blocks['content'])->firstWhere('key', 'best_sellers')['data']['products']) === 1);
    }

    public function test_admin_customizer_and_menu_builder_expose_storefront_settings(): void
    {
        $admin = User::factory()->create(['is_super_admin' => true]);

        $this->actingAs($admin, 'web')
            ->get('/admin/customize')
            ->assertOk()
            ->assertSee('Store contact &amp; announcement', false)
            ->assertSee('Homepage slider')
            ->assertSee('Production process')
            ->assertSee('Footer &amp; social links', false);

        $this->actingAs($admin, 'web')
            ->get('/admin/menus')
            ->assertOk()
            ->assertSee('Header main menu');

        $this->actingAs($admin, 'web')
            ->get('/admin/ecommerce/settings')
            ->assertOk()
            ->assertSee('ecommerce_base_currency', false);
    }
}
