<?php

namespace App\Providers;

use App\Models\StockInItem;
use App\Observers\StockInItemObserver;
use App\Support\CurrentTenant;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
  /**
   * Register any application services.
   */
  public function register(): void
  {
    $this->app->singleton(CurrentTenant::class);
    $this->app->scoped(CurrentTenant::class);
  }

  /**
   * Bootstrap any application services.
   */
  public function boot(): void
  { 
    StockInItem::observe(StockInItemObserver::class);
    $this->configureDefaults();
    Gate::before(fn ($user) => $user->hasRole('super admin') ? true : null);
  }

  /**
   * Configure default behaviors for production-ready applications.
   */
  protected function configureDefaults(): void
  {
    Date::use(CarbonImmutable::class);

    DB::prohibitDestructiveCommands(
      app()->isProduction(),
    );

    Password::defaults(
      fn(): ?Password => app()->isProduction()
        ? Password::min(12)
        ->mixedCase()
        ->letters()
        ->numbers()
        ->symbols()
        ->uncompromised()
        : null,
    );
  }
}
