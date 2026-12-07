<?php

declare(strict_types=1);

namespace App\Modules\Shipping\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * A way to ship an order, with its charge (decision D6). Edited in the admin.
 */
#[Fillable([
    'name', 'code', 'description', 'delivery_estimate', 'driver', 'rate', 'free_over_amount',
    'is_cod_available', 'is_active', 'position',
])]
class ShippingMethod extends Model
{
    use LogsActivity, SoftDeletes;

    protected function casts(): array
    {
        return [
            'rate' => 'decimal:2',
            'free_over_amount' => 'decimal:2',
            'is_cod_available' => 'boolean',
            'is_active' => 'boolean',
            'position' => 'integer',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name', 'code', 'driver', 'rate', 'free_over_amount', 'is_cod_available', 'is_active'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('shipping');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('position')->orderBy('name');
    }
}
