<?php

namespace Database\Seeders;

use App\Models\HomepageBlock;
use App\Models\Product;
use Illuminate\Database\Seeder;

/** Seeds the homepage banner and the curated product sections. */
class HomepageSeeder extends Seeder
{
    public function run(): void
    {
        HomepageBlock::updateOrCreate(['slug' => 'hero'], [
            'type' => HomepageBlock::TYPE_BANNER,
            'title' => 'Winter Sale',
            'subtitle' => 'Up to 30% off top games from trusted sellers. Instant digital delivery.',
            'position' => 1,
            'payload' => [
                'badge' => 'Limited time',
                'cta_label' => 'Shop the deals',
                'cta_url' => '/store?sort=price_asc',
                'image_url' => 'https://cdn.cloudflare.steamstatic.com/steam/apps/1245620/library_hero.jpg',
            ],
        ]);

        $this->productList('best-sellers', 'Best sellers', 'What everyone is playing right now', 2, [
            'Elden Ring', "Baldur's Gate 3", 'Cyberpunk 2077', 'Grand Theft Auto V',
            'Red Dead Redemption 2', 'Hogwarts Legacy', 'Helldivers 2', 'Forza Horizon 5',
        ]);

        $this->productList('deals', 'Hot deals', 'Biggest discounts across the marketplace', 3, [
            'Cyberpunk 2077', 'The Witcher 3: Wild Hunt', 'Dark Souls III', 'Sekiro: Shadows Die Twice',
            'Stardew Valley', 'Hades', 'Resident Evil 4', 'Palworld',
        ]);

        $newest = Product::orderByDesc('release_date')->limit(8)->get()->map(fn (Product $p) => $p->name)->all();
        $this->productList('new-releases', 'Latest releases', 'Fresh arrivals in the store', 4, $newest);
    }

    /** @param array<int, string> $productNames */
    private function productList(string $slug, string $title, string $subtitle, int $position, array $productNames): void
    {
        $block = HomepageBlock::updateOrCreate(['slug' => $slug], [
            'type' => HomepageBlock::TYPE_PRODUCT_LIST,
            'title' => $title,
            'subtitle' => $subtitle,
            'position' => $position,
        ]);

        $sync = [];
        foreach ($productNames as $order => $name) {
            $product = Product::where('name', $name)->first();
            if ($product) {
                $sync[$product->id] = ['position' => $order];
            }
        }
        $block->products()->sync($sync);
    }
}
