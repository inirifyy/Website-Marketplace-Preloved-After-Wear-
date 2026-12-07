<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Product extends Model
{
    public const STATUS_READY    = 'ready';
    public const STATUS_SOLD_OUT = 'sold_out';

    public const APPROVAL_PENDING  = 'pending';
    public const APPROVAL_APPROVED = 'approved';
    public const APPROVAL_REJECTED = 'rejected';

    public const STATUSES = [
        self::STATUS_READY    => 'Tersedia',
        self::STATUS_SOLD_OUT => 'Habis',
    ];

    public const APPROVAL_STATUSES = [
        self::APPROVAL_PENDING  => 'Menunggu',
        self::APPROVAL_APPROVED => 'Disetujui',
        self::APPROVAL_REJECTED => 'Ditolak',
    ];

    protected $fillable = [
        'seller_id', 'category_id', 'name', 'slug', 'description', 'price',
        'item_condition', 'material', 'usage_duration', 'flaws', 'location',
        'status', 'approval_status',
    ];

    protected function casts(): array
    {
        return ['price' => 'decimal:2'];
    }

    // ---------- Relasi ----------
    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'seller_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function media(): HasMany
    {
        return $this->hasMany(ProductMedia::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    // ---------- Scope: dipakai katalog publik ----------
    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('approval_status', self::APPROVAL_APPROVED);
    }

    public function scopeReady(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_READY);
    }

    // ---------- Helper untuk view ----------
    /** URL foto pertama; kalau tidak ada, pakai placeholder. */
    public function getCoverUrlAttribute(): string
    {
        $image = $this->media->firstWhere('media_type', 'image');

        return $image
            ? Storage::url($image->file_path)
            : asset('images/placeholders/product-placeholder.jpg');
    }

    /** Buat slug unik, contoh: "kemeja-flanel", "kemeja-flanel-2", ... */
    public static function makeUniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'produk';
        $slug = $base;
        $i = 2;

        while (static::where('slug', $slug)->exists()) {
            $slug = $base . '-' . $i++;
        }

        return $slug;
    }
}
