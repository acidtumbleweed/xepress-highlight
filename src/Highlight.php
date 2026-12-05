<?php

namespace Xepress\Plugins\Highlight;

use Xepress\Plugin\Api;
use Xepress\Plugin\Plugin;

/**
 * Code blocks people can read and take away:
 *   - the editor's { } button (assets/editor.js) writes a plain <pre><code class="language-…"> block, with a file
 *     name, line numbers, a first line number, marked lines and wrapping as classes (CodeBlocks);
 *   - the "content" filter draws every code block highlighted on the server (Lexer, Languages), framed with its name,
 *     language, a link to it and Copy / Download buttons (assets/code.js, the only script, and a small one).
 * What's stored stays readable without the plugin: switch it off and the code is still there, just plain.
 */
final class Highlight implements Plugin
{
    /** What the editor's preview sends. */
    private const FIELDS = ['code', 'language', 'name', 'numbers', 'start', 'marks', 'wrap'];

    public function Register(Api $api): void
    {
        $api->Settings([
            ['key' => 'theme', 'label' => 'Colours', 'type' => 'select', 'options' => CodeBlocks::THEMES],
            ['key' => 'numbers', 'label' => 'New code blocks show line numbers', 'type' => 'toggle', 'default' => false,
                'help' => 'What the editor\'s Code button starts with; each block can still have them or not.'],
            ['key' => 'copy', 'label' => 'Copy button on every code block', 'type' => 'toggle', 'default' => true],
            ['key' => 'download', 'label' => 'Download button on code blocks with a file name', 'type' => 'toggle', 'default' => true],
            ['key' => 'plain', 'label' => 'Frame code blocks that don\'t name a language too', 'type' => 'toggle', 'default' => true,
                'help' => 'Older articles\' code (or code pasted from elsewhere) gets the same frame and Copy button, without colours.'],
            ['key' => 'guess', 'label' => 'Guess the language of code blocks that don\'t name one', 'type' => 'toggle', 'default' => false,
                'help' => 'From the tell-tale signs (<?php, def …:, SELECT … FROM …). When unsure it leaves the code plain.'],
        ]);
        $options = self::Options($api);

        $api->Filter('content', fn(string $html) => CodeBlocks::Draw($html, $options));

        // For the editor's Code button: the languages, and its live preview (drawn exactly as the site will).
        $api->Route('GET', '/languages', fn() => [
            'languages' => array_map(fn($key, $name) => ['key' => $key, 'name' => $name], array_keys(Languages::NAMES), Languages::NAMES),
            'numbers' => (bool)$api->Setting('numbers'),
        ]);
        $api->Route('POST', '/preview', fn($request) => self::Preview(array_combine(self::FIELDS, array_map(fn($f) => $request->Input($f), self::FIELDS)), $options));

        $api->SiteAsset('code.css')->SiteAsset('code.js');
        $api->EditorAsset('code.css')->EditorAsset('editor.css')->EditorAsset('editor.js');
    }

    public static function Options(Api $api): array
    {
        return [
            'theme' => (string)$api->Setting('theme') ?: 'auto',
            'copy' => (bool)$api->Setting('copy'),
            'download' => (bool)$api->Setting('download'),
            'plain' => (bool)$api->Setting('plain'),
            'guess' => (bool)$api->Setting('guess'),
        ];
    }

    /** The editor's preview: what the block will look like, and the language when it was left to guess. */
    public static function Preview(array $input, array $options): array
    {
        $code = str_replace(["\r\n", "\r"], "\n", (string)($input['code'] ?? ''));
        if (strlen($code) > Lexer::MAX_BYTES)
            return ['ok' => false, 'error' => 'That\'s too long to highlight (over ' . intdiv(Lexer::MAX_BYTES, 1000) . ' KB): it will show as plain text.'];
        $asked = (string)($input['language'] ?? 'auto');
        $language = $asked === 'auto' || $asked === '' ? Guess::Language($code) : (Languages::Key($asked) ?? 'plain');
        $marks = [];
        foreach (self::Marks((string)($input['marks'] ?? '')) as $range)
            $marks[] = $range;
        $block = [
            'code' => $code, 'language' => $language, 'asked' => $language, 'name' => mb_substr(trim((string)($input['name'] ?? '')), 0, 120),
            'numbers' => !empty($input['numbers']), 'wrap' => !empty($input['wrap']),
            'start' => max(0, min(999999, (int)($input['start'] ?? 1) ?: 1)), 'marks' => $marks, 'ours' => true,
        ];
        return ['ok' => true, 'language' => $language, 'name' => Languages::Name($language), 'html' => CodeBlocks::Render($block, ['copy' => false, 'download' => false] + $options)];
    }

    /**
     * "3, 5-7" → [[3, 3], [5, 7]]: lines to mark, as people write them. At most 50 ranges.
     * @return list<array{0: int, 1: int}>
     */
    public static function Marks(string $text): array
    {
        $ranges = [];
        foreach (preg_split('~[\s,;]+~', $text, -1, PREG_SPLIT_NO_EMPTY) as $part)
            if (preg_match('~^(\d{1,6})(?:\s*[-–]\s*(\d{1,6}))?$~u', $part, $m))
            {
                $from = (int)$m[1];
                $to = isset($m[2]) ? (int)$m[2] : $from;
                $ranges[] = [min($from, $to), max($from, $to)];
            }
        return array_slice($ranges, 0, 50);
    }
}
