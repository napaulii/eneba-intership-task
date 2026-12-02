<?php

namespace Database\Seeders;

use App\Enums\KeyStatus;
use App\Models\DigitalKey;
use App\Models\Offer;
use App\Models\Product;
use App\Models\Seller;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Seeds products, fictional sellers, seller offers and fictional activation keys.
 * Safe to run more than once: products/sellers/offers are matched by their natural keys.
 */
class MarketplaceSeeder extends Seeder
{
    /** Fictional sellers: name => rating, and a price factor (cheaper vs. pricier sellers). */
    private const SELLERS = [
        'KeyVault' => ['rating' => 4.9, 'factor' => 0.97],
        'PixelMarket' => ['rating' => 4.7, 'factor' => 0.90],
        'GameStash' => ['rating' => 4.5, 'factor' => 0.84],
        'LootLane' => ['rating' => 4.8, 'factor' => 1.02],
    ];

    /** Product names that are on sale: their offers show a crossed-out list price. */
    private const DEALS = [
        'Cyberpunk 2077', 'The Witcher 3: Wild Hunt', 'Dark Souls III', 'Sekiro: Shadows Die Twice',
        'Stardew Valley', 'Hades', 'Terraria', 'Resident Evil 4', 'Palworld', 'Cuphead',
    ];

    /**
     * name, Steam app id (used only for the cover artwork URL), platform, region,
     * genre, release date, reference price in cents, description.
     */
    private const PRODUCTS = [
        ['Cyberpunk 2077', 1091500, 'Steam', 'Global', 'RPG', '2020-12-10', 2999, 'An open-world action RPG set in the neon-soaked Night City. Become a mercenary outlaw chasing a one-of-a-kind implant that holds the key to immortality.'],
        ['Elden Ring', 1245620, 'Steam', 'Global', 'Action RPG', '2022-02-25', 3999, 'Rise, Tarnished, and be guided by grace to brandish the power of the Elden Ring in the Lands Between. A vast fantasy world created with George R. R. Martin.'],
        ["Baldur's Gate 3", 1086940, 'Steam', 'Global', 'RPG', '2023-08-03', 4499, 'Gather your party and return to the Forgotten Realms in a tale of fellowship and betrayal, survival and sacrifice, and the lure of absolute power.'],
        ['The Witcher 3: Wild Hunt', 292030, 'Steam', 'Global', 'RPG', '2015-05-18', 1299, 'As monster slayer Geralt of Rivia, hunt down the Child of Prophecy in a vast open world rich with merchant cities, pirate islands and forgotten caverns.'],
        ['Red Dead Redemption 2', 1174180, 'Xbox', 'Europe', 'Action Adventure', '2019-11-05', 2999, 'America, 1899. After a robbery goes badly wrong, Arthur Morgan and the Van der Linde gang are forced to flee across the rugged heartland.'],
        ['Hades', 1145360, 'Nintendo Switch', 'North America', 'Roguelike', '2020-09-17', 1999, 'Defy the god of the dead as you hack and slash out of the Underworld in this rogue-like dungeon crawler from the creators of Bastion and Transistor.'],
        ['Stardew Valley', 413150, 'Steam', 'Global', 'Simulation', '2016-02-26', 1099, "You've inherited your grandfather's old farm plot in Stardew Valley. Armed with hand-me-down tools and a few coins, set out to begin your new life."],
        ['Hollow Knight', 367520, 'Steam', 'Global', 'Metroidvania', '2017-02-24', 1099, 'Forge your own path in Hollow Knight! An epic action adventure through a vast ruined kingdom of insects and heroes.'],
        ['Terraria', 105600, 'Steam', 'Global', 'Sandbox', '2011-05-16', 749, 'Dig, fight, explore, build! Nothing is impossible in this action-packed adventure game. The world is your canvas and the ground itself is your paint.'],
        ['Grand Theft Auto V', 271590, 'PlayStation', 'Europe', 'Action', '2013-09-17', 1899, 'When a young street hustler, a retired bank robber and a terrifying psychopath land themselves in trouble, they must pull off a series of dangerous heists.'],
        ['Portal 2', 620, 'Steam', 'Global', 'Puzzle', '2011-04-18', 649, 'The sequel to the acclaimed Portal, with new puzzle elements, a co-op campaign, and a cast of memorable characters.'],
        ['Dark Souls III', 374320, 'Steam', 'Europe', 'Action RPG', '2016-04-12', 1999, 'As fires fade and the world falls into ruin, journey into a universe filled with colossal enemies and environments in this challenging action RPG.'],
        ['Sekiro: Shadows Die Twice', 814380, 'Steam', 'Global', 'Action', '2019-03-22', 3499, 'Carve your own clever path to vengeance in an original adventure from FromSoftware, set in Sengoku-era Japan.'],
        ['Resident Evil 4', 2050650, 'Xbox', 'Global', 'Survival Horror', '2023-03-24', 3499, 'Survival is just the beginning. Leon S. Kennedy is sent to rescue the US president\'s daughter in a rural European village in this reimagined classic.'],
        ['Hogwarts Legacy', 990080, 'PlayStation', 'North America', 'Action RPG', '2023-02-10', 3999, 'Experience Hogwarts in the 1800s. Your character holds the key to an ancient secret that threatens to tear the wizarding world apart.'],
        ['Palworld', 1623730, 'Steam', 'Global', 'Survival', '2024-01-19', 2499, 'Fight, farm, build and work alongside mysterious creatures called Pals in this completely new multiplayer, open-world survival and crafting game.'],
        ['Helldivers 2', 553850, 'Steam', 'Global', 'Shooter', '2024-02-08', 3499, 'The Galaxy\'s last line of offence. Enlist in the Helldivers and fight for freedom across a hostile galaxy in a fast, frantic third-person shooter.'],
        ['Dave the Diver', 1868140, 'Nintendo Switch', 'Europe', 'Adventure', '2023-06-28', 1999, 'Dive into the mysterious Blue Hole by day and run a sushi restaurant by night in this addictive indie adventure.'],
        ['Cuphead', 268910, 'Xbox', 'United Kingdom', 'Platformer', '2017-09-29', 1699, 'A classic run and gun action game heavily focused on boss battles, inspired by cartoons of the 1930s.'],
        ['Celeste', 504230, 'Epic Games', 'Global', 'Platformer', '2018-01-25', 1399, 'Help Madeline survive her inner demons on her journey to the top of Celeste Mountain in this super-tight, hand-crafted platformer.'],
        ['It Takes Two', 1426210, 'EA App', 'Global', 'Co-op Adventure', '2021-03-26', 3499, 'Embark on the craziest journey of your life in a genre-bending platform adventure created purely for co-op.'],
        ['Deep Rock Galactic', 548430, 'Steam', 'Global', 'Co-op Shooter', '2020-05-13', 2999, 'Rock and Stone! A 1-4 player co-op FPS featuring badass space Dwarves, 100% destructible environments and procedurally-generated caves.'],
        ['Forza Horizon 5', 1551360, 'Xbox', 'Global', 'Racing', '2021-11-09', 5999, 'Your ultimate Horizon Adventure awaits! Explore the vibrant open world landscapes of Mexico with limitless, fun driving action in hundreds of cars.'],
    ];

    public function run(): void
    {
        $sellers = [];
        foreach (self::SELLERS as $name => $data) {
            $sellers[$name] = Seller::updateOrCreate(['name' => $name], ['rating' => $data['rating']]);
        }

        foreach (self::PRODUCTS as $i => [$name, $appId, $platform, $region, $genre, $release, $base, $description]) {
            $product = Product::updateOrCreate(
                ['slug' => Str::slug($name.' '.$platform)],
                [
                    'name' => $name,
                    'description' => $description,
                    'cover_image_url' => "https://cdn.cloudflare.steamstatic.com/steam/apps/{$appId}/library_600x900.jpg",
                    'platform' => $platform,
                    'region' => $region,
                    'genre' => $genre,
                    'release_date' => $release,
                ],
            );

            $onSale = in_array($name, self::DEALS, true);

            // Every product is sold by 3 of the 4 sellers (rotating which one is left out).
            $sellerNames = array_keys(self::SELLERS);
            $skip = $i % count($sellerNames);

            foreach ($sellerNames as $s => $sellerName) {
                if ($s === $skip) {
                    continue;
                }

                // Deterministic per-offer jitter so prices differ, but reseeding gives the same data.
                $jitter = 0.97 + (crc32($product->slug.$sellerName) % 7) / 100;
                $price = (int) round($base * self::SELLERS[$sellerName]['factor'] * $jitter);
                $price = intdiv($price, 10) * 10 + 9; // prices like 19.99

                $offer = Offer::updateOrCreate(
                    ['product_id' => $product->id, 'seller_id' => $sellers[$sellerName]->id],
                    [
                        'price_cents' => $onSale ? (int) round($price * 0.7) : $price,
                        'original_price_cents' => $onSale ? $price : null,
                    ],
                );

                $this->seedKeys($offer, 3 + crc32($offer->product_id.'-'.$offer->seller_id) % 6);
            }
        }
    }

    /** Create fictional activation keys (only if this offer has none yet). */
    private function seedKeys(Offer $offer, int $count): void
    {
        if ($offer->digitalKeys()->exists()) {
            return;
        }

        for ($n = 0; $n < $count; $n++) {
            DigitalKey::create([
                'offer_id' => $offer->id,
                'key' => $this->fakeKey(),
                'status' => KeyStatus::Available,
            ]);
        }
    }

    /** e.g. "K7QD2-9XMBR-4TWHE" — clearly fictional, no real license. */
    private function fakeKey(): string
    {
        $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'; // no look-alike characters
        $groups = [];
        for ($g = 0; $g < 3; $g++) {
            $groups[] = substr(str_shuffle(str_repeat($chars, 5)), 0, 5);
        }

        return implode('-', $groups);
    }
}
