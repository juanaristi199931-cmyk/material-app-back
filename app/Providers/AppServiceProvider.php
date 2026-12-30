<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Models\User;
use App\Models\Adjustment;
use App\Models\Batterie;
use App\Models\Flue;
use App\Models\FlueReading;
use App\Models\Group;
use App\Models\Material;
use App\Models\Movement;
use App\Models\MovementTicket;
use App\Models\Oven;
use App\Models\OvenReading;
use App\Models\Permission;
use App\Models\Production;
use App\Models\Rate;
use App\Models\Role;
use App\Models\Settlement;
use App\Models\Third;
use App\Models\Ticket;
use App\Models\Yard;
use App\Models\Zone;
use App\Models\VehicleType;
use App\Support\YardAccess;
use App\Observers\GlobalObserver; // Importa el observador

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(YardAccess::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Registrar el observador para cada modelo
        User::observe(GlobalObserver::class);
        Adjustment::observe(GlobalObserver::class);
        Batterie::observe(GlobalObserver::class);
        Group::observe(GlobalObserver::class);
        Material::observe(GlobalObserver::class);
        Movement::observe(GlobalObserver::class);
        MovementTicket::observe(GlobalObserver::class);
        Oven::observe(GlobalObserver::class);
        Permission::observe(GlobalObserver::class);
        Production::observe(GlobalObserver::class);
        Rate::observe(GlobalObserver::class);
        Role::observe(GlobalObserver::class);
        Settlement::observe(GlobalObserver::class);
        Third::observe(GlobalObserver::class);
        Ticket::observe(GlobalObserver::class);
        Yard::observe(GlobalObserver::class);
        Zone::observe(GlobalObserver::class);
        VehicleType::observe(GlobalObserver::class);
        Flue::observe(GlobalObserver::class);
        FlueReading::observe(GlobalObserver::class);
        OvenReading::observe(GlobalObserver::class);
    }
}
