<?php

namespace App\Models;

use App\Support\Team;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

class Certificate extends Model
{
    /** Limits for the two versions the browser sends (see resources/js/certificates.js). */
    public const MAX_KB = 500;

    public const MAX_THUMB_KB = 120;

    protected $fillable = ['person', 'title', 'path', 'thumb_path', 'width', 'height', 'sort'];

    protected static function booted(): void
    {
        static::creating(fn (self $c) => $c->sort ??= (int) static::where('person', $c->person)->max('sort') + 1);
        static::deleted(fn (self $c) => Storage::disk('public')->delete([$c->path, $c->thumb_path]));
    }

    public static function fromUpload(string $person, string $title, UploadedFile $image, UploadedFile $thumb): self
    {
        [$width, $height] = getimagesize($image->getRealPath());

        return static::create([
            'person' => $person,
            'title' => $title,
            'path' => $image->store('certificates', 'public'),
            'thumb_path' => $thumb->store('certificates', 'public'),
            'width' => $width,
            'height' => $height,
        ]);
    }

    /** Each founder's certificates in their chosen order, keyed by the founder's slug. */
    public static function byPerson(): Collection
    {
        $all = static::orderBy('sort')->orderBy('id')->get()->groupBy('person');

        return collect(Team::founders())->mapWithKeys(fn ($p) => [$p['slug'] => $all->get($p['slug'], collect())]);
    }

    /** All certificates, taking turns between the founders so the first ones shown are a fair mix. */
    public static function wall(): Collection
    {
        $groups = static::byPerson();

        return collect(range(0, max(0, $groups->max->count() - 1)))
            ->flatMap(fn ($i) => $groups->map(fn ($list) => $list->get($i))->filter()->values());
    }

    /** Swap places with the one before (-1) or after (+1), or go to the front. */
    public function move(int|string $to): void
    {
        $list = static::byPerson()->get($this->person, collect())->values();
        $from = $list->search(fn ($c) => $c->is($this));
        $to = $to === 'first' ? 0 : max(0, min($list->count() - 1, $from + (int) $to));

        $list->splice($from, 1);
        $list->splice($to, 0, [$this]);
        $list->each(fn ($c, $i) => static::whereKey($c->id)->update(['sort' => $i + 1]));
    }

    public function url(): string
    {
        return asset('storage/'.$this->path);
    }

    public function thumbUrl(): string
    {
        return asset('storage/'.$this->thumb_path);
    }
}
