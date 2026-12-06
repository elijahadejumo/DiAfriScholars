<?php

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schedule;

/*
 * A consistent copy of the SQLite database, safe to take while the site is
 * running (VACUUM INTO), kept in storage/app/private/backups. Server backups
 * (CloudPanel remote backups, Hostinger snapshots) then copy these files off
 * the machine. Copying the live database file directly can catch it mid-write.
 */
Artisan::command('db:snapshot {--keep=14 : How many snapshots to keep}', function () {
    if (DB::connection()->getDriverName() !== 'sqlite') {
        $this->error('db:snapshot only supports SQLite.');

        return 1;
    }

    $dir = storage_path('app/private/backups');
    File::ensureDirectoryExists($dir);
    $file = $dir.'/database-'.now()->format('Y-m-d-His').'.sqlite';

    DB::statement('VACUUM INTO ?', [$file]);

    collect(File::glob($dir.'/database-*.sqlite'))
        ->sortDesc()
        ->slice(max(1, (int) $this->option('keep')))
        ->each(fn ($old) => File::delete($old));

    $this->info('Saved '.basename($file));
})->purpose('Save a consistent copy of the SQLite database to storage/app/private/backups');

Schedule::command('db:snapshot')->dailyAt('02:30');
