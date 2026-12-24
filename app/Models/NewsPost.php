<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use App\Support\NewsBody;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class NewsPost extends Model
{
    use HasTranslations;

    protected $fillable = ['slug', 'title', 'body', 'is_published', 'is_pinned', 'published_at'];

    protected function casts(): array
    {
        return [
            'title' => 'array',
            'body' => 'array',
            'is_published' => 'boolean',
            'is_pinned' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        // One by one, so each picture's file is deleted too
        static::deleting(fn (self $post) => $post->images()->get()->each->delete());
    }

    public function images(): HasMany
    {
        return $this->hasMany(NewsImage::class);
    }

    public function scopePublished(Builder $query): void
    {
        $query->where('is_published', true);
    }

    /** "Newborn screening week" → "newborn-screening-week", with a number added if it is taken. */
    public static function uniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $base = Str::limit(Str::slug($title), 90, '') ?: 'news';
        $slug = $base;

        for ($i = 2; static::where('slug', $slug)->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))->exists(); $i++) {
            $slug = "{$base}-{$i}";
        }

        return $slug;
    }

    public function publish(): void
    {
        $this->update(['is_published' => true, 'published_at' => $this->published_at ?? now()]);
    }

    /** Only one post is pinned at a time. */
    public function togglePin(): void
    {
        $pin = ! $this->is_pinned;
        static::where('is_pinned', true)->update(['is_pinned' => false]);
        $this->refresh()->update(['is_pinned' => $pin]);
    }

    /** The language the text is shown in: Urdu only when the post has an Urdu version. */
    public function shownLocale(): string
    {
        return app()->getLocale() === 'ur' && isset($this->body['ur']) ? 'ur' : 'en';
    }

    public function heading(): string
    {
        return $this->title[$this->shownLocale()] ?? $this->title['en'];
    }

    public function html(): string
    {
        return NewsBody::render($this->body[$this->shownLocale()] ?? [], $this->images->keyBy('id'));
    }

    public function excerpt(int $length = 150): string
    {
        return Str::limit(NewsBody::summary($this->body[$this->shownLocale()] ?? []), $length, '…');
    }

    /** The first picture in the text, used on cards and when the post is shared. */
    public function cover(): ?NewsImage
    {
        foreach ([$this->shownLocale(), 'en', 'ur'] as $locale) {
            if ($id = NewsBody::imageIds($this->body[$locale] ?? [])[0] ?? null) {
                return $this->images->firstWhere('id', $id);
            }
        }

        return null;
    }

    /** Changes whenever the text does; tells the editor if a browser draft is based on an older version. */
    public function revision(): string
    {
        return md5(json_encode([$this->title, $this->body]));
    }
}
