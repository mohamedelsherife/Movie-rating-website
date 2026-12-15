<?php

use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('demo:clear', function () {
    $this->info(DemoSeeder::clear() . ' demo accounts removed, with their ratings, reviews and favorites.');
})->purpose('Remove the demo accounts and everything they did (real accounts are not touched)');
