<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/**
 * @property string $id
 * @property int $user_id
 * @property string $status
 * @property string|null $path
 * @property string|null $error
 * @property CarbonImmutable $expires_at
 */
final class ProductImageGeneration extends Model
{
    use HasUuids;

    protected $guarded = [];

    protected $casts = ['expires_at' => 'immutable_datetime'];

    public function discard(): void
    {
        $this->delete();
        Storage::disk('local')->delete('generated-products/'.$this->id.'.jpg');
    }
}
