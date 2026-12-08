<?php

declare(strict_types=1);

namespace App\Providers;

use App\Models\User;
use App\Modules\Account\Models\ShopperAccount;
use App\Modules\Account\Models\ShopperAddress;
use App\Modules\Account\Policies\ShopperAccountPolicy;
use App\Modules\Marketing\Models\Banner;
use App\Modules\Marketing\Models\Coupon;
use App\Modules\Marketing\Policies\BannerPolicy;
use App\Modules\Marketing\Policies\CouponPolicy;
use App\Modules\Account\Policies\ShopperAddressPolicy;
use App\Modules\Auth\Listeners\LogFailedLogin;
use App\Modules\Catalog\Models\Attribute;
use App\Modules\Catalog\Models\Brand;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\HsnCode;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Policies\AttributePolicy;
use App\Modules\Catalog\Policies\BrandPolicy;
use App\Modules\Catalog\Policies\CategoryPolicy;
use App\Modules\Catalog\Policies\HsnCodePolicy;
use App\Modules\Catalog\Policies\ProductPolicy;
use App\Modules\Customer\Models\Customer;
use App\Modules\Customer\Policies\CustomerPolicy;
use App\Modules\Inventory\Models\Inventory;
use App\Modules\Inventory\Policies\InventoryPolicy;
use App\Modules\Order\Models\Order;
use App\Modules\Order\Policies\OrderPolicy;
use App\Modules\Project\Models\Project;
use App\Modules\Project\Policies\ProjectPolicy;
use App\Modules\Review\Models\ProductReview;
use App\Modules\Review\Policies\ProductReviewPolicy;
use App\Modules\RolePermission\Policies\RolePolicy;
use App\Modules\Shipping\Models\ShippingMethod;
use App\Modules\Shipping\Policies\ShippingMethodPolicy;
use App\Modules\User\Policies\UserPolicy;
use Illuminate\Auth\Events\Failed;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Spatie\Permission\Models\Role;

/**
 * Wires every module into the framework: routes, policies and
 * repository bindings live here so modules stay self-contained.
 */
class ModuleServiceProvider extends ServiceProvider
{
    /** @var array<class-string, class-string> */
    protected array $policies = [
        User::class => UserPolicy::class,
        Role::class => RolePolicy::class,
        Customer::class => CustomerPolicy::class,
        Project::class => ProjectPolicy::class,
        HsnCode::class => HsnCodePolicy::class,
        Category::class => CategoryPolicy::class,
        Brand::class => BrandPolicy::class,
        Attribute::class => AttributePolicy::class,
        Product::class => ProductPolicy::class,
        Inventory::class => InventoryPolicy::class,
        Order::class => OrderPolicy::class,
        ShopperAccount::class => ShopperAccountPolicy::class,
        ShopperAddress::class => ShopperAddressPolicy::class,
        ShippingMethod::class => ShippingMethodPolicy::class,
        Coupon::class => CouponPolicy::class,
        Banner::class => BannerPolicy::class,
        ProductReview::class => ProductReviewPolicy::class,
    ];

    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        foreach ($this->policies as $model => $policy) {
            Gate::policy($model, $policy);
        }

        Event::listen(Failed::class, LogFailedLogin::class);

        $this->loadModuleRoutes();
    }

    /**
     * Explicit module list — no filesystem globbing, which is unreliable
     * inside the NativePHP embedded runtime on Android/iOS.
     *
     * @var list<string>
     */
    protected array $modules = [
        'Account',
        'Auth',
        'Cart',
        'Catalog',
        'Checkout',
        'Customer',
        'Dashboard',
        'Inventory',
        'Marketing',
        'Mobile',
        'Notification',
        'Order',
        'Payment',
        'Project',
        'Report',
        'Review',
        'RolePermission',
        'Settings',
        'Shipping',
        'User',
        'Wishlist',
    ];

    protected function loadModuleRoutes(): void
    {
        foreach ($this->modules as $module) {
            $routes = app_path("Modules/{$module}/routes");

            $this->loadAdminWebRoutes("{$routes}/web.php");
            $this->loadStorefrontRoutes("{$routes}/storefront.php");

            if (file_exists("{$routes}/mobile.php")) {
                $this->loadRoutesFrom("{$routes}/mobile.php");
            }

            $this->loadStaffApiRoutes("{$routes}/api.php");
            $this->loadCustomerApiRoutes("{$routes}/customer-api.php");
        }
    }

    /**
     * A module's routes/web.php holds admin (staff) pages, served under /admin
     * (decision D10). Only the URL gets the prefix: route names are unchanged.
     * Every group in these files uses "auth:web" (or "guest:web" for sign-in).
     */
    protected function loadAdminWebRoutes(string $path): void
    {
        if (! file_exists($path) || $this->app->routesAreCached()) {
            return;
        }

        Route::prefix('admin')->group($path);
    }

    /**
     * A module's routes/storefront.php holds customer website pages, served at
     * the site root with route names "shop.*" (decision D10). Account pages use
     * "auth:customer"; staff sessions never satisfy it.
     */
    protected function loadStorefrontRoutes(string $path): void
    {
        if (! file_exists($path) || $this->app->routesAreCached()) {
            return;
        }

        Route::middleware('web')->name('shop.')->group($path);
    }

    /**
     * A module's routes/api.php is the staff (admin) API, served under
     * /api/v1/admin only. The legacy unprefixed /api/v1 mount was removed in
     * Phase 4 because /api/v1 belongs to the shopper API. Every protected group
     * in these files uses the "audience:staff" middleware.
     */
    protected function loadStaffApiRoutes(string $path): void
    {
        if (! file_exists($path) || $this->app->routesAreCached()) {
            return;
        }

        Route::prefix('api/v1/admin')->name('api.admin.')->middleware('api')->group($path);
    }

    /**
     * A module's routes/customer-api.php is the shopper API, served under
     * /api/v1 only. Protected groups use the "audience:shopper" middleware.
     */
    protected function loadCustomerApiRoutes(string $path): void
    {
        if (! file_exists($path) || $this->app->routesAreCached()) {
            return;
        }

        Route::prefix('api/v1')->name('api.shop.')->middleware('api')->group($path);
    }
}
