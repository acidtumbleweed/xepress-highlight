<?php

namespace Xepress\Plugins\Highlight;

/**
 * Which language a piece of code looks like, from the tell-tale signs people recognise at a glance. Used by the
 * editor's "Guess from the code" and, when the owner switches it on, for blocks that don't say. When in doubt it
 * says plain text: no colours beat wrong ones.
 */
final class Guess
{
    public static function Language(string $code): string
    {
        $code = trim($code);
        if ($code === '')
            return 'plain';
        $head = substr($code, 0, 4000);

        if (preg_match('~^#!.*\b(?:bash|sh|zsh)\b~', $head))
            return 'bash';
        if (preg_match('~^#!.*\bpython~', $head))
            return 'python';
        if (preg_match('~^#!.*\bnode\b~', $head))
            return 'javascript';
        if (str_starts_with($head, '<?php') || str_starts_with($head, '<?='))
            return 'php';
        if (str_starts_with($head, '<?xml') || preg_match('~^<svg\b~i', $head))
            return 'xml';
        if (($head[0] === '{' || $head[0] === '[') && json_decode($code) !== null)
            return 'json';
        if (preg_match('~^(?:diff --git|--- \S|@@ -\d)~m', $head) && preg_match('~^(?:\+\+\+ |@@ )~m', $head))
            return 'diff';
        if (preg_match('~<(?:if\s+(?:not\s+)?cond=|foreach\s+collection=|children\s*/>|else\s*/>|elseif\s)|<[a-z]+-[a-z-]+[\s/>][^<]*\{[A-Za-z_]|\{[A-Za-z_]\w*(?:\[\w+\])*\??\}[^<]*</~', $head) && preg_match('~</\w|/>~', $head))
            return 'phpxe';
        if (preg_match('~^\s*<(?:!doctype|html|head|body|div|p|span|a|ul|li|section|template|[a-z]+-[a-z-]+)\b~i', $head) && preg_match('~</\w|/>~', $head))
            return 'html';
        if (preg_match('~^\s*(?:SELECT\s.+\sFROM|INSERT\s+INTO|UPDATE\s+\w+\s+SET|DELETE\s+FROM|CREATE\s+(?:TABLE|INDEX|VIEW|UNIQUE)|ALTER\s+TABLE|DROP\s+TABLE|WITH\s+\w+\s+AS)\b~is', $head))
            return 'sql';
        if (preg_match('~^package\s+\w+~m', $head) && preg_match('~\bfunc\s~', $head))
            return 'go';
        if (preg_match('~\bfn\s+\w+\s*[<(]~', $head) && preg_match('~\blet\s+(?:mut\s+)?\w|->|::|\bimpl\b|println!~', $head))
            return 'rust';
        if (preg_match('~^\s*#include\s*[<"]~m', $head))
            return preg_match('~\bstd::|\bcout\b|\bclass\s+\w+|\btemplate\s*<|\bnamespace\b~', $head) ? 'cpp' : 'c';
        if (preg_match('~^\s*using\s+System\b|\bConsole\.Write|\bnamespace\s+[\w.]+\s*[;{]~m', $head))
            return 'csharp';
        if (preg_match('~\bpublic\s+(?:static\s+)?(?:final\s+)?(?:class|void|interface)\b|\bSystem\.out\.|^\s*import\s+java\.~m', $head))
            return 'java';
        if (preg_match('~^\s*(?:fun\s+\w+\s*\(|val\s+\w+\s*[:=])~m', $head) && !preg_match('~;\s*$~m', $head))
            return 'kotlin';
        if (preg_match('~^\s*(?:def\s+\w+\s*\(.*\)\s*(?:->.*)?:\s*$|class\s+\w+(?:\(.*\))?:\s*$|from\s+[\w.]+\s+import\s|import\s+\w+\s*$|if\s+__name__\s*==)~m', $head))
            return 'python';
        if (preg_match('~\$\w+\s*(?:=|->)~', $head) && preg_match('~;\s*$~m', $head) && preg_match('~\bfunction\b|->|\becho\b|\buse\s+[A-Z]~', $head))
            return 'php';
        if (preg_match('~^\s*(?:def\s+\w+|end\s*$|require\s+[\'"]|class\s+\w+\s*<\s*\w+|puts\s)~m', $head) && preg_match('~^\s*end\s*$~m', $head))
            return 'ruby';
        if (preg_match('~\binterface\s+\w+\s*\{|:\s*(?:string|number|boolean|void|any)\b|\btype\s+\w+\s*=\s~', $head) && preg_match('~\b(?:const|let|function|export|import)\b~', $head))
            return 'typescript';
        if (preg_match('~\b(?:const|let|var)\s+\w+\s*=|=>|\bfunction\s*\w*\s*\(|\bconsole\.\w+\(|\bdocument\.\w+|\bexport\s+(?:default|const|function)|\brequire\(\s*[\'"]~', $head))
            return 'javascript';
        if (preg_match('~^[^{}\n]+\{\s*\n?\s*[\w-]+\s*:\s*[^;\n]+;~m', $head) || preg_match('~^@(?:media|import|font-face|keyframes)\b~m', $head))
            return 'css';
        if (preg_match('~^\s*(?:\$\s+)?(?:sudo|apt(?:-get)?|npm|npx|yarn|git|cd|ls|echo|export|php|composer|curl|wget|chmod|chown|mkdir|docker|pip|brew|ssh|scp)\b~m', $head))
            return 'bash';
        if (preg_match('~^\s*\[[\w .:"-]+\]\s*$~m', $head) && preg_match('~^\s*[\w.-]+\s*=~m', $head))
            return 'ini';
        if (preg_match_all('~^\s*(?:- )?[\w"\'-]+:(?:\s|$)~m', $head) >= 2 && !preg_match('~[;{}]\s*$~m', $head))
            return 'yaml';
        if (preg_match('~^#{1,6}\s+\S~m', $head) && preg_match('~^\s*[-*]\s+\S|\[[^\]]+\]\([^)]+\)|\*\*\w~m', $head))
            return 'markdown';
        if (preg_match('~^[A-Z_][A-Z0-9_]*=~m', $head) && !preg_match('~[;{}]~', $head))
            return 'ini';
        return 'plain';
    }
}
