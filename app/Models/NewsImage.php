<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class NewsImage extends Model
{
    public const MAX_PER_POST = 3;

    public const MAX_KB = 250;

    protected $fillable = ['news_post_id', 'path', 'size', 'width', 'height'];

    protected static function booted(): void
    {
        static::deleted(fn (self $image) => Storage::disk('public')->delete($image->path));
    }

    public static function fromUpload(UploadedFile $file): self
    {
        [$width, $height] = getimagesize($file->getRealPath());

        return static::create([
            'path' => $file->store('news', 'public'),
            'size' => $file->getSize(),
            'width' => $width,
            'height' => $height,
        ]);
    }

    /** Remove pictures that no post has used for two months (an unfinished browser draft may still need newer ones). */
    public static function pruneUnused(): void
    {
        static::whereNull('news_post_id')->where('updated_at', '<', now()->subDays(60))->get()->each->delete();
    }

    public function url(): string
    {
        return asset('storage/'.$this->path);
    }

    /** What the editor needs to show the picture. */
    public function forEditor(): array
    {
        return ['id' => $this->id, 'src' => '/storage/'.$this->path, 'width' => $this->width, 'height' => $this->height];
    }
}
