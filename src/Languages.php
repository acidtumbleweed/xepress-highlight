<?php

namespace Xepress\Plugins\Highlight;

/**
 * The languages the highlighter knows: a name for people, other names it answers to, and its rules (Lexer). Rules are
 * tried at each place in order, the first that matches wins, so comments and strings come before everything else.
 * A rule's type is a token class, 'word' (sorted by the keyword lists) or a function returning tokens.
 */
final class Languages
{
    /** key => name, in the order the editor lists them. */
    public const NAMES = [
        'plain' => 'Plain text',
        'bash' => 'Bash / shell',
        'c' => 'C',
        'cpp' => 'C++',
        'csharp' => 'C#',
        'css' => 'CSS',
        'diff' => 'Diff',
        'go' => 'Go',
        'html' => 'HTML',
        'ini' => 'INI / TOML / .env',
        'java' => 'Java',
        'javascript' => 'JavaScript',
        'json' => 'JSON',
        'kotlin' => 'Kotlin',
        'markdown' => 'Markdown',
        'php' => 'PHP',
        'phpxe' => 'phpxe template',
        'python' => 'Python',
        'ruby' => 'Ruby',
        'rust' => 'Rust',
        'sql' => 'SQL',
        'swift' => 'Swift',
        'typescript' => 'TypeScript',
        'xml' => 'XML / SVG',
        'yaml' => 'YAML',
    ];

    /** Other names people (and Markdown fences) use. */
    public const ALIASES = [
        'text' => 'plain', 'txt' => 'plain', 'plaintext' => 'plain', 'none' => 'plain', 'output' => 'plain', 'console' => 'plain',
        'sh' => 'bash', 'shell' => 'bash', 'zsh' => 'bash', 'terminal' => 'bash',
        'h' => 'c', 'c++' => 'cpp', 'cc' => 'cpp', 'hpp' => 'cpp', 'cs' => 'csharp', 'c#' => 'csharp',
        'patch' => 'diff', 'golang' => 'go', 'htm' => 'html', 'vue' => 'html', 'twig' => 'html', 'xe' => 'phpxe',
        'toml' => 'ini', 'env' => 'ini', 'dotenv' => 'ini', 'conf' => 'ini', 'properties' => 'ini',
        'js' => 'javascript', 'jsx' => 'javascript', 'mjs' => 'javascript', 'node' => 'javascript',
        'ts' => 'typescript', 'tsx' => 'typescript', 'jsonc' => 'json', 'json5' => 'json',
        'kt' => 'kotlin', 'md' => 'markdown', 'py' => 'python', 'python3' => 'python', 'rb' => 'ruby', 'rs' => 'rust',
        'mysql' => 'sql', 'sqlite' => 'sql', 'postgres' => 'sql', 'postgresql' => 'sql',
        'svg' => 'xml', 'xhtml' => 'xml', 'rss' => 'xml', 'yml' => 'yaml',
    ];

    private const NUMBER = '\b(?:0[xX][\da-fA-F_]+|0[bB][01_]+|0[oO][0-7_]+|\d[\d_]*\.?[\d_]*(?:[eE][+-]?\d+)?)[a-zA-Z]{0,3}\b|\B\.\d[\d_]*(?:[eE][+-]?\d+)?\b';
    private const WORD = '[A-Za-z_$][\w$]*';
    private const SLASH_COMMENT = '//[^\n]*';
    private const BLOCK_COMMENT = '/\*[\s\S]*?(?:\*/|$)';
    private const HASH_COMMENT = '#[^\n]*';
    private const DOUBLE = '"(?:\\\\[\s\S]|[^"\\\\\n])*"?';
    private const SINGLE = '\'(?:\\\\[\s\S]|[^\'\\\\\n])*\'?';
    private const OPERATOR = '[-+*/%=<>!&|^\~?:]+';
    private const PUNCTUATION = '[{}()\[\];,.]';

    private static array $definitions = [];

    /** The language's key for a name or alias, or null when it isn't one we know. */
    public static function Key(string $name): ?string
    {
        $name = strtolower(trim($name));
        if (isset(self::NAMES[$name]))
            return $name;
        return self::ALIASES[$name] ?? null;
    }

    public static function Name(string $key): string
    {
        return self::NAMES[$key] ?? $key;
    }

    /** Its rules, or null for plain text and languages we don't know. */
    public static function Get(string $name): ?array
    {
        $key = self::Key($name);
        if ($key === null || $key === 'plain')
            return null;
        return self::$definitions[$key] ??= self::Define($key);
    }

    private static function Words(string $words): array
    {
        return array_fill_keys(preg_split('/\s+/', trim($words)), true);
    }

    /** The C family: comments, strings, numbers, words, operators. */
    private static function CLike(string $keywords, string $builtins = '', string $types = '', array $extra = [], array $more = []): array
    {
        return [
            'rules' => array_merge($extra, [
                ['c', self::SLASH_COMMENT],
                ['c', self::BLOCK_COMMENT],
                ['s', self::DOUBLE],
                ['s', self::SINGLE],
                ['n', self::NUMBER],
                ['word', self::WORD],
                ['o', self::OPERATOR],
                ['p', self::PUNCTUATION],
            ]),
            'keywords' => self::Words($keywords),
            'builtins' => self::Words($builtins ?: 'true false null'),
            'types' => $types === '' ? [] : self::Words($types),
            'capitalTypes' => true,
        ] + $more;
    }

    private static function Define(string $key): array
    {
        return match ($key) {
            'javascript', 'typescript' => self::CLike(
                'async await break case catch class const continue debugger default delete do else export extends finally for from function get if import in instanceof let new of return set static super switch this throw try typeof var void while with yield'
                . ($key === 'typescript' ? ' abstract as declare enum implements interface keyof namespace private protected public readonly type satisfies infer is' : ''),
                'true false null undefined NaN Infinity console window document globalThis JSON Math Promise Object Array String Number Boolean Symbol Map Set Date RegExp Error',
                $key === 'typescript' ? 'any boolean never number object string symbol unknown void bigint' : '',
                [['s', '`(?:\\\\[\s\S]|[^`\\\\])*`?']]),
            'php' => self::CLike(
                'abstract and array as break callable case catch class clone const continue declare default do echo else elseif empty enddeclare endfor endforeach endif endswitch endwhile enum extends final finally fn for foreach function global goto if implements include include_once instanceof insteadof interface isset list match namespace new or print private protected public readonly require require_once return static switch throw trait try unset use var while xor yield',
                'true false null TRUE FALSE NULL self parent __CLASS__ __DIR__ __FILE__ __FUNCTION__ __LINE__ __METHOD__ __NAMESPACE__ PHP_EOL',
                'int float string bool void mixed iterable object never',
                [['m', '<\?(?:php|=)?|\?>|#\[[^\]\n]*\]?'], ['c', '#[^\n]*'], ['v', '\$+[A-Za-z_]\w*'], ['s', '<<<[\'"]?(\w+)[\'"]?\n[\s\S]*?\n\s*\g{-1}\b']],
                ['caseless' => false]),
            'java', 'kotlin', 'csharp', 'swift', 'go', 'rust', 'c', 'cpp' => self::CFamily($key),
            'python' => [
                'rules' => [
                    ['c', self::HASH_COMMENT],
                    ['s', '[rRbBuUfF]{0,2}(?:"""[\s\S]*?(?:"""|$)|\'\'\'[\s\S]*?(?:\'\'\'|$))'],
                    ['s', '[rRbBuUfF]{0,2}(?:' . self::DOUBLE . '|' . self::SINGLE . ')'],
                    ['m', '@[\w.]+'],
                    ['n', self::NUMBER],
                    ['word', self::WORD],
                    ['o', self::OPERATOR],
                    ['p', self::PUNCTUATION],
                ],
                'keywords' => self::Words('and as assert async await break class continue def del elif else except finally for from global if import in is lambda match case nonlocal not or pass raise return try while with yield'),
                'builtins' => self::Words('True False None self cls print len range str int float list dict set tuple bool open super isinstance enumerate zip map filter sorted min max sum any all type object Exception'),
                'types' => [],
                'capitalTypes' => true,
            ],
            'ruby' => [
                'rules' => [
                    ['c', '^=begin[\s\S]*?(?:^=end|$)'],
                    ['c', self::HASH_COMMENT],
                    ['s', self::DOUBLE],
                    ['s', self::SINGLE],
                    ['b', ':[A-Za-z_]\w*[?!]?'],
                    ['v', '@@?[A-Za-z_]\w*|\$[A-Za-z_]\w*'],
                    ['n', self::NUMBER],
                    ['word', '[A-Za-z_]\w*[?!]?'],
                    ['o', self::OPERATOR],
                    ['p', self::PUNCTUATION],
                ],
                'flags' => 'm',
                'keywords' => self::Words('alias and begin break case class def defined? do else elsif end ensure for if in module next not or redo rescue retry return self super then undef unless until when while yield require require_relative attr_accessor attr_reader attr_writer private protected public lambda proc'),
                'builtins' => self::Words('true false nil puts print p raise'),
                'types' => [],
                'capitalTypes' => true,
            ],
            'bash' => [
                'rules' => [
                    ['m', '^#![^\n]*'],
                    ['c', '(?<![\w$\\\\])#[^\n]*'],
                    ['s', '"(?:\\\\[\s\S]|[^"\\\\])*"?'],
                    ['s', '\'[^\']*\'?'],
                    ['v', '\$(?:\{[^}\n]*\}?|\(\(?|[A-Za-z_]\w*|[0-9@#?$!*-])'],
                    ['a', '(?<=\s)--?[A-Za-z][\w-]*'],
                    ['n', '\b\d+\b'],
                    ['word', '[A-Za-z_][\w.-]*'],
                    ['o', '[|&;<>]+|=='],
                    ['p', '[{}()\[\]]'],
                ],
                'flags' => 'm',
                'keywords' => self::Words('if then else elif fi for while until do done case esac in function select return break continue local export readonly declare unset shift source'),
                'builtins' => self::Words('echo cd ls cat grep sed awk find git sudo php composer npm node python3 pip curl wget chmod chown mkdir rm cp mv touch tar unzip ssh scp exit test printf read set eval exec true false'),
                'types' => [],
            ],
            'sql' => [
                'rules' => [
                    ['c', '--[^\n]*'],
                    ['c', self::BLOCK_COMMENT],
                    ['s', '\'(?:\'\'|[^\'])*\'?'],
                    ['a', '"[^"]*"?|`[^`]*`?'],
                    ['v', '[?:@][A-Za-z_]\w*|\?'],
                    ['n', self::NUMBER],
                    ['word', self::WORD],
                    ['o', '[-+*/%=<>!|]+'],
                    ['p', '[(),;.]'],
                ],
                'caseless' => true,
                'keywords' => self::Words('select from where and or not insert into values update set delete create table alter drop index view primary key foreign references unique default on join left right inner outer full cross group by order having limit offset as distinct union all case when then else end is null like in between exists asc desc if begin commit rollback transaction with returning replace trigger database schema constraint check cascade autoincrement auto_increment engine collate'),
                'builtins' => self::Words('count sum avg min max coalesce ifnull nullif now length lower upper substr substring trim round cast true false current_timestamp'),
                'types' => self::Words('int integer bigint smallint tinyint varchar char text blob real float double decimal numeric boolean bool date datetime timestamp json'),
            ],
            'json' => [
                'rules' => [
                    ['c', self::SLASH_COMMENT],
                    ['c', self::BLOCK_COMMENT],
                    ['a', '"(?:\\\\.|[^"\\\\\n])*"(?=\s*:)'],
                    ['s', self::DOUBLE],
                    ['n', '-?' . self::NUMBER],
                    ['b', '\b(?:true|false|null)\b'],
                    ['p', '[{}\[\],:]'],
                ],
            ],
            'yaml' => [
                'rules' => [
                    ['c', '(?<!\S)#[^\n]*'],
                    ['m', '^(?:---|\.\.\.)\s*$|[&*][\w-]+|!![\w]+'],
                    ['a', '[\w$.\/-][^:#\n]*?(?=:(?:\s|$))|"[^"\n]*"(?=:\s)'],
                    ['s', self::DOUBLE],
                    ['s', self::SINGLE],
                    ['b', '\b(?:true|false|yes|no|on|off|null)\b|~'],
                    ['n', '(?<![\w.-])-?' . self::NUMBER],
                    ['p', '^\s*-(?=\s)|[\[\]{},:|>]'],
                ],
                'flags' => 'm',
            ],
            'ini' => [
                'rules' => [
                    ['c', '^\s*[;#][^\n]*'],
                    ['h', '^\s*\[[^\]\n]*\]?'],
                    ['a', '^\s*[\w.\-"\']+(?=\s*[=:])'],
                    ['s', self::DOUBLE],
                    ['s', self::SINGLE],
                    ['b', '\b(?:true|false|on|off|yes|no|null)\b'],
                    ['n', self::NUMBER],
                    ['o', '='],
                ],
                'flags' => 'm',
            ],
            'diff' => [
                'rules' => [
                    ['m', '^(?:@@[^\n]*|diff [^\n]*|index [^\n]*)'],
                    ['h', '^(?:\+\+\+|---)[^\n]*'],
                    ['i', '^[+>][^\n]*'],
                    ['d', '^[-<][^\n]*'],
                ],
                'flags' => 'm',
            ],
            'markdown' => [
                'rules' => [
                    ['s', '^(?:```|~~~)[^\n]*\n[\s\S]*?(?:^(?:```|~~~)|$)'],
                    ['h', '^#{1,6}[ \t][^\n]*|^[^\n]+\n(?:=+|-+)[ \t]*$'],
                    ['c', '<!--[\s\S]*?(?:-->|$)'],
                    ['m', '^\s*>'],
                    ['p', '^\s*(?:[-*+]|\d+[.)])(?=\s)|^\s*(?:---|\*\*\*)\s*$'],
                    ['s', '`[^`\n]+`'],
                    ['k', '\*\*[^*\n]+\*\*|__[^_\n]+__'],
                    ['b', '(?<![*\w])\*[^*\n]+\*(?!\*)|(?<![_\w])_[^_\n]+_(?!_)'],
                    ['a', '!?\[[^\]\n]*\](?=\(|\[)'],
                    ['v', '(?<=\])\([^)\n]*\)|(?<=\])\[[^\]\n]*\]'],
                ],
                'flags' => 'm',
            ],
            'css' => [
                'rules' => [
                    ['c', self::BLOCK_COMMENT],
                    ['s', self::DOUBLE],
                    ['s', self::SINGLE],
                    ['m', '@[\w-]+'],
                    ['a', '--[\w-]+|(?<=[{;\s])[a-z-]+(?=\s*:(?!:)[^{};]*[;}\n])'],
                    ['n', '#[\da-fA-F]{3,8}\b|-?(?:\d+\.?\d*|\.\d+)(?:%|[a-zA-Z]+)?'],
                    ['k', '!important'],
                    ['f', '[\w-]+(?=\()'],
                    ['g', '(?<![\w-])[.#][\w-]+(?=[^;{}]*\{)|::?[\w-]+(?=[^;{}]*\{)'],
                    ['p', '[{}();:,>+]'],
                ],
            ],
            'html', 'xml' => self::Markup(false),
            'phpxe' => self::Markup(true),
        };
    }

    /** HTML and XML; phpxe templates are HTML with {variables}, control tags and components. */
    private static function Markup(bool $phpxe): array
    {
        $variable = Lexer::PHPXE_VARIABLE;
        $name = $phpxe ? "(?:[\\w:.-]|$variable)*" : '[\w:.-]*';
        $value = $phpxe ? "(?:\"[^\"]*\"?|'[^']*'?|$variable|[^\\s>]+)" : '(?:"[^"]*"?|\'[^\']*\'?|[^\s>]+)';
        $attribute = $phpxe ? "(?:$variable|[^\\s=>\"'/]+(?:\\s*=\\s*$value)?)" : '[^\s=>"\'/]+(?:\s*=\s*' . $value . ')?';
        return [
            'rules' => array_merge([
                ['c', '<!--[\s\S]*?(?:-->|$)'],
                ['m', '<![\w\[][^>]*>?|<\?[\s\S]*?(?:\?>|$)'],
                [fn(string $text) => Lexer::Embedded($text, $phpxe), '<(script|style)\b[^>]*>[\s\S]*?(?:</\g{-1}\s*>|$)'],
                [fn(string $text) => Lexer::Tag($text, $phpxe), "</?$name(?:\\s+$attribute)*\\s*/?>?"],
                ['b', '&(?:#\d+|#x[\da-fA-F]+|\w+);'],
            ], $phpxe ? [['r', '\\\\\{'], ['v', $variable]] : []),
        ];
    }

    private static function CFamily(string $key): array
    {
        $preprocessor = [['m', '^\s*#\s*\w+[^\n]*']];
        return match ($key) {
            'java' => self::CLike(
                'abstract assert break case catch class continue default do else enum extends final finally for if implements import instanceof interface native new package private protected public return static strictfp super switch synchronized this throw throws transient try var void volatile while record yield sealed permits',
                'true false null System String Object Integer List Map',
                'boolean byte char double float int long short',
                [['m', '@\w+']]),
            'kotlin' => self::CLike(
                'as break class continue do else for fun if in interface is object package return super this throw try typealias val var when while by catch constructor companion data enum finally get import init inner internal lateinit open operator out override private protected public sealed set suspend vararg',
                'true false null println listOf mapOf setOf',
                'Int Long Double Float Boolean String Unit Any Nothing Char Byte Short',
                [['m', '@\w+'], ['s', '"""[\s\S]*?(?:"""|$)']]),
            'csharp' => self::CLike(
                'abstract as base break case catch checked class const continue default delegate do else enum event explicit extern finally fixed for foreach goto if implicit in interface internal is lock namespace new operator out override params private protected public readonly ref return sealed sizeof stackalloc static struct switch this throw try typeof unchecked unsafe using virtual volatile while var async await get set init record yield where nameof',
                'true false null Console Task List Dictionary',
                'bool byte char decimal double float int long object sbyte short string uint ulong ushort void dynamic',
                [['m', '^\s*#\s*\w+[^\n]*'], ['s', '@"(?:""|[^"])*"?|\$"(?:\\\\.|[^"\\\\\n])*"?']],
                ['flags' => 'm']),
            'swift' => self::CLike(
                'associatedtype class deinit enum extension fileprivate func import init inout internal let open operator private protocol public rethrows static struct subscript typealias var break case continue default defer do else fallthrough for guard if in repeat return switch where while as catch is super self Self throw throws try async await some any',
                'true false nil print',
                'Int Double Float Bool String Character Array Dictionary Set Optional Void',
                [['m', '@\w+|#\w+'], ['s', '"""[\s\S]*?(?:"""|$)']]),
            'go' => self::CLike(
                'break case chan const continue default defer else fallthrough for func go goto if import interface map package range return select struct switch type var',
                'true false nil iota append cap close copy delete len make new panic print println recover fmt',
                'bool byte complex64 complex128 error float32 float64 int int8 int16 int32 int64 rune string uint uint8 uint16 uint32 uint64 uintptr any',
                [['s', '`[^`]*`?']]),
            'rust' => self::CLike(
                'as async await break const continue crate dyn else enum extern fn for if impl in let loop match mod move mut pub ref return self Self static struct super trait type unsafe use where while',
                'true false None Some Ok Err println print format vec panic assert assert_eq',
                'bool char f32 f64 i8 i16 i32 i64 i128 isize str u8 u16 u32 u64 u128 usize String Vec Option Result Box',
                [['m', '#!?\[[^\]\n]*\]?|\b\w+!'], ['b', '\'[a-z_]\w*\b(?!\')']]),
            'c' => self::CLike(
                'auto break case const continue default do else enum extern for goto if inline register restrict return sizeof static struct switch typedef union volatile while',
                'NULL true false printf malloc free stdin stdout stderr',
                'char double float int long short signed unsigned void bool size_t uint8_t uint16_t uint32_t uint64_t int8_t int16_t int32_t int64_t FILE',
                $preprocessor, ['flags' => 'm']),
            'cpp' => self::CLike(
                'alignas alignof auto break case catch class const constexpr const_cast continue decltype default delete do dynamic_cast else enum explicit export extern final for friend goto if inline mutable namespace new noexcept operator override private protected public register reinterpret_cast return sizeof static static_assert static_cast struct switch template this thread_local throw try typedef typeid typename union using virtual volatile while co_await co_return co_yield concept requires',
                'true false nullptr NULL std cout cin endl',
                'bool char char16_t char32_t double float int long short signed unsigned void wchar_t size_t string vector map',
                $preprocessor, ['flags' => 'm']),
        };
    }
}
