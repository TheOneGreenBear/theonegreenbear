<?php

namespace App\Support;

use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

/** A post's Markdown as its page shows it: headings that can be linked to, and a list of them for the contents box. */
class Article
{
    /** @param  list<array{id: string, title: string, level: int}>  $headings */
    private function __construct(
        public readonly HtmlString $html,
        public readonly array $headings,
    ) {}

    /** Raw HTML in the Markdown is escaped and unsafe links are dropped. */
    public static function fromMarkdown(string $markdown): self
    {
        $headings = [];

        // Every tag here was written by the Markdown converter, so its headings always look like this.
        $html = preg_replace_callback('/<h([1-3])>(.*?)<\/h\1>/s', function (array $heading) use (&$headings) {
            [, $level, $content] = $heading;
            $title = html_entity_decode(strip_tags($content), ENT_QUOTES);
            $id = self::uniqueId($title, array_column($headings, 'id'));
            $headings[] = ['id' => $id, 'title' => $title, 'level' => (int) $level];

            return "<h{$level} id=\"{$id}\">{$content} <a href=\"#{$id}\" class=\"heading-link\" aria-label=\"".e(__('Link to this section')).'">#</a>'."</h{$level}>";
        }, self::render($markdown));

        return new self(new HtmlString($html), $headings);
    }

    public static function render(string $markdown): string
    {
        return Str::markdown($markdown, ['html_input' => 'escape', 'allow_unsafe_links' => false]);
    }

    /** @param  list<string>  $taken */
    private static function uniqueId(string $title, array $taken): string
    {
        $base = $id = Str::slug($title) ?: 'section';

        for ($number = 2; in_array($id, $taken, true); $number++) {
            $id = "{$base}-{$number}";
        }

        return $id;
    }
}
