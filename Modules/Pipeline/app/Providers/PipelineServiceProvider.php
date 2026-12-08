<?php

namespace Modules\Pipeline\Providers;

use Illuminate\Console\Scheduling\Schedule;
use Modules\Pipeline\Console\BuildAfricanInstitutions;
use Modules\Pipeline\Console\DiscoverOrcidAlumni;
use Modules\Pipeline\Console\EnrichLeads;
use Modules\Pipeline\Console\ImportCommittees;
use Modules\Pipeline\Console\ImportOpenAlexLeads;
use Modules\Pipeline\Console\SuggestPhotos;
use Nwidart\Modules\Support\ModuleServiceProvider;

class PipelineServiceProvider extends ModuleServiceProvider
{
    /**
     * The name of the module.
     */
    protected string $name = 'Pipeline';

    /**
     * The lowercase version of the module name.
     */
    protected string $nameLower = 'pipeline';

    /**
     * Command classes to register.
     *
     * @var string[]
     */
    protected array $commands = [
        ImportOpenAlexLeads::class,
        EnrichLeads::class,
        DiscoverOrcidAlumni::class,
        SuggestPhotos::class,
        ImportCommittees::class,
        BuildAfricanInstitutions::class,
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
     * Each one is registered as "module:pipeline:{key}".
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
