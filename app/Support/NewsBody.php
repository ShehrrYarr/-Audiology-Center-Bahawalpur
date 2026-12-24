<?php

namespace App\Support;

use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Turns the news editor's document (Tiptap JSON) into HTML. Only the pieces listed
 * here are ever output and all text is escaped, so a post cannot inject markup.
 */
class NewsBody
{
    /** Colours offered in the editor. Anything else is ignored. */
    public const COLORS = ['#187168' => 'Teal', '#c23a17' => 'Red', '#b45309' => 'Amber', '#1d4ed8' => 'Blue', '#7e22ce' => 'Purple', '#5b6b6d' => 'Grey'];

    public const HIGHLIGHTS = ['#fef08a' => 'Yellow', '#bbf7d0' => 'Green', '#bae6fd' => 'Blue', '#ffc4ad' => 'Coral'];

    private const TAGS = [
        'paragraph' => 'p', 'bulletList' => 'ul', 'orderedList' => 'ol', 'listItem' => 'li',
        'blockquote' => 'blockquote', 'tableRow' => 'tr',
    ];

    private const MARKS = ['bold' => 'strong', 'italic' => 'em', 'underline' => 'u', 'strike' => 's'];

    /** @param Collection<int, \App\Models\NewsImage> $images the post's pictures, keyed by id */
    public static function render(array $node, Collection $images): string
    {
        $type = $node['type'] ?? '';
        $attrs = $node['attrs'] ?? [];
        $inner = fn () => collect($node['content'] ?? [])->map(fn ($child) => self::render($child, $images))->implode('');

        // Blank lines are left out; the page has its own spacing
        if ($type === 'paragraph' && empty($node['content'])) {
            return '';
        }

        if (isset(self::TAGS[$type])) {
            $tag = self::TAGS[$type];

            return "<{$tag}>{$inner()}</{$tag}>";
        }

        return match ($type) {
            'doc' => $inner(),
            'text' => self::marks(e($node['text'] ?? ''), $node['marks'] ?? []),
            'heading' => ($attrs['level'] ?? 2) == 3 ? "<h3>{$inner()}</h3>" : "<h2>{$inner()}</h2>",
            'hardBreak' => '<br>',
            'horizontalRule' => '<hr>',
            'table' => "<div class=\"table-scroll\"><table><tbody>{$inner()}</tbody></table></div>",
            'tableCell' => '<td'.self::spans($attrs).">{$inner()}</td>",
            'tableHeader' => '<th'.self::spans($attrs).">{$inner()}</th>",
            'picture' => self::picture($attrs, $images),
            'video' => self::video($attrs),
            default => '',
        };
    }

    /** Plain text of the whole document. */
    public static function text(array $node): string
    {
        if (($node['type'] ?? '') === 'text') {
            return $node['text'] ?? '';
        }

        $text = collect($node['content'] ?? [])->map(fn ($child) => self::text($child))->implode('');

        // Keep separate blocks from running into each other
        return ($node['type'] ?? '') === 'doc' ? Str::squish($text) : (self::isBlock($node) ? $text.' ' : $text);
    }

    /** The running text only (no headings, lists or tables), or everything if that is all there is. */
    public static function summary(array $doc): string
    {
        $prose = array_filter($doc['content'] ?? [], fn ($node) => in_array($node['type'] ?? '', ['paragraph', 'blockquote'], true));

        return self::text(['type' => 'doc', 'content' => $prose]) ?: self::text($doc);
    }

    /** Ids of the pictures used, in reading order, without repeats. */
    public static function imageIds(array $node): array
    {
        $ids = ($node['type'] ?? '') === 'picture' ? [(int) ($node['attrs']['id'] ?? 0)] : [];

        foreach ($node['content'] ?? [] as $child) {
            array_push($ids, ...self::imageIds($child));
        }

        return array_values(array_unique($ids));
    }

    public static function isEmpty(?array $node): bool
    {
        return ! $node || (self::text($node) === '' && ! self::hasMedia($node));
    }

    private static function hasMedia(array $node): bool
    {
        return in_array($node['type'] ?? '', ['picture', 'video'], true)
            || collect($node['content'] ?? [])->contains(fn ($child) => self::hasMedia($child));
    }

    private static function isBlock(array $node): bool
    {
        return in_array($node['type'] ?? '', ['paragraph', 'heading', 'hardBreak'], true);
    }

    private static function marks(string $html, array $marks): string
    {
        foreach ($marks as $mark) {
            $type = $mark['type'] ?? '';
            $attrs = $mark['attrs'] ?? [];
            $color = self::hex((string) ($attrs['color'] ?? ''));

            if (isset(self::MARKS[$type])) {
                $html = '<'.self::MARKS[$type].">{$html}</".self::MARKS[$type].'>';
            } elseif ($type === 'textStyle' && isset(self::COLORS[$color])) {
                $html = "<span style=\"color:{$color}\">{$html}</span>";
            } elseif ($type === 'highlight' && isset(self::HIGHLIGHTS[$color])) {
                $html = "<mark style=\"background-color:{$color}\">{$html}</mark>";
            } elseif ($type === 'link' && preg_match('~^(https?://|mailto:|tel:)~i', $href = (string) ($attrs['href'] ?? ''))) {
                $sameSite = parse_url($href, PHP_URL_HOST) === request()->getHost();
                $html = '<a href="'.e($href).'"'.($sameSite || ! str_starts_with(strtolower($href), 'http') ? '' : ' target="_blank" rel="noopener"').">{$html}</a>";
            }
        }

        return $html;
    }

    /** Browsers turn "#c23a17" into "rgb(194, 58, 23)" when text is copied and pasted. */
    private static function hex(string $color): string
    {
        return preg_match('/^rgb\((\d+), ?(\d+), ?(\d+)\)$/', $color, $m) ? sprintf('#%02x%02x%02x', $m[1], $m[2], $m[3]) : strtolower($color);
    }

    private static function spans(array $attrs): string
    {
        $out = '';
        foreach (['colspan', 'rowspan'] as $name) {
            if (($n = (int) ($attrs[$name] ?? 1)) > 1) {
                $out .= " {$name}=\"{$n}\"";
            }
        }

        return $out;
    }

    private static function picture(array $attrs, Collection $images): string
    {
        if (! $image = $images->get((int) ($attrs['id'] ?? 0))) {
            return '';
        }

        $caption = e(trim((string) ($attrs['caption'] ?? '')));

        return '<figure><img src="'.e($image->url())."\" alt=\"{$caption}\" width=\"{$image->width}\" height=\"{$image->height}\" loading=\"lazy\" decoding=\"async\">"
            .($caption === '' ? '' : "<figcaption>{$caption}</figcaption>").'</figure>';
    }

    private static function video(array $attrs): string
    {
        $id = (string) ($attrs['id'] ?? '');

        // YouTube refuses to play without a referrer, hence the policy
        return preg_match('/^[\w-]{11}$/', $id) !== 1 ? '' :
            "<div class=\"video\"><iframe src=\"https://www.youtube-nocookie.com/embed/{$id}\" title=\"YouTube video\" loading=\"lazy\" allow=\"encrypted-media; picture-in-picture; web-share\" allowfullscreen referrerpolicy=\"strict-origin-when-cross-origin\"></iframe></div>";
    }
}
