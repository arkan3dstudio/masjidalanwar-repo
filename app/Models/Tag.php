<?php

namespace App\Models;

use Database\Factories\TagFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;

/**
 * @property array<string, string|null> $nama
 */
#[Fillable(['nama', 'slug'])]
class Tag extends Model
{
    /** @use HasFactory<TagFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['nama' => 'array'];
    }

    protected static function booted(): void
    {
        static::saving(function (Tag $tag): void {
            $tag->slug = Str::slug($tag->slug ?: ($tag->nama['id'] ?? '')) ?: 'tag';
        });
    }

    /**
     * @return BelongsToMany<Informasi, $this>
     */
    public function informasi(): BelongsToMany
    {
        return $this->belongsToMany(Informasi::class);
    }
}
