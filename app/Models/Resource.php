<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Resource extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'user_id',
        'category_id',
        'category',
        'title',
        'slug',
        'description',
        'preview_image',
        'preview_images',
        'thumbnail_path',
        'file_path',
        'source_file_path',
        'instruction_pdf_path',
        'file_type',
        'tags',
        'is_paid',
        'price',
        'requirements',
        'demo_link',
        'status',
        'rejection_reason',
        'downloads',
        'views',
    ];

    /**
     * The model's default values for attributes.
     *
     * @var array
     */
    protected $attributes = [
        'downloads' => 0,
        'views' => 0,
        'status' => 'approved',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tags' => 'array',
            'preview_images' => 'array',
            'is_paid' => 'boolean',
            'price' => 'float',
            'downloads' => 'integer',
            'views' => 'integer',
        ];
    }

    /**
     * Boot the model.
     */
    protected static function booted(): void
    {
        static::creating(function ($model) {
            if (empty($model->slug)) {
                $base = Str::slug($model->title ?: 'asset');
                $model->slug = $base . '-' . Str::random(6);
            }
            if ($model->is_paid === null) {
                $model->is_paid = ((float) ($model->price ?? 0)) > 0;
            }
            if (empty($model->status)) {
                $model->status = 'approved';
            }
            if (empty($model->category_id)) {
                $model->category_id = Category::first()?->id ?? 1;
            }
            if ($model->downloads === null) {
                $model->downloads = 0;
            }
            if ($model->views === null) {
                $model->views = 0;
            }
        });
    }

    /**
     * Resolve a raw storage path or external URL into a normalized public asset URL.
     */
    public static function resolveAssetImageUrl(?string $rawPath): ?string
    {
        $path = trim((string) $rawPath);
        if ($path === '') {
            return null;
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://') || str_starts_with($path, 'data:')) {
            return $path;
        }

        $cleanPath = ltrim(preg_replace('#^(public/|storage/)#i', '', ltrim($path, '/')), '/');
        if ($cleanPath === '') {
            return null;
        }

        $disk = config('filesystems.default', 'local');
        if ($disk === 's3') {
            return \Illuminate\Support\Facades\Storage::disk('s3')->url($cleanPath);
        }

        return asset('storage/' . $cleanPath);
    }

    /**
     * Unified, column-resilient resolved thumbnail URL accessor.
     * Checks thumbnail, thumbnail_path, cover_image, preview_image, image,
     * preview_images[0], and image-based deliverable paths (file_path / source_file_path).
     */
    public function getResolvedThumbnailUrlAttribute(): ?string
    {
        $candidates = [
            $this->attributes['thumbnail'] ?? null,
            $this->attributes['thumbnail_path'] ?? null,
            $this->attributes['cover_image'] ?? null,
            $this->attributes['preview_image'] ?? null,
            $this->attributes['image'] ?? null,
        ];

        foreach ($candidates as $candidate) {
            $resolved = static::resolveAssetImageUrl(is_string($candidate) ? $candidate : null);
            if ($resolved !== null) {
                return $resolved;
            }
        }

        $rawPreviews = $this->preview_images;
        if (is_string($rawPreviews)) {
            $rawPreviews = json_decode($rawPreviews, true);
        }
        if (is_array($rawPreviews)) {
            foreach ($rawPreviews as $slide) {
                $resolved = static::resolveAssetImageUrl(is_string($slide) ? $slide : null);
                if ($resolved !== null) {
                    return $resolved;
                }
            }
        }

        // Fallback: if the uploaded deliverable itself is a web image (.jpg, .jpeg, .png, .webp)
        $imageExtensions = ['jpg', 'jpeg', 'png', 'webp', 'jfif', 'gif'];
        foreach (['file_path', 'source_file_path'] as $fileCol) {
            $deliverablePath = $this->attributes[$fileCol] ?? null;
            if (!empty($deliverablePath) && is_string($deliverablePath)) {
                $ext = strtolower(pathinfo($deliverablePath, PATHINFO_EXTENSION));
                if (in_array($ext, $imageExtensions, true)) {
                    $resolved = static::resolveAssetImageUrl($deliverablePath);
                    if ($resolved !== null) {
                        return $resolved;
                    }
                }
            }
        }

        return null;
    }

    /**
     * Unified primary cover image URL accessor.
     */
    public function getCoverUrlAttribute(): string
    {
        return $this->resolved_thumbnail_url ?? asset('images/logo.png');
    }

    /**
     * Get thumbnail URL accessor (alias of unified cover_url).
     */
    public function getThumbnailUrlAttribute(): string
    {
        return $this->resolved_thumbnail_url ?? asset('images/logo.png');
    }

    /**
     * Get ordered gallery showcase URLs (primary cover + additional slides, up to 5).
     *
     * @return array<int, string>
     */
    public function getGalleryImageUrlsAttribute(): array
    {
        $urls = [];

        $primaryUrl = $this->resolved_thumbnail_url;
        if ($primaryUrl !== null) {
            $urls[] = $primaryUrl;
        }

        $rawPreviews = $this->preview_images;
        if (is_string($rawPreviews)) {
            $rawPreviews = json_decode($rawPreviews, true);
        }

        if (is_array($rawPreviews)) {
            foreach ($rawPreviews as $slidePath) {
                $slideUrl = static::resolveAssetImageUrl(is_string($slidePath) ? $slidePath : null);
                if ($slideUrl && !in_array($slideUrl, $urls, true)) {
                    $urls[] = $slideUrl;
                }
            }
        }

        return array_slice($urls, 0, 5);
    }

    /**
     * Thumbnail path mutator (maps to preview_image).
     */
    public function setThumbnailPathAttribute($value): void
    {
        $this->attributes['preview_image'] = $value;
    }

    /**
     * Thumbnail path accessor (alias for preview_image).
     */
    public function getThumbnailPathAttribute(): ?string
    {
        return $this->attributes['preview_image'] ?? null;
    }

    /**
     * Category mutator (maps string, integer, or Category instance to category_id).
     */
    public function setCategoryAttribute($value): void
    {
        if (is_numeric($value)) {
            $this->attributes['category_id'] = (int) $value;
        } elseif (is_string($value)) {
            $cat = Category::where('name', $value)->orWhere('slug', $value)->first();
            $this->attributes['category_id'] = $cat?->id ?? Category::first()?->id ?? 1;
        } elseif ($value instanceof Category) {
            $this->attributes['category_id'] = $value->id;
        } else {
            $this->attributes['category_id'] = Category::first()?->id ?? 1;
        }
    }

    /**
     * Tags mutator (supports array or comma-separated string).
     */
    public function setTagsAttribute($value): void
    {
        if (is_string($value)) {
            $tags = array_map('trim', explode(',', $value));
            $this->attributes['tags'] = json_encode(array_values(array_filter($tags)));
        } elseif (is_array($value)) {
            $this->attributes['tags'] = json_encode(array_values($value));
        } else {
            $this->attributes['tags'] = json_encode([]);
        }
    }

    /**
     * Get downloads count accessor.
     */
    public function getDownloadsCountAttribute(): int
    {
        return (int) $this->downloads;
    }

    /**
     * Resource owner (creator/designer).
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * User alias for owner.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Resource category.
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    /**
     * Reviews submitted for this resource.
     */
    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class, 'resource_id');
    }

    /**
     * Verified platform reviews for this resource.
     */
    public function platformReviews(): HasMany
    {
        return $this->hasMany(PlatformReview::class, 'asset_id');
    }

    /**
     * Order items containing this resource.
     */
    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class, 'resource_id');
    }

    /**
     * Shopping cart instances containing this resource.
     */
    public function cartItems(): HasMany
    {
        return $this->hasMany(Cart::class, 'resource_id');
    }

    /**
     * Wishlist entries for this resource.
     */
    public function wishlists(): HasMany
    {
        return $this->hasMany(Wishlist::class, 'resource_id');
    }

    /**
     * Get average review rating.
     */
    public function getAverageRatingAttribute(): float
    {
        if (isset($this->attributes['reviews_avg_rating'])) {
            return round((float) $this->attributes['reviews_avg_rating'], 1);
        }
        if (isset($this->attributes['average_rating'])) {
            return (float) $this->attributes['average_rating'];
        }
        if ($this->relationLoaded('reviews')) {
            $avg = $this->reviews->avg('rating');
            return $avg ? round((float) $avg, 1) : 5.0;
        }
        try {
            $avg = $this->reviews()->avg('rating');
            return $avg ? round((float) $avg, 1) : 5.0;
        } catch (\Throwable) {
            return 5.0;
        }
    }

    /**
     * Get count of reviews.
     */
    public function getReviewsCountAttribute(): int
    {
        if (isset($this->attributes['reviews_count'])) {
            return (int) $this->attributes['reviews_count'];
        }
        if ($this->relationLoaded('reviews')) {
            return $this->reviews->count();
        }
        try {
            return (int) $this->reviews()->count();
        } catch (\Throwable) {
            return 0;
        }
    }
}
