<?php

namespace App\Providers;

use App\Support\BrandData;
use App\Support\CartManager;
use App\Support\CategoryPresenter;
use App\Support\MenuSources\BlogCategoryMenuSource;
use App\Support\MenuSources\CategoryMenuSource;
use App\Support\MenuSources\ProductMenuSource;
use App\Support\NavigationData;
use App\Support\PostPresenter;
use App\Support\Price;
use App\Support\ProductPresenter;
use App\Support\SidebarData;
use App\Support\StoreContent;
use Digbly\Core\Blog\Models\Post;
use Digbly\Core\Facades\Customize;
use Digbly\Core\Facades\MenuBox;
use Digbly\Core\Facades\NavMenu;
use Digbly\Core\Facades\PageBlock;
use Digbly\Core\Facades\PageTemplate;
use Digbly\Core\Facades\Sidebar;
use Digbly\Core\Facades\ThemeSetting;
use Digbly\Core\Facades\Widget;
use Digbly\Core\Models\Pages\PageBlock as PageBlockModel;
use Digbly\Core\Models\ThemeSidebar;
use Digbly\Core\Support\Customizes\Customize as CustomizeBuilder;
use Digbly\Core\Support\Customizes\CustomizeControl;
use Digbly\Core\Support\SidebarRenderer;
use Illuminate\Support\Collection;
use Illuminate\Support\ServiceProvider;
use Modules\Ecommerce\Models\Coupon;
use Modules\Ecommerce\Models\PaymentMethod;
use Modules\Ecommerce\Models\Product;

class FrontendServiceProvider extends ServiceProvider
{
    /** Defaults for non-translatable theme settings. */
    protected const SETTING_DEFAULTS = [
        'email' => 'hello@example.com',
        'hero_cta_url' => '/collections/all',
        'hero_cta_url_2' => '/collections/all',
        'hero_cta_url_3' => '/collections/all',
        'best_sellers_url' => '/collections/all',
        'best_sellers_count' => '4',
        'process_count' => '4',
        'news_count' => '4',
        'categories_count' => '4',
    ];

    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        $this->registerSidebars();
        $this->registerWidgets();
        $this->registerNavLocations();
        $this->registerMenuBoxes();
        $this->registerPageTemplates();
        $this->registerPageBlocks();
        $this->registerThemeSettings();
        $this->registerCustomizePanels();
        $this->registerViewComposer();
        $this->registerPartialComposers();
    }

    /**
     * Register the sidebars widgets can be assigned to.
     */
    protected function registerSidebars(): void
    {
        Sidebar::make('sidebar', fn () => [
            'label' => __('frontend.sidebar_main'),
            'description' => __('frontend.sidebar_main_description'),
        ]);
    }

    /**
     * Register the widgets of the public site. Each widget exposes a
     * component key plus a resolver whose payload the Blade partials
     * render server-side.
     */
    protected function registerWidgets(): void
    {
        Widget::make('categories', fn () => [
            'label' => __('frontend.widget_categories'),
            'description' => __('frontend.widget_categories_description'),
            'view' => 'frontend.components.widgets.categories',
            'component' => 'Widgets/Categories',
            'only' => ['sidebar'],
            'data' => fn (): array => [
                'categories' => app(SidebarData::class)
                    ->categories()
                    ->map(fn ($category) => PostPresenter::category($category))
                    ->values()
                    ->all(),
            ],
        ]);

        Widget::make('recent-posts', fn () => [
            'label' => __('frontend.widget_recent_posts'),
            'description' => __('frontend.widget_recent_posts_description'),
            'view' => 'frontend.components.widgets.recent-posts',
            'component' => 'Widgets/RecentPosts',
            'only' => ['sidebar'],
            'defaults' => ['limit' => 5],
            'data' => fn (ThemeSidebar $sidebar, array $data): array => [
                'posts' => $this->presentPosts(
                    app(SidebarData::class)->recent((int) ($data['limit'] ?? 5))
                ),
            ],
        ]);

        Widget::make('popular-posts', fn () => [
            'label' => __('frontend.widget_popular_posts'),
            'description' => __('frontend.widget_popular_posts_description'),
            'view' => 'frontend.components.widgets.popular-posts',
            'component' => 'Widgets/PopularPosts',
            'only' => ['sidebar'],
            'defaults' => ['limit' => 5],
            'data' => fn (ThemeSidebar $sidebar, array $data): array => [
                'posts' => $this->presentPosts(
                    app(SidebarData::class)->popular((int) ($data['limit'] ?? 5))
                ),
            ],
        ]);
    }

    /**
     * Editable navigation locations exposed in the admin menu builder.
     */
    protected function registerNavLocations(): void
    {
        foreach (['primary', 'footer_support', 'footer_policy', 'shop_sidebar', 'blog_sidebar'] as $location) {
            NavMenu::make($location, fn () => [
                'label' => __('frontend.nav_'.$location),
                'description' => __('frontend.nav_'.$location.'_description'),
            ]);
        }
    }

    /**
     * Content sources the menu builder can pull store items from.
     */
    protected function registerMenuBoxes(): void
    {
        MenuBox::make('product-categories', CategoryMenuSource::class, fn () => [
            'label' => __('frontend.menu_box_categories'),
            'icon' => 'folder-tree',
            'field' => 'name',
            'priority' => 30,
        ]);

        MenuBox::make('products', ProductMenuSource::class, fn () => [
            'label' => __('frontend.menu_box_products'),
            'icon' => 'shopping-bag',
            'field' => 'name',
            'priority' => 40,
        ]);

        // Replace the core blog-category box with a url-aware source so menu
        // builder items resolve to localized category URLs.
        MenuBox::make('post-categories', BlogCategoryMenuSource::class, fn () => [
            'label' => __('frontend.menu_box_blog_categories'),
            'icon' => 'folder-tree',
            'field' => 'name',
            'priority' => 20,
        ]);
    }

    /**
     * Register the page templates the homepage builder can assign to a page,
     * mapping each template to the containers its blocks are placed in.
     */
    protected function registerPageTemplates(): void
    {
        PageTemplate::make('landing', fn () => [
            'label' => __('frontend.page_template_landing'),
            'blocks' => [
                'content' => __('frontend.page_container_content'),
            ],
        ]);
    }

    /**
     * Register the blocks available to the page templates, with
     * the frontend component and data resolver used to render each block.
     */
    protected function registerPageBlocks(): void
    {
        $blocks = [
            'hero' => [],
            'spotlight' => [
                'data' => fn (PageBlockModel $block, array $data): array => [
                    'product' => $this->spotlightProduct(),
                ],
            ],
            'best_sellers' => [
                'data' => fn (PageBlockModel $block, array $data): array => [
                    'products' => ProductPresenter::collection($this->chosenProducts('favourite_products', StoreContent::count('best_sellers_count', 4))),
                ],
            ],
            'process' => [],
            'journal' => [
                'data' => fn (PageBlockModel $block, array $data): array => [
                    'posts' => $this->presentPosts($this->postsForBlock(['limit' => StoreContent::count('news_count', 4)])),
                ],
            ],
            'categories' => [
                'data' => fn (PageBlockModel $block, array $data): array => [
                    'categories' => array_slice(CategoryPresenter::tree(), 0, StoreContent::count('categories_count', 4, 6)),
                ],
            ],
            'new_arrivals' => [
                'data' => fn (PageBlockModel $block, array $data): array => [
                    'products' => ProductPresenter::collection($this->latestProducts((int) ($data['limit'] ?? 8))),
                ],
            ],
            'promo_codes' => [
                'data' => fn (PageBlockModel $block, array $data): array => [
                    'coupons' => $this->promoCoupons((int) ($data['limit'] ?? 3)),
                ],
            ],
            'services' => [],
            'posts' => [
                'data' => fn (PageBlockModel $block, array $data): array => [
                    'posts' => $this->presentPosts($this->postsForBlock($data)),
                ],
            ],
        ];

        foreach ($blocks as $key => $options) {
            $view = str_replace('_', '-', $key);

            PageBlock::make($key, fn () => $options + [
                'label' => __('frontend.page_block_'.$key),
                'view' => 'frontend.components.blocks.'.$view,
                'component' => 'Blocks/'.str_replace(' ', '', ucwords(str_replace('_', ' ', $key))),
                'translatable' => ['title', 'description'],
            ]);
        }
    }

    /**
     * @return Collection<int, Product>
     */
    protected function latestProducts(int $limit): Collection
    {
        return Product::query()
            ->published()
            ->with(['translations', 'variants', 'categories.translations'])
            ->latest()
            ->limit(max(1, $limit))
            ->get();
    }

    /**
     * Products chosen by slug in a customizer setting, else the latest ones.
     *
     * @return Collection<int, Product>
     */
    protected function chosenProducts(string $setting, int $limit): Collection
    {
        $slugs = array_values(array_filter(array_map('trim', explode(',', (string) theme_setting($setting)))));

        if ($slugs === []) {
            return $this->latestProducts($limit);
        }

        return Product::query()
            ->published()
            ->with(['translations', 'variants', 'categories.translations'])
            ->whereHas('translations', fn ($query) => $query->whereIn('slug', $slugs))
            ->limit(max(1, $limit))
            ->get();
    }

    /**
     * The product featured in the home spotlight: the customizer slug, else the
     * best rated one.
     *
     * @return array<string, mixed>|null
     */
    protected function spotlightProduct(): ?array
    {
        $slug = trim((string) theme_setting('spotlight_product'));
        $query = fn () => Product::query()
            ->published()
            ->with(['translations', 'variants', 'categories.translations']);

        $product = $slug !== ''
            ? $query()->whereHas('translations', fn ($builder) => $builder->where('slug', $slug))->first()
            : null;
        $product ??= $query()->orderByDesc('rating_count')->latest()->first();

        return $product ? ProductPresenter::detail($product) : null;
    }

    /**
     * Data for the catalogue and blog sidebars.
     */
    protected function registerPartialComposers(): void
    {
        view()->composer('frontend.components.shop-sidebar', function ($view): void {
            $view->with('sidebarMenu', app(NavigationData::class)->menu('shop_sidebar'));
            $view->with('sidebarCategories', CategoryPresenter::tree());
            $view->with('bestSellers', ProductPresenter::collection(
                Product::query()
                    ->published()
                    ->with(['translations', 'variants', 'categories.translations'])
                    ->orderByDesc('rating_count')
                    ->latest()
                    ->limit(4)
                    ->get()
            ));
        });

        view()->composer('frontend.components.blog-sidebar', function ($view): void {
            $view->with('sidebarWidgets', app(SidebarRenderer::class)->payload('sidebar'));
            $view->with('sidebarMenu', app(NavigationData::class)->menu('blog_sidebar'));
            $view->with('sidebarCategories', app(SidebarData::class)
                ->categories()
                ->map(fn ($category) => PostPresenter::category($category))
                ->values()
                ->all());
        });
    }

    /**
     * @param  Collection<int, Post>  $posts
     * @return array<int, array<string, mixed>>
     */
    protected function presentPosts(Collection $posts): array
    {
        return $posts
            ->map(fn (Post $post) => PostPresenter::post($post))
            ->values()
            ->all();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return Collection<int, Post>
     */
    protected function postsForBlock(array $data): Collection
    {
        $limit = (int) ($data['limit'] ?? 6);

        return Post::query()
            ->published()
            ->with(['translations', 'categories.translations', 'author'])
            ->latest()
            ->limit(max(1, $limit))
            ->get();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function promoCoupons(int $limit): array
    {
        return Coupon::query()
            ->where('is_active', true)
            ->where(fn ($query) => $query->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>=', now()))
            ->orderBy('expires_at')
            ->orderBy('code')
            ->limit(max(1, $limit))
            ->get()
            ->map(fn (Coupon $coupon) => [
                'id' => $coupon->getKey(),
                'code' => $coupon->code,
                'type' => $coupon->type,
                'value' => (int) $coupon->value,
                'free_shipping' => (bool) $coupon->free_shipping,
                'min_subtotal' => $coupon->min_subtotal !== null ? (int) $coupon->min_subtotal : null,
                'min_subtotal_formatted' => $coupon->min_subtotal !== null ? Price::format((int) $coupon->min_subtotal) : null,
                'max_discount' => $coupon->max_discount !== null ? (int) $coupon->max_discount : null,
                'max_discount_formatted' => $coupon->max_discount !== null ? Price::format((int) $coupon->max_discount) : null,
                'expires_at' => $coupon->expires_at?->toIso8601String(),
                'expires_label' => $coupon->expires_at?->format('d/m/Y'),
            ])
            ->values()
            ->all();
    }

    /**
     * Register the theme settings the customizer exposes.
     */
    protected function registerThemeSettings(): void
    {
        foreach ($this->customizeSections() as $section) {
            foreach ($section['controls'] as $key => $type) {
                ThemeSetting::make($key)
                    ->label(__('frontend.customize_'.$key))
                    ->type('string')
                    ->default(self::SETTING_DEFAULTS[$key] ?? null)
                    ->add();
            }
        }

        ThemeSetting::make('home_page')
            ->label(__('frontend.customize_home_page'))
            ->type('string')
            ->default(null)
            ->add();
    }

    /**
     * Customizer sections and their controls.
     *
     * @return array<string, array{priority: int, controls: array<string, string>}>
     */
    protected function customizeSections(): array
    {
        $texts = fn (array $keys): array => array_combine($keys, array_map(fn (string $key) => StoreContent::TEXTS[$key], $keys));

        $hero = [];

        foreach (range(1, StoreContent::HERO_SLIDES) as $n) {
            $suffix = $n === 1 ? '' : '_'.$n;
            $hero += ["hero_image{$suffix}" => 'image']
                + $texts(["hero_title{$suffix}", "hero_subtitle{$suffix}", "hero_cta_label{$suffix}"])
                + ["hero_cta_url{$suffix}" => 'text'];
        }

        $process = ['process_count' => 'text'];

        foreach (range(1, StoreContent::PROCESS_STEPS) as $n) {
            $process += $texts(["process_title_{$n}", "process_text_{$n}"]) + ["process_image_{$n}" => 'image'];
        }

        return [
            'store_contact' => [
                'priority' => 10,
                'controls' => $texts(['announcement']) + ['hotline' => 'text', 'email' => 'text'] + $texts(['address', 'opening_hours']),
            ],
            'store_hero' => [
                'priority' => 12,
                'controls' => $hero,
            ],
            'store_spotlight' => [
                'priority' => 13,
                'controls' => ['spotlight_product' => 'text']
                    + $texts(['spotlight_point_1', 'spotlight_point_2', 'spotlight_point_3']),
            ],
            'store_best_sellers' => [
                'priority' => 14,
                'controls' => ['favourite_products' => 'text', 'best_sellers_count' => 'text', 'best_sellers_url' => 'text'],
            ],
            'store_process' => [
                'priority' => 15,
                'controls' => $process,
            ],
            'store_news' => [
                'priority' => 16,
                'controls' => ['news_count' => 'text'],
            ],
            'store_product' => [
                'priority' => 17,
                'controls' => $texts(['assurance_1', 'assurance_2', 'assurance_3', 'assurance_4']),
            ],
            'store_categories' => [
                'priority' => 18,
                'controls' => ['categories_count' => 'text']
                    + array_fill_keys(array_map(fn (int $n) => "category_image_{$n}", range(1, 6)), 'image'),
            ],
            'store_services' => [
                'priority' => 19,
                'controls' => $texts(['service_1_title', 'service_1_text', 'service_2_title', 'service_2_text', 'service_3_title', 'service_3_text', 'service_4_title', 'service_4_text']),
            ],
            'store_footer' => [
                'priority' => 22,
                'controls' => ['home_widgets' => 'text'] + $texts(['footer_support_title', 'footer_policy_title', 'footer_services_title', 'footer_services_text', 'footer_note'])
                    + ['social_facebook' => 'text', 'social_instagram' => 'text', 'social_youtube' => 'text'],
            ],
        ];
    }

    /**
     * Register the customizer panels of the public site.
     */
    protected function registerCustomizePanels(): void
    {
        Customize::register(function (CustomizeBuilder $customize): void {
            $customize->addSection('home_page_settings', [
                'title' => __('admin.customize.home_page'),
                'priority' => 1,
            ]);

            $customize->addControl(new CustomizeControl('home_page', [
                'label' => __('admin.customize.home_page'),
                'section' => 'home_page_settings',
                'settings' => 'home_page',
                'type' => 'homepage',
                'is_theme' => true,
            ]));

            $customize->addSection('widgets', [
                'title' => __('admin.customize.widgets_title'),
                'priority' => 3,
            ]);

            $customize->addControl(new CustomizeControl('widgets', [
                'label' => __('admin.customize.widgets_title'),
                'section' => 'widgets',
                'settings' => 'widgets',
                'type' => 'widgets',
                'is_theme' => true,
            ]));

            $sections = $this->customizeSections();

            foreach ($sections as $sectionKey => $section) {
                $customize->addSection($sectionKey, [
                    'title' => __('frontend.customize_'.$sectionKey),
                    'priority' => $section['priority'],
                ]);

                foreach ($section['controls'] as $controlKey => $type) {
                    $customize->addControl(new CustomizeControl($controlKey, [
                        'label' => __('frontend.customize_'.$controlKey),
                        'section' => $sectionKey,
                        'settings' => $controlKey,
                        'type' => $type,
                        'is_theme' => true,
                    ]));
                }
            }
        });
    }

    /**
     * Share the storefront shell data with every public layout render,
     * including error pages resolved outside FrontendController.
     */
    protected function registerViewComposer(): void
    {
        view()->composer(['frontend.layout', 'errors.404'], function ($view): void {
            $data = $view->getData();

            if (! isset($data['siteName'])) {
                $view->with('siteName', app(BrandData::class)->name());
            }

            if (! isset($data['siteLogo'])) {
                $view->with('siteLogo', app(BrandData::class)->logoUrl());
            }

            if (! isset($data['messages'])) {
                $view->with('messages', trans('frontend'));
            }

            if (! isset($data['navMenu'])) {
                $navigation = app(NavigationData::class);
                $view->with('navMenu', $navigation->menu('primary'));
                $view->with('footerSupportNav', $navigation->menu('footer_support'));
                $view->with('footerPolicyNav', $navigation->menu('footer_policy'));
            }

            if (! isset($data['paymentNames'])) {
                $view->with('paymentNames', PaymentMethod::query()
                    ->with('translations')
                    ->where('is_active', true)
                    ->orderBy('position')
                    ->get()
                    ->map(fn (PaymentMethod $method) => $method->translate(app()->getLocale(), true)?->name)
                    ->filter()
                    ->values()
                    ->all());
            }

            if (! isset($data['cart'])) {
                $view->with('cart', app(CartManager::class)->summary());
            }

            if (! isset($data['flash'])) {
                $view->with('flash', [
                    'success' => session('success'),
                    'error' => session('error'),
                    'warning' => session('warning'),
                ]);
            }

        });
    }
}
