<?php

declare(strict_types=1);

namespace App\Providers;

use App\Models\User;
use App\Modules\Auth\Listeners\LogFailedLogin;
use App\Modules\Customer\Models\Customer;
use App\Modules\Customer\Policies\CustomerPolicy;
use App\Modules\Project\Models\Project;
use App\Modules\Project\Policies\ProjectPolicy;
use App\Modules\RolePermission\Policies\RolePolicy;
use App\Modules\User\Policies\UserPolicy;
use Illuminate\Auth\Events\Failed;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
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
        'Auth',
        'Customer',
        'Dashboard',
        'Mobile',
        'Notification',
        'Project',
        'RolePermission',
        'Settings',
        'User',
    ];

    protected function loadModuleRoutes(): void
    {
        foreach ($this->modules as $module) {
            foreach (['web', 'api', 'mobile'] as $type) {
                $path = app_path("Modules/{$module}/routes/{$type}.php");

                if (file_exists($path)) {
                    $this->loadRoutesFrom($path);
                }
            }
        }
    }
}
