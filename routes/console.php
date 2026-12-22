<?php

use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('admin:grant {email}', function () {
    $user = User::where('email', $this->argument('email'))->whereNotNull('email_verified_at')->firstOrFail();
    $user->is_admin = true;
    $user->save();
    $this->info('Admin access granted.');
})->purpose('Grant admin access to an existing verified user');
