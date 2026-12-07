<?php

declare(strict_types=1);

namespace App\Modules\Settings\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['key', 'value', 'group', 'type'])]
class Setting extends Model
{
    /**
     * Human label for the settings screen, for example "store.gstin" -> "GSTIN".
     */
    public function label(): string
    {
        $words = explode('_', str($this->key)->after('.')->toString());

        $words = array_map(fn (string $word) => match ($word) {
            'gst', 'gstin', 'cod' => strtoupper($word),
            default => $word,
        }, $words);

        return ucfirst(implode(' ', $words));
    }

    /**
     * Cast the raw string value according to the declared type.
     */
    public function typedValue(): mixed
    {
        return match ($this->type) {
            'boolean' => filter_var($this->value, FILTER_VALIDATE_BOOLEAN),
            'integer' => (int) $this->value,
            'float' => (float) $this->value,
            'json' => json_decode((string) $this->value, true),
            default => $this->value,
        };
    }
}
