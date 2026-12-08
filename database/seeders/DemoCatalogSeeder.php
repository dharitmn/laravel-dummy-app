<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Modules\Catalog\Models\Attribute;
use App\Modules\Catalog\Models\AttributeValue;
use App\Modules\Catalog\Models\Brand;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\HsnCode;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Catalog\Services\AttributeService;
use App\Modules\Catalog\Services\BrandService;
use App\Modules\Catalog\Services\CategoryService;
use App\Modules\Catalog\Services\HsnCodeService;
use App\Modules\Catalog\Services\ProductImageService;
use App\Modules\Catalog\Services\ProductService;
use App\Modules\Catalog\Services\ProductVariantService;
use App\Modules\Inventory\Enums\AdjustmentReason;
use App\Modules\Inventory\Services\StockService;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Demo catalogue for local development and demos: categories, brands, HSN codes, size and
 * colour options, about 50 published products with variants, placeholder images and stock.
 *
 * All names and descriptions are invented for this project; nothing is copied from another
 * store. Every SKU starts with DEMO- so the rows are easy to find, and running the seeder
 * again skips products that already exist. It refuses to run in production.
 *
 * The HSN codes it adds carry example GST rates, stored as data like any HSN code added in
 * the admin (D6). An existing code is reused, never changed. Check the rates before using
 * them for real sales.
 *
 *   php artisan db:seed --class=DemoCatalogSeeder
 */
class DemoCatalogSeeder extends Seeder
{
    public const SKU_PREFIX = 'DEMO-';

    /** Category slug => [name, parent slug or null, description]. Parents come first. */
    private const CATEGORIES = [
        'fashion' => ['Fashion', null, 'Everyday clothing and footwear.'],
        'mens-t-shirts' => ["Men's T-Shirts", 'fashion', 'Cotton tees for every day.'],
        'womens-kurtas' => ["Women's Kurtas", 'fashion', 'Kurtas and kurta sets in cotton and rayon.'],
        'footwear' => ['Footwear', 'fashion', 'Sneakers, sandals and slip-ons.'],
        'electronics' => ['Electronics', null, 'Audio and mobile accessories.'],
        'audio' => ['Headphones & Speakers', 'electronics', 'Earbuds, headphones and portable speakers.'],
        'mobile-accessories' => ['Mobile Accessories', 'electronics', 'Chargers, cables, power banks and cases.'],
        'home-kitchen' => ['Home & Kitchen', null, 'Cookware, décor and furnishing.'],
        'cookware' => ['Cookware', 'home-kitchen', 'Pans, kadais and pressure cookers.'],
        'home-decor' => ['Home Décor & Furnishing', 'home-kitchen', 'Cushion covers, bedsheets and throws.'],
        'beauty' => ['Beauty & Personal Care', null, 'Skin and hair care.'],
        'skin-care' => ['Skin Care', 'beauty', 'Cleansers, serums, moisturisers and sunscreen.'],
        'hair-care' => ['Hair Care', 'beauty', 'Hair oils, shampoos and conditioners.'],
        'grocery' => ['Grocery & Gourmet', null, 'Tea, coffee, dry fruits and snacks.'],
        'tea-coffee' => ['Tea & Coffee', 'grocery', 'Loose-leaf tea and filter coffee.'],
        'snacks-dry-fruits' => ['Snacks & Dry Fruits', 'grocery', 'Nuts, dried fruit and snack mixes.'],
        'sports-fitness' => ['Sports & Fitness', null, 'Gear for home workouts and yoga.'],
        'yoga-fitness' => ['Yoga & Fitness', 'sports-fitness', 'Mats, blocks, bands and bottles.'],
    ];

    /** Invented brand names. */
    private const BRANDS = [
        'Urban Thread', 'Indigo Loom', 'Trekline', 'VoltEdge', 'Saffron Kitchen',
        'Pebble & Co', 'Nilgiri Naturals', 'Malabar Pantry', 'Asana Active',
    ];

    /** HSN code => [description, example GST rate]. */
    private const HSN_CODES = [
        '6109' => ['T-shirts, knitted or crocheted', '5.00'],
        '6204' => ["Women's suits and kurtas, not knitted", '5.00'],
        '6404' => ['Footwear with textile uppers', '5.00'],
        '8518' => ['Headphones, earphones and loudspeakers', '18.00'],
        '8504' => ['Chargers and power banks', '18.00'],
        '3926' => ['Plastic articles such as phone cases', '18.00'],
        '7323' => ['Iron and steel kitchenware', '5.00'],
        '6304' => ['Furnishing articles such as cushion covers', '5.00'],
        '6302' => ['Bed linen', '5.00'],
        '3304' => ['Skin care preparations', '18.00'],
        '3305' => ['Hair care preparations', '5.00'],
        '0902' => ['Tea', '5.00'],
        '0901' => ['Coffee', '5.00'],
        '0801' => ['Cashew nuts', '5.00'],
        '0806' => ['Raisins and dried grapes', '5.00'],
        '9506' => ['Sports and fitness equipment', '5.00'],
    ];

    /** Attribute name => values in display order. */
    private const ATTRIBUTES = [
        'Size' => ['S', 'M', 'L', 'XL', 'UK 6', 'UK 7', 'UK 8', 'UK 9', 'UK 10'],
        'Colour' => ['Black', 'White', 'Navy', 'Olive', 'Maroon', 'Mustard', 'Teal', 'Grey', 'Blue', 'Red', 'Purple'],
        'Weight' => ['100 g', '200 g', '250 g', '500 g', '1 kg'],
        'Volume' => ['50 ml', '100 ml', '200 ml', '500 ml'],
        'Capacity' => ['3 L', '5 L'],
    ];

    /** Placeholder background colour per top-level category. */
    private const COLOURS = [
        'fashion' => [79, 70, 229],
        'electronics' => [15, 118, 110],
        'home-kitchen' => [194, 65, 12],
        'beauty' => [190, 24, 93],
        'grocery' => [101, 163, 13],
        'sports-fitness' => [3, 105, 161],
    ];

    /** @var array<string, Category> */
    private array $categories = [];

    /** @var array<string, Brand> */
    private array $brands = [];

    /** @var array<string, HsnCode> */
    private array $hsnCodes = [];

    /** @var array<string, array<string, AttributeValue>> attribute name => value => model */
    private array $values = [];

    public function __construct(
        private readonly CategoryService $categoryService,
        private readonly BrandService $brandService,
        private readonly HsnCodeService $hsnCodeService,
        private readonly AttributeService $attributeService,
        private readonly ProductService $productService,
        private readonly ProductVariantService $variantService,
        private readonly ProductImageService $imageService,
        private readonly StockService $stock,
    ) {
    }

    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->error('The demo catalogue is for development only and is not added in production.');

            return;
        }

        $this->ensureCategories();
        $this->ensureBrands();
        $this->ensureHsnCodes();
        $this->ensureAttributes();

        $added = 0;
        $skipped = 0;

        foreach (self::products() as $item) {
            $variants = $this->variantRows($item);

            if (ProductVariant::withTrashed()->where('sku', $variants[0]['sku'])->exists()) {
                $skipped++;

                continue;
            }

            DB::transaction(fn () => $this->addProduct($item, $variants));
            $added++;
        }

        $this->command?->info("Demo catalogue: {$added} products added, {$skipped} already present.");
    }

    private function ensureCategories(): void
    {
        foreach (self::CATEGORIES as $slug => [$name, $parent, $description]) {
            $this->categories[$slug] = Category::query()->where('slug', $slug)->first()
                ?? $this->categoryService->create([
                    'name' => $name,
                    'slug' => $slug,
                    'description' => $description,
                    'parent_id' => $parent ? $this->categories[$parent]->id : null,
                    'position' => count($this->categories) + 1,
                    'is_active' => true,
                ]);
        }
    }

    private function ensureBrands(): void
    {
        foreach (self::BRANDS as $name) {
            $this->brands[$name] = Brand::query()->where('slug', Str::slug($name))->first()
                ?? $this->brandService->create(['name' => $name, 'is_active' => true]);
        }
    }

    private function ensureHsnCodes(): void
    {
        foreach (self::HSN_CODES as $code => [$description, $rate]) {
            $this->hsnCodes[$code] = HsnCode::query()->where('code', $code)->first()
                ?? $this->hsnCodeService->create([
                    'code' => (string) $code,
                    'description' => $description.' (demo rate, check before going live)',
                    'gst_rate' => $rate,
                    'is_active' => true,
                ]);
        }
    }

    private function ensureAttributes(): void
    {
        foreach (self::ATTRIBUTES as $name => $values) {
            $attribute = Attribute::query()->where('slug', Str::slug($name))->first()
                ?? $this->attributeService->create(['name' => $name]);

            foreach ($values as $value) {
                $this->values[$name][$value] = $attribute->values()->where('value', $value)->first()
                    ?? $this->attributeService->addValue($attribute, ['value' => $value]);
            }
        }
    }

    /**
     * @param  array<string, mixed>  $item
     * @param  list<array<string, mixed>>  $variants
     */
    private function addProduct(array $item, array $variants): void
    {
        $first = array_shift($variants);

        $product = $this->productService->create([
            'category_id' => $this->categories[$item['category']]->id,
            'brand_id' => $this->brands[$item['brand']]->id,
            'hsn_code_id' => $this->hsnCodes[$item['hsn']]->id,
            'name' => $item['name'],
            'description' => $item['description'],
            'is_featured' => $item['featured'] ?? false,
            'variant' => $this->variantData($first),
        ]);

        foreach ($variants as $variant) {
            $this->variantService->create($product, $this->variantData($variant));
        }

        foreach ($product->variants()->get() as $variant) {
            $quantity = self::stockFor($variant->sku);

            if ($quantity > 0) {
                $this->stock->adjust($variant, $quantity, AdjustmentReason::Received, 'Demo catalogue opening stock');
            }
        }

        $this->addPlaceholderImage($product, $item);
        $this->productService->publish($product);
    }

    /**
     * One row per variant: the cartesian product of "options" at one price, or the
     * explicit "variants" list when sizes are priced differently.
     *
     * @param  array<string, mixed>  $item
     * @return list<array{sku: string, price: int|float, mrp: int|float, grams: int, values: array<string, string>}>
     */
    private function variantRows(array $item): array
    {
        $base = self::SKU_PREFIX.$item['code'];

        if (isset($item['variants'])) {
            return array_map(fn (array $row) => [
                'sku' => $base.'-'.self::skuPart(implode('-', $row['values'])),
                'price' => $row['price'],
                'mrp' => $row['mrp'],
                'grams' => $row['grams'],
                'values' => $row['values'],
            ], $item['variants']);
        }

        $combinations = [[]];
        foreach ($item['options'] ?? [] as $attribute => $values) {
            $next = [];
            foreach ($combinations as $combination) {
                foreach ($values as $value) {
                    $next[] = $combination + [$attribute => $value];
                }
            }
            $combinations = $next;
        }

        return array_map(fn (array $values) => [
            'sku' => $values === [] ? $base : $base.'-'.self::skuPart(implode('-', $values)),
            'price' => $item['price'],
            'mrp' => $item['mrp'],
            'grams' => $item['grams'],
            'values' => $values,
        ], $combinations);
    }

    /**
     * @param  array{sku: string, price: int|float, mrp: int|float, grams: int, values: array<string, string>}  $row
     * @return array<string, mixed>
     */
    private function variantData(array $row): array
    {
        $valueIds = [];
        foreach ($row['values'] as $attribute => $value) {
            $valueIds[] = $this->values[$attribute][$value]->id;
        }

        return [
            'sku' => $row['sku'],
            'price' => number_format((float) $row['price'], 2, '.', ''),
            'mrp' => number_format((float) $row['mrp'], 2, '.', ''),
            'weight_grams' => $row['grams'],
            'is_active' => true,
            'attribute_value_ids' => $valueIds,
        ];
    }

    private static function skuPart(string $text): string
    {
        return strtoupper(str_replace(' ', '', $text));
    }

    /**
     * Opening stock, fixed per SKU so every run gives the same numbers: mostly 8 to 60,
     * with some low and some sold-out variants so those badges can be seen.
     */
    public static function stockFor(string $sku): int
    {
        $n = crc32($sku) % 100;

        return match (true) {
            $n < 6 => 0,
            $n < 14 => 2 + $n % 3,
            default => 8 + $n % 53,
        };
    }

    /**
     * A square PNG with the product and brand name on the category colour. It goes through
     * ProductImageService, like an upload from the admin.
     *
     * @param  array<string, mixed>  $item
     */
    private function addPlaceholderImage(Product $product, array $item): void
    {
        if (! function_exists('imagecreatetruecolor')) {
            return;
        }

        $top = $this->categories[$item['category']]->parent_id
            ? array_search($this->categories[$item['category']]->parent_id, array_map(fn (Category $c) => $c->id, $this->categories), true)
            : $item['category'];
        [$r, $g, $b] = self::COLOURS[$top] ?? [55, 65, 81];

        $size = 800;
        $image = imagecreatetruecolor($size, $size);
        imagefill($image, 0, 0, imagecolorallocate($image, $r, $g, $b));
        $light = imagecolorallocatealpha($image, 255, 255, 255, 100);
        imagefilledellipse($image, (int) ($size * 0.82), (int) ($size * 0.18), 420, 420, $light);
        imagefilledellipse($image, (int) ($size * 0.12), (int) ($size * 0.9), 300, 300, $light);
        $white = imagecolorallocate($image, 255, 255, 255);

        $font = base_path('vendor/endroid/qr-code/assets/open_sans.ttf');
        $lines = explode("\n", wordwrap($item['name'], 18, "\n", true));

        if (is_file($font) && function_exists('imagettftext')) {
            $y = (int) ($size / 2 - (count($lines) * 62) / 2 + 40);
            foreach ($lines as $line) {
                $box = imagettfbbox(44, 0, $font, $line);
                imagettftext($image, 44, 0, (int) (($size - ($box[2] - $box[0])) / 2), $y, $white, $font, $line);
                $y += 62;
            }
            $box = imagettfbbox(24, 0, $font, $item['brand']);
            imagettftext($image, 24, 0, (int) (($size - ($box[2] - $box[0])) / 2), $y + 30, $white, $font, $item['brand']);
        } else {
            $y = (int) ($size / 2 - count($lines) * 10);
            foreach ($lines as $line) {
                imagestring($image, 5, (int) (($size - strlen($line) * 9) / 2), $y, $line, $white);
                $y += 20;
            }
        }

        $path = tempnam(sys_get_temp_dir(), 'demo-img');
        imagepng($image, $path);

        try {
            $file = new UploadedFile($path, $product->slug.'.png', 'image/png', null, true);
            $this->imageService->store($product, $file, ['alt' => $item['name']]);
        } finally {
            @unlink($path);
        }
    }

    /**
     * The demo products. "code" makes the SKUs; "options" gives every combination one
     * price, "variants" lists variants with their own price and weight.
     *
     * @return list<array<string, mixed>>
     */
    public static function products(): array
    {
        return [
            // Men's T-shirts
            [
                'code' => 'TS01', 'category' => 'mens-t-shirts', 'brand' => 'Urban Thread', 'hsn' => '6109', 'featured' => true,
                'name' => 'Classic Crew Neck Cotton T-Shirt', 'price' => 449, 'mrp' => 799, 'grams' => 180,
                'options' => ['Colour' => ['Black', 'Navy', 'Olive'], 'Size' => ['M', 'L', 'XL']],
                'description' => "A soft 180 GSM combed-cotton tee with a ribbed crew neck that keeps its shape wash after wash.\n\nRegular fit. Machine wash cold, inside out.",
            ],
            [
                'code' => 'TS02', 'category' => 'mens-t-shirts', 'brand' => 'Urban Thread', 'hsn' => '6109',
                'name' => 'Slub Cotton Henley T-Shirt', 'price' => 599, 'mrp' => 999, 'grams' => 200,
                'options' => ['Colour' => ['Maroon', 'Grey'], 'Size' => ['S', 'M', 'L', 'XL']],
                'description' => "Textured slub cotton with a three-button placket for a relaxed, lived-in look.\n\nSlim fit. Pairs well with chinos or denim.",
            ],
            [
                'code' => 'TS03', 'category' => 'mens-t-shirts', 'brand' => 'Trekline', 'hsn' => '6109',
                'name' => 'Dry-Fit Training T-Shirt', 'price' => 529, 'mrp' => 899, 'grams' => 150,
                'options' => ['Colour' => ['Black', 'Teal'], 'Size' => ['M', 'L', 'XL']],
                'description' => "Lightweight polyester knit that pulls sweat away from the skin and dries quickly.\n\nFlat seams to prevent chafing during runs and gym sessions.",
            ],
            [
                'code' => 'TS04', 'category' => 'mens-t-shirts', 'brand' => 'Urban Thread', 'hsn' => '6109',
                'name' => 'Oversized Graphic Print T-Shirt', 'price' => 649, 'mrp' => 1099, 'grams' => 220,
                'options' => ['Colour' => ['White', 'Black'], 'Size' => ['M', 'L', 'XL']],
                'description' => "Drop-shoulder oversized tee with a screen-printed mountain sketch on the back.\n\nHeavyweight 220 GSM cotton.",
            ],
            [
                'code' => 'TS05', 'category' => 'mens-t-shirts', 'brand' => 'Urban Thread', 'hsn' => '6109',
                'name' => 'Pique Polo T-Shirt', 'price' => 699, 'mrp' => 1299, 'grams' => 230,
                'options' => ['Colour' => ['Navy', 'White', 'Olive'], 'Size' => ['M', 'L', 'XL']],
                'description' => "Breathable cotton pique polo with a two-button placket and ribbed collar.\n\nSmart enough for the office, easy enough for the weekend.",
            ],

            // Women's kurtas
            [
                'code' => 'KU01', 'category' => 'womens-kurtas', 'brand' => 'Indigo Loom', 'hsn' => '6204', 'featured' => true,
                'name' => 'Block Print Straight Cotton Kurta', 'price' => 899, 'mrp' => 1599, 'grams' => 250,
                'options' => ['Colour' => ['Blue', 'Mustard'], 'Size' => ['S', 'M', 'L', 'XL']],
                'description' => "Hand block-printed floral motifs on breathable cotton, with three-quarter sleeves and side slits.\n\nCalf length. Gentle hand wash recommended.",
            ],
            [
                'code' => 'KU02', 'category' => 'womens-kurtas', 'brand' => 'Indigo Loom', 'hsn' => '6204',
                'name' => 'Anarkali Rayon Kurta', 'price' => 1199, 'mrp' => 2199, 'grams' => 320,
                'options' => ['Colour' => ['Maroon', 'Teal'], 'Size' => ['S', 'M', 'L', 'XL']],
                'description' => "Flared Anarkali silhouette in soft rayon with a gold foil print on the yoke.\n\nIdeal for festive gatherings.",
            ],
            [
                'code' => 'KU03', 'category' => 'womens-kurtas', 'brand' => 'Indigo Loom', 'hsn' => '6204',
                'name' => 'Chikankari Embroidered Kurta', 'price' => 1499, 'mrp' => 2499, 'grams' => 260,
                'options' => ['Colour' => ['White', 'Mustard'], 'Size' => ['S', 'M', 'L']],
                'description' => "Fine thread embroidery inspired by traditional chikankari, on a light cotton-blend base.\n\nWear with leggings or palazzos.",
            ],
            [
                'code' => 'KU04', 'category' => 'womens-kurtas', 'brand' => 'Indigo Loom', 'hsn' => '6204',
                'name' => 'Kurta, Pant and Dupatta Set', 'price' => 1899, 'mrp' => 3499, 'grams' => 550,
                'options' => ['Colour' => ['Purple', 'Olive'], 'Size' => ['M', 'L', 'XL']],
                'description' => "A coordinated three-piece set: printed kurta, straight pants and a lightweight chiffon dupatta.\n\nEverything you need for one easy festive look.",
            ],
            [
                'code' => 'KU05', 'category' => 'womens-kurtas', 'brand' => 'Indigo Loom', 'hsn' => '6204',
                'name' => 'Handloom Khadi A-Line Kurta', 'price' => 1099, 'mrp' => 1799, 'grams' => 270,
                'options' => ['Colour' => ['Grey', 'Blue'], 'Size' => ['S', 'M', 'L', 'XL']],
                'description' => "Handwoven khadi cotton that gets softer with every wash. A-line cut with patch pockets.\n\nEach piece has small weave variations that make it unique.",
            ],

            // Footwear
            [
                'code' => 'FW01', 'category' => 'footwear', 'brand' => 'Trekline', 'hsn' => '6404', 'featured' => true,
                'name' => 'Everyday Knit Running Shoes', 'price' => 1799, 'mrp' => 2999, 'grams' => 620,
                'options' => ['Colour' => ['Black', 'Grey'], 'Size' => ['UK 7', 'UK 8', 'UK 9', 'UK 10']],
                'description' => "Breathable knit upper with a cushioned EVA midsole for daily runs and long walks.\n\nRubber outsole with a grippy wave pattern.",
            ],
            [
                'code' => 'FW02', 'category' => 'footwear', 'brand' => 'Urban Thread', 'hsn' => '6404',
                'name' => 'Canvas Low-Top Sneakers', 'price' => 999, 'mrp' => 1699, 'grams' => 700,
                'options' => ['Colour' => ['White', 'Navy'], 'Size' => ['UK 6', 'UK 7', 'UK 8', 'UK 9']],
                'description' => "Classic canvas sneakers with a vulcanised rubber sole and a padded collar.\n\nGoes with almost everything.",
            ],
            [
                'code' => 'FW03', 'category' => 'footwear', 'brand' => 'Trekline', 'hsn' => '6404',
                'name' => 'Trail Sports Sandals', 'price' => 1299, 'mrp' => 1999, 'grams' => 540,
                'options' => ['Colour' => ['Black', 'Olive'], 'Size' => ['UK 7', 'UK 8', 'UK 9', 'UK 10']],
                'description' => "Adjustable hook-and-loop straps, a contoured footbed and a lugged sole for wet trails.\n\nQuick-drying webbing.",
            ],
            [
                'code' => 'FW04', 'category' => 'footwear', 'brand' => 'Urban Thread', 'hsn' => '6404',
                'name' => 'Slip-On Loafers', 'price' => 1499, 'mrp' => 2499, 'grams' => 600,
                'options' => ['Colour' => ['Black', 'Navy'], 'Size' => ['UK 7', 'UK 8', 'UK 9']],
                'description' => "Textile slip-ons with a cushioned insole and a flexible sole for all-day comfort.\n\nNo laces, no fuss.",
            ],

            // Audio
            [
                'code' => 'AU01', 'category' => 'audio', 'brand' => 'VoltEdge', 'hsn' => '8518', 'featured' => true,
                'name' => 'Wireless Earbuds with Noise Cancellation', 'price' => 2499, 'mrp' => 4999, 'grams' => 60,
                'options' => ['Colour' => ['Black', 'White']],
                'description' => "Active noise cancellation, four microphones for clear calls and up to 36 hours of playback with the case.\n\nIPX5 sweat resistance. USB-C fast charging.",
            ],
            [
                'code' => 'AU02', 'category' => 'audio', 'brand' => 'VoltEdge', 'hsn' => '8518',
                'name' => 'Over-Ear Bluetooth Headphones', 'price' => 3299, 'mrp' => 5999, 'grams' => 260,
                'options' => ['Colour' => ['Black', 'Navy']],
                'description' => "Large 40 mm drivers, soft memory-foam ear cushions and up to 50 hours of battery life.\n\nFolds flat for travel.",
            ],
            [
                'code' => 'AU03', 'category' => 'audio', 'brand' => 'VoltEdge', 'hsn' => '8518',
                'name' => 'Portable Bluetooth Speaker 10W', 'price' => 1599, 'mrp' => 2999, 'grams' => 420,
                'options' => ['Colour' => ['Black', 'Blue', 'Red']],
                'description' => "Room-filling 10W sound in a rugged, waterproof body with a carry strap.\n\nPair two speakers for stereo.",
            ],
            [
                'code' => 'AU04', 'category' => 'audio', 'brand' => 'VoltEdge', 'hsn' => '8518',
                'name' => 'Neckband Earphones', 'price' => 999, 'mrp' => 1999, 'grams' => 35,
                'options' => ['Colour' => ['Black', 'Teal']],
                'description' => "Magnetic earbuds on a flexible neckband, with 25 hours of playback and quick charge.\n\nA 10-minute charge gives about 8 hours of music.",
            ],
            [
                'code' => 'AU05', 'category' => 'audio', 'brand' => 'VoltEdge', 'hsn' => '8518',
                'name' => 'Wired Earphones with Mic', 'price' => 349, 'mrp' => 699, 'grams' => 25,
                'options' => ['Colour' => ['Black', 'White']],
                'description' => "Tangle-free flat cable, in-line microphone and a 3.5 mm jack.\n\nComes with three sizes of ear tips.",
            ],

            // Mobile accessories
            [
                'code' => 'MA01', 'category' => 'mobile-accessories', 'brand' => 'VoltEdge', 'hsn' => '8504', 'featured' => true,
                'name' => 'Power Bank 20000 mAh', 'price' => 1799, 'mrp' => 3499, 'grams' => 410,
                'options' => ['Colour' => ['Black', 'White']],
                'description' => "20000 mAh capacity, 22.5W fast charging and two USB outputs plus USB-C in and out.\n\nCharges most phones four times.",
            ],
            [
                'code' => 'MA02', 'category' => 'mobile-accessories', 'brand' => 'VoltEdge', 'hsn' => '8504',
                'name' => '33W USB-C Fast Charger', 'price' => 899, 'mrp' => 1499, 'grams' => 90,
                'description' => "Compact wall charger with USB-C Power Delivery, safe for phones, earbuds and tablets.\n\nBuilt-in protection against overheating and short circuits.",
            ],
            [
                'code' => 'MA03', 'category' => 'mobile-accessories', 'brand' => 'VoltEdge', 'hsn' => '8504',
                'name' => 'Braided USB-C to USB-C Cable 1.5 m', 'price' => 349, 'mrp' => 599, 'grams' => 60,
                'options' => ['Colour' => ['Black', 'Grey']],
                'description' => "Nylon-braided cable rated for 60W charging and fast data transfer.\n\nTested for 20,000 bends.",
            ],
            [
                'code' => 'MA04', 'category' => 'mobile-accessories', 'brand' => 'Pebble & Co', 'hsn' => '3926',
                'name' => 'Shockproof Clear Phone Case', 'price' => 299, 'mrp' => 599, 'grams' => 40,
                'description' => "Crystal-clear back with cushioned corners that absorb drops, and raised edges for the camera and screen.\n\nUniversal fit for 6.5 to 6.7 inch phones.",
            ],
            [
                'code' => 'MA05', 'category' => 'mobile-accessories', 'brand' => 'VoltEdge', 'hsn' => '8504',
                'name' => '15W Wireless Charging Pad', 'price' => 1199, 'mrp' => 1999, 'grams' => 120,
                'options' => ['Colour' => ['Black', 'White']],
                'description' => "Slim charging pad with a non-slip surface and a soft LED status light.\n\nWorks through most cases up to 5 mm thick.",
            ],

            // Cookware
            [
                'code' => 'CW01', 'category' => 'cookware', 'brand' => 'Saffron Kitchen', 'hsn' => '7323', 'featured' => true,
                'name' => 'Pre-Seasoned Cast Iron Kadai 26 cm', 'price' => 1299, 'mrp' => 2199, 'grams' => 2600,
                'description' => "Heavy cast iron that holds heat evenly for deep frying and slow-cooked curries.\n\nPre-seasoned with vegetable oil. Works on gas and induction.",
            ],
            [
                'code' => 'CW02', 'category' => 'cookware', 'brand' => 'Saffron Kitchen', 'hsn' => '7323',
                'name' => 'Triply Stainless Steel Frying Pan 24 cm', 'price' => 1599, 'mrp' => 2799, 'grams' => 1100,
                'description' => "Three layers of steel and aluminium for even heating without hot spots.\n\nInduction ready and dishwasher safe.",
            ],
            [
                'code' => 'CW03', 'category' => 'cookware', 'brand' => 'Saffron Kitchen', 'hsn' => '7323',
                'name' => 'Stainless Steel Pressure Cooker', 'grams' => 2400,
                'variants' => [
                    ['values' => ['Capacity' => '3 L'], 'price' => 1699, 'mrp' => 2599, 'grams' => 2100],
                    ['values' => ['Capacity' => '5 L'], 'price' => 2199, 'mrp' => 3299, 'grams' => 2700],
                ],
                'description' => "Outer-lid pressure cooker in food-grade stainless steel with a safety valve and gasket release system.\n\nSuitable for gas and induction.",
            ],
            [
                'code' => 'CW04', 'category' => 'cookware', 'brand' => 'Saffron Kitchen', 'hsn' => '7323',
                'name' => 'Cast Iron Dosa Tawa 30 cm', 'price' => 999, 'mrp' => 1699, 'grams' => 2200,
                'description' => "Wide, flat cast iron tawa for crisp dosas, rotis and parathas.\n\nGets better with every use.",
            ],
            [
                'code' => 'CW05', 'category' => 'cookware', 'brand' => 'Saffron Kitchen', 'hsn' => '7323',
                'name' => 'Steel Masala Dabba with 7 Bowls', 'price' => 649, 'mrp' => 1099, 'grams' => 750,
                'description' => "Round stainless steel spice box with seven bowls, a small spoon and a tight-fitting lid.\n\nKeeps your everyday spices in one place.",
            ],

            // Home décor and furnishing
            [
                'code' => 'HD01', 'category' => 'home-decor', 'brand' => 'Pebble & Co', 'hsn' => '6304', 'featured' => true,
                'name' => 'Hand Block Print Cushion Covers, Set of 5', 'price' => 799, 'mrp' => 1499, 'grams' => 450,
                'options' => ['Colour' => ['Blue', 'Mustard']],
                'description' => "Five 16 x 16 inch cotton cushion covers with hand block-printed geometric patterns and hidden zips.\n\nCushions not included.",
            ],
            [
                'code' => 'HD02', 'category' => 'home-decor', 'brand' => 'Pebble & Co', 'hsn' => '6302',
                'name' => 'Cotton Double Bedsheet with 2 Pillow Covers', 'price' => 1199, 'mrp' => 2299, 'grams' => 1100,
                'options' => ['Colour' => ['Teal', 'Maroon', 'Grey']],
                'description' => "180 thread count pure cotton bedsheet (90 x 100 inches) with two matching pillow covers.\n\nColour-fast and soft from the first wash.",
            ],
            [
                'code' => 'HD03', 'category' => 'home-decor', 'brand' => 'Pebble & Co', 'hsn' => '6304',
                'name' => 'Handwoven Cotton Throw Blanket', 'price' => 1399, 'mrp' => 2499, 'grams' => 900,
                'options' => ['Colour' => ['Grey', 'Mustard']],
                'description' => "Lightweight throw woven on handlooms, with tassels on both ends.\n\nFor the sofa, the bed or a cool evening on the balcony.",
            ],
            [
                'code' => 'HD04', 'category' => 'home-decor', 'brand' => 'Pebble & Co', 'hsn' => '6304',
                'name' => 'Jute and Cotton Table Runner', 'price' => 549, 'mrp' => 999, 'grams' => 300,
                'description' => "A 13 x 72 inch runner that combines natural jute with soft cotton weaving.\n\nAdds an earthy touch to a six-seater dining table.",
            ],

            // Skin care
            [
                'code' => 'SC01', 'category' => 'skin-care', 'brand' => 'Nilgiri Naturals', 'hsn' => '3304', 'featured' => true,
                'name' => 'Vitamin C Brightening Face Serum', 'price' => 549, 'mrp' => 899, 'grams' => 90,
                'variants' => [
                    ['values' => ['Volume' => '50 ml'], 'price' => 549, 'mrp' => 899, 'grams' => 90],
                ],
                'description' => "A lightweight serum with stable vitamin C and niacinamide for a more even-looking tone.\n\nApply 3 or 4 drops in the morning before sunscreen.",
            ],
            [
                'code' => 'SC02', 'category' => 'skin-care', 'brand' => 'Nilgiri Naturals', 'hsn' => '3304',
                'name' => 'Aloe and Cucumber Gel Face Wash', 'grams' => 130,
                'variants' => [
                    ['values' => ['Volume' => '100 ml'], 'price' => 249, 'mrp' => 399, 'grams' => 130],
                    ['values' => ['Volume' => '200 ml'], 'price' => 429, 'mrp' => 699, 'grams' => 240],
                ],
                'description' => "A gentle, soap-free gel cleanser that removes oil and dirt without drying the skin.\n\nSuitable for daily use on all skin types.",
            ],
            [
                'code' => 'SC03', 'category' => 'skin-care', 'brand' => 'Nilgiri Naturals', 'hsn' => '3304',
                'name' => 'Mineral Sunscreen SPF 50', 'grams' => 80,
                'variants' => [
                    ['values' => ['Volume' => '50 ml'], 'price' => 449, 'mrp' => 699, 'grams' => 80],
                    ['values' => ['Volume' => '100 ml'], 'price' => 799, 'mrp' => 1199, 'grams' => 140],
                ],
                'description' => "Broad-spectrum SPF 50 protection with zinc oxide, in a non-greasy finish that leaves no white cast.\n\nReapply every two hours outdoors.",
            ],
            [
                'code' => 'SC04', 'category' => 'skin-care', 'brand' => 'Nilgiri Naturals', 'hsn' => '3304',
                'name' => 'Ceramide Moisturising Cream', 'price' => 499, 'mrp' => 799, 'grams' => 70,
                'description' => "A rich but fast-absorbing cream with ceramides and hyaluronic acid that supports the skin barrier.\n\n50 g jar. Fragrance free.",
            ],

            // Hair care
            [
                'code' => 'HC01', 'category' => 'hair-care', 'brand' => 'Nilgiri Naturals', 'hsn' => '3305', 'featured' => true,
                'name' => 'Cold-Pressed Coconut and Bhringraj Hair Oil', 'grams' => 230,
                'variants' => [
                    ['values' => ['Volume' => '200 ml'], 'price' => 299, 'mrp' => 449, 'grams' => 230],
                    ['values' => ['Volume' => '500 ml'], 'price' => 649, 'mrp' => 999, 'grams' => 540],
                ],
                'description' => "Cold-pressed coconut oil infused with bhringraj, amla and curry leaves.\n\nMassage into the scalp and leave for an hour before washing.",
            ],
            [
                'code' => 'HC02', 'category' => 'hair-care', 'brand' => 'Nilgiri Naturals', 'hsn' => '3305',
                'name' => 'Onion and Hibiscus Shampoo', 'grams' => 230,
                'variants' => [
                    ['values' => ['Volume' => '200 ml'], 'price' => 349, 'mrp' => 549, 'grams' => 230],
                    ['values' => ['Volume' => '500 ml'], 'price' => 749, 'mrp' => 1099, 'grams' => 540],
                ],
                'description' => "A sulphate-free shampoo with onion seed oil and hibiscus that cleans gently and reduces breakage.\n\nSafe for coloured hair.",
            ],
            [
                'code' => 'HC03', 'category' => 'hair-care', 'brand' => 'Nilgiri Naturals', 'hsn' => '3305',
                'name' => 'Argan Oil Smoothing Conditioner', 'price' => 399, 'mrp' => 599, 'grams' => 230,
                'variants' => [
                    ['values' => ['Volume' => '200 ml'], 'price' => 399, 'mrp' => 599, 'grams' => 230],
                ],
                'description' => "Detangles and softens with argan oil and shea butter, without weighing hair down.\n\nApply to the lengths after shampoo, rinse after two minutes.",
            ],

            // Tea and coffee
            [
                'code' => 'TC01', 'category' => 'tea-coffee', 'brand' => 'Malabar Pantry', 'hsn' => '0902', 'featured' => true,
                'name' => 'Assam CTC Strong Tea', 'grams' => 270,
                'variants' => [
                    ['values' => ['Weight' => '250 g'], 'price' => 179, 'mrp' => 220, 'grams' => 270],
                    ['values' => ['Weight' => '500 g'], 'price' => 339, 'mrp' => 420, 'grams' => 530],
                    ['values' => ['Weight' => '1 kg'], 'price' => 649, 'mrp' => 820, 'grams' => 1050],
                ],
                'description' => "Bold, malty CTC tea from Assam that brews a deep colour. Made for kadak chai with milk and ginger.\n\nStore in an airtight container.",
            ],
            [
                'code' => 'TC02', 'category' => 'tea-coffee', 'brand' => 'Malabar Pantry', 'hsn' => '0902',
                'name' => 'Nilgiri Green Tea, Loose Leaf', 'grams' => 120,
                'variants' => [
                    ['values' => ['Weight' => '100 g'], 'price' => 249, 'mrp' => 349, 'grams' => 120],
                    ['values' => ['Weight' => '250 g'], 'price' => 549, 'mrp' => 799, 'grams' => 280],
                ],
                'description' => "Whole-leaf green tea from the Nilgiri hills with a light, grassy flavour.\n\nSteep 1 teaspoon in water at 80°C for 2 to 3 minutes.",
            ],
            [
                'code' => 'TC03', 'category' => 'tea-coffee', 'brand' => 'Malabar Pantry', 'hsn' => '0901',
                'name' => 'South Indian Filter Coffee Powder', 'grams' => 270,
                'variants' => [
                    ['values' => ['Weight' => '250 g'], 'price' => 229, 'mrp' => 299, 'grams' => 270],
                    ['values' => ['Weight' => '500 g'], 'price' => 439, 'mrp' => 580, 'grams' => 530],
                ],
                'description' => "An 80:20 blend of medium-roast coffee and chicory, ground for a traditional filter.\n\nStrong decoction, smooth with hot milk.",
            ],
            [
                'code' => 'TC04', 'category' => 'tea-coffee', 'brand' => 'Malabar Pantry', 'hsn' => '0902',
                'name' => 'Masala Chai Blend', 'grams' => 220,
                'variants' => [
                    ['values' => ['Weight' => '200 g'], 'price' => 219, 'mrp' => 299, 'grams' => 220],
                ],
                'description' => "Assam tea blended with cardamom, ginger, cinnamon, clove and black pepper.\n\nJust add milk and sugar.",
            ],

            // Snacks and dry fruits
            [
                'code' => 'SN01', 'category' => 'snacks-dry-fruits', 'brand' => 'Malabar Pantry', 'hsn' => '0801', 'featured' => true,
                'name' => 'Whole Cashews W240', 'grams' => 270,
                'variants' => [
                    ['values' => ['Weight' => '250 g'], 'price' => 299, 'mrp' => 399, 'grams' => 270],
                    ['values' => ['Weight' => '500 g'], 'price' => 579, 'mrp' => 780, 'grams' => 530],
                    ['values' => ['Weight' => '1 kg'], 'price' => 1099, 'mrp' => 1520, 'grams' => 1050],
                ],
                'description' => "Large W240 grade whole cashews, sorted and packed fresh.\n\nGreat for snacking, sweets and rich gravies.",
            ],
            [
                'code' => 'SN02', 'category' => 'snacks-dry-fruits', 'brand' => 'Malabar Pantry', 'hsn' => '0806',
                'name' => 'Seedless Golden Raisins', 'grams' => 270,
                'variants' => [
                    ['values' => ['Weight' => '250 g'], 'price' => 149, 'mrp' => 199, 'grams' => 270],
                    ['values' => ['Weight' => '500 g'], 'price' => 279, 'mrp' => 380, 'grams' => 530],
                ],
                'description' => "Plump, sweet golden raisins with no added sugar.\n\nAdd to kheer, halwa, pulao or your morning oats.",
            ],
            [
                'code' => 'SN03', 'category' => 'snacks-dry-fruits', 'brand' => 'Malabar Pantry', 'hsn' => '0801',
                'name' => 'Roasted and Salted Cashews', 'grams' => 220,
                'variants' => [
                    ['values' => ['Weight' => '200 g'], 'price' => 269, 'mrp' => 349, 'grams' => 220],
                ],
                'description' => "Slow-roasted cashews with a light sprinkle of rock salt.\n\nPacked in a resealable pouch.",
            ],

            // Yoga and fitness
            [
                'code' => 'YF01', 'category' => 'yoga-fitness', 'brand' => 'Asana Active', 'hsn' => '9506', 'featured' => true,
                'name' => 'Anti-Slip Yoga Mat 6 mm', 'price' => 799, 'mrp' => 1499, 'grams' => 900,
                'options' => ['Colour' => ['Purple', 'Teal', 'Black']],
                'description' => "A 6 mm cushioned TPE mat with a textured, non-slip surface on both sides.\n\n183 x 61 cm. Comes with a carry strap.",
            ],
            [
                'code' => 'YF02', 'category' => 'yoga-fitness', 'brand' => 'Asana Active', 'hsn' => '9506',
                'name' => 'Resistance Bands, Set of 5', 'price' => 499, 'mrp' => 999, 'grams' => 250,
                'description' => "Five latex loop bands from extra light to extra heavy, for strength, mobility and physio exercises.\n\nIncludes a pouch and an exercise guide.",
            ],
            [
                'code' => 'YF03', 'category' => 'yoga-fitness', 'brand' => 'Asana Active', 'hsn' => '9506',
                'name' => 'EVA Foam Yoga Blocks, Pair', 'price' => 449, 'mrp' => 799, 'grams' => 400,
                'options' => ['Colour' => ['Purple', 'Grey']],
                'description' => "Two lightweight, high-density foam blocks that help with balance and deeper stretches.\n\nBevelled edges for a comfortable grip.",
            ],
            [
                'code' => 'YF04', 'category' => 'yoga-fitness', 'brand' => 'Asana Active', 'hsn' => '9506',
                'name' => 'Adjustable Skipping Rope', 'price' => 299, 'mrp' => 599, 'grams' => 200,
                'options' => ['Colour' => ['Black', 'Red']],
                'description' => "Ball-bearing handles and a steel cable that you can shorten to your height.\n\nFor cardio warm-ups and HIIT.",
            ],
        ];
    }
}
