<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Models;

use Database\Factories\HsnCodeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * An HSN (goods) or SAC (services) code and its GST rate (decision D6). Every product
 * references one; the tax service reads the rate from here.
 */
#[Fillable(['code', 'description', 'gst_rate', 'is_active'])]
class HsnCode extends Model
{
    /** @use HasFactory<HsnCodeFactory> */
    use HasFactory, LogsActivity;

    protected function casts(): array
    {
        return [
            'gst_rate' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    protected static function newFactory(): HsnCodeFactory
    {
        return HsnCodeFactory::new();
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['code', 'description', 'gst_rate', 'is_active'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('catalog');
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        return $query->when(filled($term), fn (Builder $query) => $query->where(
            fn (Builder $query) => $query->where('code', 'like', "{$term}%")
                ->orWhere('description', 'like', "%{$term}%")
        ));
    }

    /** "6109 — T-shirts (5%)" for selects. */
    public function label(): string
    {
        return "{$this->code} — {$this->description} (".rtrim(rtrim((string) $this->gst_rate, '0'), '.').'%)';
    }
}
