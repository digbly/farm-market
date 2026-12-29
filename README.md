# Farm Market — Digbly CMS Template

A clean food, farm produce and honey storefront for [Digbly CMS](https://github.com/digbly/cms). The demo shop is called *Amber Meadow*.

## Features

- Home page assembled from page blocks: three-slide hero, featured product with variants, best sellers, numbered production process and news. Category tiles, new arrivals, service promises, promo codes and blog post blocks can also be added.
- Catalogue with a category sidebar, filters and sorting; product pages with variants, tabs and reviews; cart, promo codes and checkout (via [digbly/ecommerce](https://github.com/digbly/ecommerce-module)).
- Blog with a sidebar, static pages, search and error pages.
- English and Vietnamese, responsive, Tailwind CSS 4.

## Setup

```bash
git clone git@github.com:digbly/farm-market.git
cd farm-market
composer setup
pnpm install && pnpm run build
php artisan storage:link
php artisan db:seed              # test@example.com / password
php artisan demo:seed            # bilingual demo store, safe to run again
php artisan permission:generate
php artisan make:user --super-admin
php artisan serve
```

`composer setup` uses the database configured in `.env` (SQLite by default).

## Editing from the admin panel

| What | Where |
| --- | --- |
| Home page sections, their order and headings (per language) | Customize → Home page |
| Announcement bar, hotline, address, opening hours | Customize → Store contact & announcement |
| Slides (image, title, text, button and link) | Customize → Homepage slider |
| Featured product and its highlights | Customize → Featured product |
| Best sellers: which products, how many, "see more" link | Customize → Best sellers |
| Process steps: number, titles, texts, images | Customize → Production process |
| Number of articles, category tiles, promises, footer, social links | Customize |
| Header menu, footer link columns, sidebar menu | Menus (four locations) |
| Blog sidebar widgets | Customize → Widgets |
| Logo and site name | Customize → Site identity |
| Products, categories, coupons, payment, shipping | Shop |
| Articles and their thumbnails | Blog |

Copy left empty in the customizer falls back to the translated default in `resources/lang`. A value typed in the customizer is shown in every language.

## Images

Demo photographs come from Wikimedia Commons under public domain or Creative Commons licences. Sources, authors and licences are listed in [database/data/farm-market/SOURCES.md](database/data/farm-market/SOURCES.md). Keep that attribution if you reuse them.

## Development

```bash
php artisan test
vendor/bin/pint --test app tests database routes config resources bootstrap/app.php
pnpm run build
```

## License

Based on Digbly CMS, released under the Common Public Attribution License 1.0 (CPAL-1.0). See [LICENSE](LICENSE).
