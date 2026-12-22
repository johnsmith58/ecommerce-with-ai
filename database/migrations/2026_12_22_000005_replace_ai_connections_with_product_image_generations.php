<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('ai_connections') && DB::table('ai_connections')->exists()) {
            throw new RuntimeException('Revoke and remove existing OAuth connections before migrating.');
        }
        Schema::create('product_image_generations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('status');
            $table->string('path')->nullable();
            $table->string('error')->nullable();
            $table->timestamp('expires_at')->index();
            $table->timestamps();
        });
        Schema::dropIfExists('ai_connections');
    }

    public function down(): void
    {
        Schema::dropIfExists('product_image_generations');
        (require __DIR__.'/2026_12_22_000004_create_ai_connections_table.php')->up();
    }
};
