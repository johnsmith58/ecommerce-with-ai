<?php

use App\Models\ProductImageGeneration;
use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Storage;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('admin:grant {email}', function () {
    $user = User::where('email', $this->argument('email'))->whereNotNull('email_verified_at')->firstOrFail();
    $user->is_admin = true;
    $user->save();
    $this->info('Admin access granted.');
})->purpose('Grant admin access to an existing verified user');

Schedule::call(function () {
    ProductImageGeneration::where('expires_at', '<=', now())->eachById(fn ($item) => $item->discard());
    $disk = Storage::disk('local');
    foreach ($disk->files('generated-products') as $path) {
        if ($disk->lastModified($path) <= now()->subDay()->timestamp) {
            $disk->delete($path);
        }
    }
})->name('purge-product-previews')->hourly();
