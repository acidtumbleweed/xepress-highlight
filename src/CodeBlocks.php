<?php

namespace Xepress\Plugins\Highlight;

/**
 * Code blocks in articles and pages. What's stored is plain, portable HTML that reads fine without the plugin:
 *
 *   <pre class="xp-code xp-code-numbers xp-code-start-10 xp-code-mark-12-14 xp-code-wrap" title="app.php">
 *       <code class="language-php">…the code, escaped…</code></pre>
 *
 * (the editor's Code button writes it; Markdown's ```php fences give <pre><code class="language-php">). Draw() turns
 * each one into a framed block on the site: file name, language, Copy and Download buttons, line numbers, marked
 * lines, and the code highlighted on the server (Lexer), so visitors' browsers do nothing but show it.
 */
final class CodeBlocks
{
    public const THEMES = ['auto' => 'Follow the visitor\'s light or dark mode', 'light' => 'Always light', 'dark' => 'Always dark'];

    private const MAX_MARKS = 50;

    private static int $count = 0;

    /**
     * @param array{theme?: string, copy?: bool, download?: bool, plain?: bool, guess?: bool} $options
     */
    public static function Draw(string $html, array $options = []): string
    {
        if (stripos($html, '<pre') === false)
            return $html;
        return (string)preg_replace_callback('~<pre\b([^>]*)>([\s\S]*?)</pre>~i', function (array $m) use ($options): string {
            $block = self::Read($m[1], $m[2]);
            if ($block === null)
                return $m[0];
            if ($block['language'] === '' && !($options['plain'] ?? true) && !$block['ours'])
                return $m[0];
            return self::Render($block, $options);
        }, $html);
    }

    /**
     * What one stored <pre> says: code, language, name, numbers, start, marks, wrap; null when it isn't a code block
     * we should touch (one that holds other markup than text and line breaks, say: someone's poem in a <pre>).
     */
    public static function Read(string $attributes, string $inner): ?array
    {
        $classes = self::Classes($attributes);
        $language = '';
        $body = $inner;
        if (preg_match('~^\s*<code\b([^>]*)>([\s\S]*?)</code>\s*$~i', $inner, $code))
        {
            $body = $code[2];
            foreach (array_merge(self::Classes($code[1]), $classes) as $class)
                if (preg_match('~^(?:language|lang)-(.+)$~', $class, $l))
                {
                    $language = $l[1];
                    break;
                }
        }
        // Line breaks the editor may have written, then no other markup at all.
        $body = (string)preg_replace('~<br\s*/?>~i', "\n", $body);
        $body = (string)preg_replace('~</?(?:span|font)\b[^>]*>~i', '', $body);
        // Bold or italics left over from pasting: dropped from a block that says it's code, else it's someone's
        // formatted text (a poem in a <pre>): left alone.
        if ($language !== '' || in_array('xp-code', $classes, true))
            $body = (string)preg_replace('~</?(?:code|b|strong|i|em|u|mark)\b[^>]*>~i', '', $body);
        if (preg_match('~<[a-z/!]~i', $body))
            return null;
        $text = html_entity_decode($body, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = str_replace(["\r\n", "\r", "\u{00A0}"], ["\n", "\n", ' '], $text);
        $text = (string)preg_replace('~^\n|\n+$~', '', $text);

        $ours = in_array('xp-code', $classes, true);
        $start = 1;
        $marks = [];
        foreach ($classes as $class)
            if (preg_match('~^xp-code-start-(\d{1,6})$~', $class, $s))
                $start = max(0, (int)$s[1]);
            elseif (preg_match('~^xp-code-mark-(\d{1,6})(?:-(\d{1,6}))?$~', $class, $r))
                $marks[] = [(int)$r[1], (int)($r[2] ?? $r[1])];
        $title = preg_match('~\btitle\s*=\s*"([^"]*)"~i', $attributes, $t) ? html_entity_decode($t[1], ENT_QUOTES | ENT_HTML5, 'UTF-8') : '';
        $key = $language === '' ? null : Languages::Key($language);
        return [
            'code' => $text,
            'language' => $key ?? ($language === '' ? '' : 'plain'),
            'asked' => $language,
            'name' => mb_substr(trim($title), 0, 120),
            'numbers' => in_array('xp-code-numbers', $classes, true),
            'wrap' => in_array('xp-code-wrap', $classes, true),
            'start' => $start,
            'marks' => array_slice($marks, 0, self::MAX_MARKS),
            'ours' => $ours,
        ];
    }

    /** One block, drawn: escaped throughout, so a stored block can't sneak markup onto the page. */
    public static function Render(array $block, array $options = []): string
    {
        $language = $block['language'];
        if (($language === '' || ($language === 'plain' && $block['asked'] === '')) && ($options['guess'] ?? false))
            $language = Guess::Language($block['code']);
        $language = $language === '' ? 'plain' : $language;
        $lines = Lexer::Lines($block['code'], $language);

        $id = 'code-' . ++self::$count;
        $rows = [];
        foreach ($lines as $i => $line)
        {
            $number = $block['start'] + $i;
            $marked = false;
            foreach ($block['marks'] as [$from, $to])
                $marked = $marked || ($number >= $from && $number <= $to);
            $rows[] = '<span class="xp-line' . ($marked ? ' is-marked' : '') . '">' . $line . '</span>';
        }

        $theme = $options['theme'] ?? 'auto';
        $classes = ['xp-code', 'xp-code-theme-' . (isset(self::THEMES[$theme]) ? $theme : 'auto'), 'xp-code-lang-' . $language];
        if ($block['numbers'])
            $classes[] = 'is-numbered';
        if ($block['wrap'])
            $classes[] = 'is-wrapped';
        $label = $block['asked'] !== '' && $language === 'plain' && Languages::Key($block['asked']) === null ? $block['asked'] : Languages::Name($language);
        $e = fn(string $s) => htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        $head = '<figcaption class="xp-code-head">'
            . ($block['name'] !== '' ? '<span class="xp-code-name">' . $e($block['name']) . '</span>' : '')
            . ($language !== 'plain' || $label !== Languages::Name('plain') ? '<span class="xp-code-lang">' . $e($label) . '</span>' : '')
            . '<span class="xp-code-tools">'
            . '<a class="xp-code-link" href="#' . $id . '" title="Link to this code" aria-label="Link to this code">#</a>'
            . (($options['download'] ?? true) && $block['name'] !== '' ? '<button type="button" class="xp-code-download" data-name="' . $e(self::FileName($block['name'])) . '" hidden>Download</button>' : '')
            . (($options['copy'] ?? true) ? '<button type="button" class="xp-code-copy" hidden>Copy</button>' : '')
            . '</span></figcaption>';
        $counter = $block['numbers'] && $block['start'] !== 1 ? ' style="counter-reset: xp-line ' . ($block['start'] - 1) . '"' : '';
        return '<figure class="' . implode(' ', $classes) . '" id="' . $id . '">' . $head
            . '<pre><code class="language-' . $language . '"' . $counter . '>' . implode("\n", $rows) . '</code></pre></figure>';
    }

    /** "src/app.php" → "app.php"; nothing a file system would mind. */
    public static function FileName(string $name): string
    {
        $base = basename(str_replace('\\', '/', $name));
        $base = (string)preg_replace('~[^\w.\-]+~u', '-', $base);
        return trim($base, '.-') ?: 'code.txt';
    }

    /** @return list<string> */
    private static function Classes(string $attributes): array
    {
        if (!preg_match('~\bclass\s*=\s*"([^"]*)"~i', $attributes, $m) && !preg_match("~\\bclass\\s*=\\s*'([^']*)'~i", $attributes, $m))
            return [];
        return preg_split('~\s+~', trim($m[1]), -1, PREG_SPLIT_NO_EMPTY) ?: [];
    }
}
