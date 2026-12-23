<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * One row per visitor per day on the public site. Visitors are told apart by a
 * random first-party cookie; no IP address or browser details are stored.
 */
class Visit extends Model
{
    public const COOKIE = 'visitor';

    protected $fillable = ['visitor_id', 'visited_on', 'views'];

    /** Count one page view, adding the visitor to today if they are new. */
    public static function record(string $visitorId): void
    {
        static::upsert(
            [['visitor_id' => $visitorId, 'visited_on' => today()->toDateString(), 'views' => 1]],
            ['visitor_id', 'visited_on'],
            ['views' => DB::raw('views + 1')],
        );
    }

    /** Search engines, link previews and monitoring tools that run JavaScript. */
    public static function isBot(?string $userAgent): bool
    {
        return blank($userAgent) || preg_match('/bot\b|crawl|spider|slurp|headless|lighthouse|facebookexternalhit|preview|monitor|curl|wget|python/i', $userAgent) === 1;
    }

    /** Different people (and total page views) since a date, or since counting began. */
    public static function totals(?CarbonImmutable $from = null): array
    {
        $row = static::query()
            ->when($from, fn ($q) => $q->where('visited_on', '>=', $from->toDateString()))
            ->toBase()
            ->selectRaw('count(distinct visitor_id) as visitors, coalesce(sum(views), 0) as views')
            ->first();

        return ['visitors' => (int) $row->visitors, 'views' => (int) $row->views];
    }

    /** Visitors and views for each of the last $days days, oldest first, with quiet days as zero. */
    public static function daily(int $days): Collection
    {
        $from = CarbonImmutable::today()->subDays($days - 1);

        $rows = static::query()
            ->where('visited_on', '>=', $from->toDateString())
            ->groupBy('visited_on')
            ->toBase()
            ->selectRaw('visited_on, count(*) as visitors, sum(views) as views')
            ->get()
            ->keyBy(fn ($r) => substr($r->visited_on, 0, 10));

        return collect(range(0, $days - 1))->map(function ($i) use ($from, $rows) {
            $date = $from->addDays($i);
            $row = $rows->get($date->toDateString());

            return ['date' => $date, 'visitors' => (int) ($row->visitors ?? 0), 'views' => (int) ($row->views ?? 0)];
        });
    }
}
