<?php

namespace Xepress\Plugins\Highlight;

/**
 * Turns source code into lines of escaped HTML with <span class="t-…"> around the parts that matter. Runs on the
 * server, once per page view of a page with code (and code is short), so it is plain regular expressions: one
 * combined pattern per language (Languages::Get) scanned left to right, words sorted afterwards into keywords,
 * built-ins, types and function names. It never fails: what no rule matches stays plain text.
 *
 * Token classes: k keyword, b built-in/constant, t type/class, f function, v variable, s string, n number,
 * c comment, o operator, p punctuation, a attribute/key, g tag, m meta (decorators, preprocessor, @rules),
 * h heading, i inserted, d deleted, r regex/escape.
 */
final class Lexer
{
    /** Longer than this, it's drawn as plain text: a page shouldn't wait on someone's pasted log file. */
    public const MAX_BYTES = 200_000;

    /** @var array<string, array{0: string, 1: list<string|callable>}> combined patterns, per language */
    private static array $compiled = [];

    /**
     * The code as lines of HTML (each line's tags are closed, so lines can be wrapped on their own).
     * @return list<string>
     */
    public static function Lines(string $code, string $language): array
    {
        $tokens = self::Tokens($code, $language);
        $lines = [''];
        foreach ($tokens as [$type, $text])
        {
            $parts = explode("\n", $text);
            foreach ($parts as $i => $part)
            {
                if ($i > 0)
                    $lines[] = '';
                if ($part === '')
                    continue;
                $escaped = htmlspecialchars($part, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                $lines[count($lines) - 1] .= $type === '' ? $escaped : "<span class=\"t-$type\">$escaped</span>";
            }
        }
        return $lines;
    }

    /** @return list<array{0: string, 1: string}> [type ('' = plain), text], covering the whole code */
    public static function Tokens(string $code, string $language): array
    {
        $definition = Languages::Get($language);
        if ($definition === null || strlen($code) > self::MAX_BYTES)
            return [['', $code]];
        return self::Scan($code, $language, $definition);
    }

    private static function Scan(string $code, string $key, array $definition): array
    {
        [$pattern, $types] = self::$compiled[$key] ??= self::Compile($definition);
        if (@preg_match_all($pattern, $code, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE | PREG_UNMATCHED_AS_NULL) === false)
            return [['', $code]];

        $tokens = [];
        $at = 0;
        foreach ($matches as $match)
        {
            [$text, $offset] = $match[0];
            if ($text === '' || $text === null)
                continue;
            if ($offset > $at)
                $tokens[] = ['', substr($code, $at, $offset - $at)];
            $type = '';
            foreach ($types as $i => $ruleType)
                if (isset($match["r$i"]) && $match["r$i"][0] !== null)
                {
                    $type = $ruleType;
                    break;
                }
            $after = substr($code, $offset + strlen($text), 40);
            if (!is_string($type))
                array_push($tokens, ...$type($text));
            elseif ($type === 'word')
                $tokens[] = [self::Word($text, $after, $definition), $text];
            else
                $tokens[] = [$type, $text];
            $at = $offset + strlen($text);
        }
        if ($at < strlen($code))
            $tokens[] = ['', substr($code, $at)];
        return self::Merge($tokens);
    }

    /** A word: keyword, built-in, type, function call/definition, or nothing. */
    private static function Word(string $word, string $after, array $definition): string
    {
        $lookup = !empty($definition['caseless']) ? strtolower($word) : $word;
        if (isset($definition['keywords'][$lookup]))
            return 'k';
        if (isset($definition['builtins'][$lookup]))
            return 'b';
        if (isset($definition['types'][$lookup]))
            return 't';
        if (preg_match('/^\s*\(/', $after))
            return 'f';
        if (!empty($definition['capitalTypes']) && preg_match('/^[A-Z][a-z0-9]\w*$/', $word))
            return 't';
        return '';
    }

    private static function Compile(array $definition): array
    {
        $parts = [];
        $types = [];
        foreach ($definition['rules'] as $i => [$type, $regex])
        {
            $parts[] = "(?<r$i>$regex)";
            $types[$i] = $type;
        }
        // \x01 as the delimiter, so patterns needn't escape anything for it.
        return ["\x01" . implode('|', $parts) . "\x01" . ($definition['flags'] ?? '') . 'u', $types];
    }

    /** Neighbours of one type become one span. */
    private static function Merge(array $tokens): array
    {
        $merged = [];
        foreach ($tokens as $token)
        {
            $last = count($merged) - 1;
            if ($last >= 0 && $merged[$last][0] === $token[0])
                $merged[$last][1] .= $token[1];
            else
                $merged[] = $token;
        }
        return $merged;
    }

    /** phpxe's own tags (control flow and slots) and its variables: {name}, {user[name]?}, {...rest}. */
    public const PHPXE_TAGS = ['if', 'elseif', 'else', 'foreach', 'children', 'slot', 'is_first', 'is_last', 'is_at'];
    public const PHPXE_VARIABLE = '\{(?:\.\.\.)?[A-Za-z_]\w*\??(?:\[[^\]\n{}]*\]\??)*\}';

    /**
     * An HTML/XML tag, split into its name, attribute names and values: <a href="x">. In a phpxe template, control
     * tags are keywords, components (names with a dash) types, and {variables} stand out inside values too.
     */
    public static function Tag(string $text, bool $phpxe = false): array
    {
        $name = $phpxe ? '(?:[\w:.-]|' . self::PHPXE_VARIABLE . ')*' : '[\w:.-]*';
        if (!preg_match('~^(</?)(' . $name . ')([\s\S]*?)(/?>)?$~u', $text, $m))
            return [['g', $text]];
        $kind = 'g';
        if ($phpxe && in_array(strtolower($m[2]), self::PHPXE_TAGS, true))
            $kind = 'k';
        elseif ($phpxe && str_contains($m[2], '-'))
            $kind = 't';
        $tokens = [['p', $m[1]], ...self::Braces($m[2], $kind, $phpxe)];
        $spread = $phpxe ? '(' . self::PHPXE_VARIABLE . ')|' : '()';
        preg_match_all('~' . $spread . '(\s+)|([^\s=>"\'/]+)|(=)|("[^"]*"?|\'[^\']*\'?)|([\s\S])~u', $m[3], $parts, PREG_SET_ORDER | PREG_UNMATCHED_AS_NULL);
        foreach ($parts as $part)
        {
            if ($part[1] !== null && $part[1] !== '')
                $tokens[] = ['v', $part[1]];
            elseif ($part[2] !== null)
                $tokens[] = ['', $part[2]];
            elseif ($part[3] !== null)
                $tokens[] = ['a', $part[3]];
            elseif ($part[4] !== null)
                $tokens[] = ['p', '='];
            elseif ($part[5] !== null)
                array_push($tokens, ...self::Braces($part[5], 's', $phpxe));
            else
                $tokens[] = ['', $part[6]];
        }
        if (($m[4] ?? '') !== '')
            $tokens[] = ['p', $m[4]];
        return $tokens;
    }

    /** <script>…</script> and <style>…</style>: the tags, and what's inside in its own language. */
    public static function Embedded(string $text, bool $phpxe = false): array
    {
        if (!preg_match('~^(<(script|style)\b[^>]*>)([\s\S]*?)(</\2\s*>)?$~i', $text, $m))
            return self::Tag($text, $phpxe);
        $inner = strtolower($m[2]) === 'style' ? 'css' : (preg_match('~type\s*=\s*["\']?(?:application/(?:ld\+)?json|importmap)~i', $m[1]) ? 'json' : 'javascript');
        return array_merge(self::Tag($m[1], $phpxe), $m[3] === '' ? [] : self::Tokens($m[3], $inner), ($m[4] ?? '') === '' ? [] : self::Tag($m[4], $phpxe));
    }

    /** Text of one type with phpxe's {variables} picked out (or left whole outside phpxe). */
    private static function Braces(string $text, string $type, bool $phpxe): array
    {
        if (!$phpxe || !str_contains($text, '{'))
            return [[$type, $text]];
        $tokens = [];
        foreach (preg_split('~(\\\\\{|' . self::PHPXE_VARIABLE . ')~u', $text, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY) as $piece)
            $tokens[] = [str_starts_with($piece, '{') ? 'v' : $type, $piece];
        return $tokens;
    }
}
