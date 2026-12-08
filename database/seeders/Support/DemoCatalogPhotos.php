<?php

declare(strict_types=1);

namespace Database\Seeders\Support;

use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Services\ProductImageService;
use Database\Seeders\DemoCatalogSeeder;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Replaces the demo catalogue's placeholder images with free stock photos from Pixabay
 * (https://pixabay.com/service/license-summary/: free to use, including commercially).
 * One photo per product, found with the search terms below. Development only, like the
 * seeder (D15). Pixabay's API terms ask for images to be downloaded to your own server
 * rather than hotlinked, which is what this does.
 *
 * Needs PIXABAY_API_KEY (free key at https://pixabay.com/api/docs/ once signed in). Photos
 * are only downloaded from pixabay.com and cdn.pixabay.com. The author and Pixabay page of
 * every photo are kept in storage/app/private/demo-catalog-photos.json; products listed
 * there are skipped on the next run unless $force is set.
 */
class DemoCatalogPhotos
{
    public const CREDITS_FILE = 'demo-catalog-photos.json';

    private const SEARCH_URL = 'https://pixabay.com/api/';

    /** Exception code for errors that would repeat for every product: the run stops. */
    private const STOP = 1;

    /** Hosts photos may be downloaded from, including after a redirect. */
    private const PHOTO_HOSTS = ['pixabay.com', 'cdn.pixabay.com'];

    /** Product code => search terms, tried in order until one returns an unused photo. */
    public const QUERIES = [
        'TS01' => ['plain crew neck t-shirt', 't-shirt'],
        'TS02' => ['henley shirt', 't-shirt men'],
        'TS03' => ['sports t-shirt running', 'gym t-shirt'],
        'TS04' => ['oversized graphic t-shirt', 'printed t-shirt'],
        'TS05' => ['polo shirt', 'collared shirt'],
        'KU01' => ['cotton kurta', 'indian woman traditional dress'],
        'KU02' => ['anarkali dress', 'indian ethnic wear'],
        'KU03' => ['chikankari kurta', 'white embroidered kurta'],
        'KU04' => ['salwar kameez', 'indian woman dupatta'],
        'KU05' => ['khadi kurta', 'handloom cotton dress'],
        'FW01' => ['running shoes', 'sports shoes'],
        'FW02' => ['canvas sneakers', 'sneakers'],
        'FW03' => ['sports sandals', 'sandals'],
        'FW04' => ['loafers shoes', 'slip on shoes'],
        'AU01' => ['wireless earbuds', 'earbuds case'],
        'AU02' => ['over ear headphones', 'headphones'],
        'AU03' => ['bluetooth speaker', 'portable speaker'],
        'AU04' => ['neckband earphones', 'wireless earphones'],
        'AU05' => ['wired earphones', 'earphones'],
        'MA01' => ['power bank', 'portable charger phone'],
        'MA02' => ['usb c charger', 'phone charger'],
        'MA03' => ['usb cable', 'charging cable'],
        'MA04' => ['clear phone case', 'phone case'],
        'MA05' => ['wireless charger', 'wireless charging phone'],
        'CW01' => ['cast iron kadai', 'cast iron pan'],
        'CW02' => ['stainless steel frying pan', 'frying pan'],
        'CW03' => ['pressure cooker', 'cooking pot steel'],
        'CW04' => ['dosa tawa', 'cast iron griddle'],
        'CW05' => ['masala dabba spice box', 'indian spices bowls'],
        'HD01' => ['block print cushion', 'cushion covers'],
        'HD02' => ['cotton bedsheet', 'bed linen'],
        'HD03' => ['cotton throw blanket', 'throw blanket sofa'],
        'HD04' => ['table runner', 'dining table decor'],
        'SC01' => ['face serum bottle', 'serum dropper'],
        'SC02' => ['face wash', 'facial cleanser'],
        'SC03' => ['sunscreen', 'sunscreen bottle'],
        'SC04' => ['moisturizer cream jar', 'face cream'],
        'HC01' => ['hair oil bottle', 'coconut oil'],
        'HC02' => ['shampoo bottle', 'shampoo'],
        'HC03' => ['conditioner bottle', 'hair care products'],
        'TC01' => ['assam tea', 'black tea leaves'],
        'TC02' => ['green tea leaves', 'green tea'],
        'TC03' => ['south indian filter coffee', 'coffee powder'],
        'TC04' => ['masala chai', 'chai tea'],
        'SN01' => ['cashew nuts', 'cashews'],
        'SN02' => ['golden raisins', 'raisins'],
        'SN03' => ['roasted cashews', 'salted nuts'],
        'YF01' => ['yoga mat', 'rolled yoga mat'],
        'YF02' => ['resistance bands', 'exercise bands'],
        'YF03' => ['yoga blocks', 'yoga props'],
        'YF04' => ['skipping rope', 'jump rope'],
    ];

    public function __construct(private readonly ProductImageService $images)
    {
    }

    /**
     * @param  (callable(string): void)|null  $report  receives one line per product
     * @return array{replaced: int, skipped: int, failed: int}
     */
    public function run(bool $force = false, ?callable $report = null): array
    {
        if (app()->isProduction()) {
            throw new RuntimeException('Demo photos are for development only and are not added in production.');
        }

        $key = (string) config('services.pixabay.key');

        if ($key === '') {
            throw new RuntimeException('Set PIXABAY_API_KEY in .env first (free key: https://pixabay.com/api/docs/).');
        }

        $report ??= fn (string $line) => null;
        $credits = $this->credits();
        $used = array_column($credits, 'pixabay_id');
        $result = ['replaced' => 0, 'skipped' => 0, 'failed' => 0];

        foreach (self::QUERIES as $code => $queries) {
            $product = $this->product($code);

            if ($product === null) {
                continue;
            }

            if (! $force && isset($credits[$product->uuid])) {
                $result['skipped']++;

                continue;
            }

            try {
                $photo = $this->findPhoto($key, $queries, $used);

                if ($photo === null) {
                    $report("{$code} {$product->name}: no photo found");
                    $result['failed']++;

                    continue;
                }

                $this->replaceImages($product, $this->download($photo['url']));
            } catch (ConnectionException) {
                // Not the exception's message: it contains the request address, and with it the key.
                $report("{$code} {$product->name}: could not reach Pixabay");
                $result['failed']++;

                continue;
            } catch (RuntimeException $e) {
                if ($e->getCode() === self::STOP) {
                    throw $e;
                }

                $report("{$code} {$product->name}: {$e->getMessage()}");
                $result['failed']++;

                continue;
            }

            $used[] = $photo['id'];
            $credits[$product->uuid] = [
                'product' => $product->name,
                'pixabay_id' => $photo['id'],
                'photographer' => $photo['photographer'],
                'page' => $photo['page'],
            ];
            $this->saveCredits($credits);

            $report("{$code} {$product->name}: photo by {$photo['photographer']}");
            $result['replaced']++;
        }

        return $result;
    }

    private function product(string $code): ?Product
    {
        $sku = DemoCatalogSeeder::SKU_PREFIX.$code;

        return Product::query()
            ->whereHas('variants', fn ($q) => $q->where(fn ($w) => $w->where('sku', $sku)->orWhere('sku', 'like', $sku.'-%')))
            ->first();
    }

    /**
     * @param  list<string>  $queries
     * @param  list<int>  $used
     * @return array{id: int, url: string, photographer: string, page: string}|null
     */
    private function findPhoto(string $key, array $queries, array $used): ?array
    {
        foreach ($queries as $query) {
            // The key goes in the query string (Pixabay's API has no header for it); it is
            // never written to output or to the credits file.
            $response = Http::timeout(20)->get(self::SEARCH_URL, [
                'key' => $key,
                'q' => $query,
                'image_type' => 'photo',
                'safesearch' => 'true',
                'per_page' => 20,
            ]);

            if (in_array($response->status(), [400, 401, 403], true) && str_contains(strtolower($response->body()), 'key')) {
                throw new RuntimeException('Pixabay refused the API key (check PIXABAY_API_KEY).', self::STOP);
            }

            if ($response->status() === 429) {
                throw new RuntimeException('Pixabay rate limit reached; run the command again in a minute.', self::STOP);
            }

            if (! $response->successful()) {
                throw new RuntimeException("Pixabay search failed (HTTP {$response->status()}).");
            }

            foreach ($response->json('hits', []) as $hit) {
                $id = (int) ($hit['id'] ?? 0);
                $url = (string) ($hit['largeImageURL'] ?? '');

                if ($id === 0 || in_array($id, $used, true) || ! $this->allowedPhotoUrl($url)) {
                    continue;
                }

                return [
                    'id' => $id,
                    'url' => $url,
                    'photographer' => (string) ($hit['user'] ?? 'Unknown'),
                    'page' => (string) ($hit['pageURL'] ?? ''),
                ];
            }
        }

        return null;
    }

    private function allowedPhotoUrl(string $url): bool
    {
        return parse_url($url, PHP_URL_SCHEME) === 'https'
            && in_array(parse_url($url, PHP_URL_HOST), self::PHOTO_HOSTS, true);
    }
    /**
     * Downloads the photo to a temporary file and checks it is a JPEG or PNG within the
     * catalogue's upload size limit.
     */
    private function download(string $url): string
    {
        // Redirects are followed by hand, at most three, and only to the allowed hosts.
        for ($hops = 0; ; $hops++) {
            if (! $this->allowedPhotoUrl($url)) {
                throw new RuntimeException('Refused a photo address outside pixabay.com.');
            }

            $response = Http::timeout(60)->withOptions(['allow_redirects' => false])->get($url);

            if (! $response->redirect() || $hops >= 3) {
                break;
            }

            $url = (string) $response->header('Location');
        }

        if (! $response->successful()) {
            throw new RuntimeException("Photo download failed (HTTP {$response->status()}).");
        }

        $body = $response->body();
        $maxBytes = (int) config('catalog.image_max_kb') * 1024;
        $info = @getimagesizefromstring($body);

        if (strlen($body) > $maxBytes || $info === false || ! in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG], true)) {
            throw new RuntimeException('The downloaded file is not a usable JPEG or PNG.');
        }

        $path = tempnam(sys_get_temp_dir(), 'demo-photo');
        file_put_contents($path, $body);

        return $path;
    }

    private function replaceImages(Product $product, string $path): void
    {
        try {
            // The new photo is stored before the old images go, so a failure never leaves
            // the product without an image.
            $old = $product->images()->get();
            $file = new UploadedFile($path, $product->slug.'.jpg', null, null, true);
            $this->images->store($product, $file, ['alt' => $product->name]);

            foreach ($old as $image) {
                $this->images->delete($image);
            }
        } finally {
            @unlink($path);
        }
    }

    /**
     * @return array<string, array{product: string, pixabay_id: int, photographer: string, page: string}>
     */
    private function credits(): array
    {
        $disk = Storage::disk('local');

        return $disk->exists(self::CREDITS_FILE)
            ? (array) json_decode((string) $disk->get(self::CREDITS_FILE), true)
            : [];
    }

    private function saveCredits(array $credits): void
    {
        Storage::disk('local')->put(self::CREDITS_FILE, json_encode($credits, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }
}
