<?php

namespace Modules\Scholars\Providers;

use Illuminate\Console\Scheduling\Schedule;
use Modules\Scholars\Console\FindPhotos;
use Modules\Scholars\Console\RemoveSampleScholars;
use Nwidart\Modules\Support\ModuleServiceProvider;

class ScholarsServiceProvider extends ModuleServiceProvider
{
    /**
     * The name of the module.
     */
    protected string $name = 'Scholars';

    /**
     * The lowercase version of the module name.
     */
    protected string $nameLower = 'scholars';

    /**
     * Command classes to register.
     *
     * @var string[]
     */
    protected array $commands = [
        RemoveSampleScholars::class,
        FindPhotos::class,
    ];

    /**
     * Provider classes to register.
     *
     * @var string[]
     */
    protected array $providers = [
        EventServiceProvider::class,
        RouteServiceProvider::class,
    ];

    /**
     * Health indicators to register with nwidart/laravel-actuator.
     * Each one is registered as "module:scholars:{key}".
     *
     * @var array<string, class-string|array{0: class-string, 1?: array<string, mixed>}>
     */
    // protected array $healthIndicators = [];

    /**
     * Define module schedules.
     *
     * @param  $schedule
     */
    // protected function configureSchedules(Schedule $schedule): void
    // {
    //     $schedule->command('inspire')->hourly();
    // }
}
