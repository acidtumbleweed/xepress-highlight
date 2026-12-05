<?php

namespace Xepress\Tests;

use Xepress\Plugins\Highlight\CodeBlocks;
use Xepress\Plugins\Highlight\Guess;
use Xepress\Plugins\Highlight\Languages;
use Xepress\Plugins\Highlight\Lexer;

/**
 * The plugin, installed into an xepress test site as a site owner would (its .zip uploaded, then switched on).
 * Runs inside an xepress checkout: php tests/run.php /path/to/xepress
 */
final class HighlightTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->Install();
        $this->Boot();
        // xepress registers a plugin's autoloader once per process, at the first test's site (gone by the next one):
        // load the classes from this checkout instead, so every test finds them.
        foreach (glob(getenv('XEPRESS_HIGHLIGHT') . '/src/*.php') as $file)
            if (!class_exists('Xepress\\Plugins\\Highlight\\' . basename($file, '.php'), false))
                require_once $file;
    }

    protected function tearDown(): void
    {
        \Xepress\Theme\Themes::Remove(dirname(__DIR__) . '/build/plugins/highlight');
        parent::tearDown();
        (new \Xepress\Theme\Themes(new \Xepress\Config(dirname(__DIR__), [], sys_get_temp_dir())))->BuildAll();
    }

    /** This repository as a .zip (what GitHub's Download ZIP gives), uploaded in Admin → Plugins and switched on. */
    private function InstallThisPlugin(): void
    {
        $root = (string)getenv('XEPRESS_HIGHLIGHT');
        $files = [];
        $walk = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS));
        foreach ($walk as $file)
        {
            $path = substr($file->getPathname(), strlen($root) + 1);
            if (!str_starts_with($path, '.') && !str_starts_with($path, 'tests/'))
                $files["xepress-highlight-main/$path"] = (string)file_get_contents($file->getPathname());
        }
        $this->PostFile('/admin/plugins/upload', 'xepress-highlight-main.zip', $this->Zip($files));
        $flash = $this->session->TakeFlash();
        $this->assertSame('success', $flash['type'] ?? null, json_encode($flash));
        $this->Post('/admin/plugins/highlight/enable');
        $flash = $this->session->TakeFlash();
        $this->assertSame('success', $flash['type'] ?? null, json_encode($flash));
        $this->Boot();
    }

    public function testCodeBlocksOnTheSite(): void
    {
        $this->InstallThisPlugin();
        $code = "<?php\nfunction hello(string \$name): string\n{\n    return \"Hi \$name\"; // greet\n}\n<script>alert(1)</script>";
        $block = '<pre class="xp-code xp-code-numbers xp-code-start-10 xp-code-mark-11-12" title="src/hello.php"><code class="language-php">'
            . htmlspecialchars($code) . '</code></pre>';
        $plain = '<pre><code>plain text &lt;b&gt;</code></pre>';
        $fence = "<pre><code class=\"language-phpxe\">&lt;if cond=\"{user?}\"&gt;Hi {user[name]}&lt;/if&gt;</code></pre>";
        $this->Write('Code', "<p>Some code:</p>$block$plain$fence");

        $html = $this->Get('/article/code')->body;
        $this->assertStringContainsString('code.css', $html, 'its stylesheet is on the page');
        $this->assertStringContainsString('code.js', $html);
        $this->assertStringContainsString('<figure class="xp-code xp-code-theme-auto xp-code-lang-php is-numbered"', $html);
        $this->assertStringContainsString('<span class="xp-code-name">src/hello.php</span>', $html);
        $this->assertStringContainsString('<span class="xp-code-lang">PHP</span>', $html);
        $this->assertStringContainsString('data-name="hello.php"', $html, 'a Download button, named after the file');
        $this->assertStringContainsString('class="xp-code-copy" hidden', $html, 'Copy waits for its script');
        $this->assertStringContainsString('counter-reset: xp-line 9', $html, 'numbers start at 10');
        $this->assertStringContainsString('<span class="t-k">function</span> <span class="t-f">hello</span>', $html);
        $this->assertStringContainsString('<span class="t-c">// greet</span>', $html);
        $this->assertSame(2, substr_count($html, 'xp-line is-marked'), 'lines 11 and 12 are marked');
        $this->assertStringNotContainsString('<script>alert(1)</script>', $html, 'code is always escaped');
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', strip_tags($html, '<figure>'));

        // A block without a language gets the frame, no colours; a Markdown-style phpxe fence its own.
        $this->assertStringContainsString('xp-code-lang-plain', $html);
        $this->assertStringContainsString('plain text &lt;b&gt;', $html);
        $this->assertStringContainsString('<span class="t-k">if</span>', $html);
        $this->assertStringContainsString('<span class="t-v">{user[name]}</span>', $html);

        // The stored article is untouched: plain, portable HTML.
        $body = (string)$this->Database()->Value("SELECT body_html FROM articles WHERE slug = 'code'");
        $this->assertStringContainsString('class="xp-code xp-code-numbers', $body);
        $this->assertStringNotContainsString('t-k', $body);

        // Settings: always dark, no Copy, leave unnamed blocks alone.
        $this->Post('/admin/plugins/highlight/settings', ['settings' => ['theme' => 'dark', 'copy' => '', 'download' => '1', 'plain' => '', 'guess' => '']]);
        $this->Boot();
        $html = $this->Get('/article/code')->body;
        $this->assertStringContainsString('xp-code-theme-dark', $html);
        $this->assertStringNotContainsString('xp-code-copy', $html);
        $this->assertStringContainsString('<pre><code>plain text &lt;b&gt;</code></pre>', $html);

        $this->Post('/admin/plugins/highlight/disable');
        $this->Boot();
        $html = $this->Get('/article/code')->body;
        $this->assertStringNotContainsString('xp-code-head', $html, 'switched off, the code is still there, plain');
        $this->assertStringContainsString('function hello', $html);
    }

    public function testTheEditorsButton(): void
    {
        $this->InstallThisPlugin();
        $editor = $this->Get('/admin/articles/new')->body;
        $this->assertStringContainsString('/editor.js', $editor);
        $this->assertStringContainsString('/editor.css', $editor);

        $languages = json_decode($this->Get('/p/highlight/languages')->body, true);
        $this->assertContains(['key' => 'phpxe', 'name' => 'phpxe template'], $languages['languages']);
        $this->assertFalse($languages['numbers']);

        $preview = json_decode($this->Post('/p/highlight/preview', ['code' => "SELECT id FROM users WHERE name = 'x';", 'language' => 'auto',
            'name' => 'q.sql', 'numbers' => '1', 'marks' => '1', 'start' => '1'], false)->body, true);
        $this->assertTrue($preview['ok']);
        $this->assertSame('sql', $preview['language'], 'guessed');
        $this->assertStringContainsString('<span class="t-k">SELECT</span>', $preview['html']);
        $this->assertStringContainsString('is-marked', $preview['html']);
        $this->assertStringNotContainsString('xp-code-copy', $preview['html']);

        // The editor's markup survives saving as it is.
        $id = $this->Write('Saved', '<pre class="xp-code xp-code-wrap xp-code-mark-2" title="a &quot;b&quot;.js"><code class="language-javascript">const a = 1;</code></pre>', 'draft');
        $body = (string)$this->Database()->Value('SELECT body_html FROM articles WHERE id = ?', [$id]);
        $this->assertStringContainsString('<pre class="xp-code xp-code-wrap xp-code-mark-2" title="a &#34;b&#34;.js"><code class="language-javascript">', $body);
        $this->Post('/admin/plugins/highlight/disable');
    }

    public function testTheHighlighter(): void
    {

        // Every language takes everything it's given back, whatever it is.
        $samples = ["const x = `a\${b}`; // c\n/* d */", "<?php \$a = 'b'; # c", "<a href=\"x\">{y}</a><style>p{}</style>", "SELECT 1; -- c",
            "def f():\n    '''doc'''", "\"unterminated", "{\"a\": [1, true]}", "a: b\n- c", "@@ -1 +1 @@\n-a\n+b", "# Title\n**b**", str_repeat("x", 300)];
        foreach (array_keys(Languages::NAMES) as $language)
            foreach ($samples as $sample)
            {
                $text = implode('', array_column(Lexer::Tokens($sample, $language), 1));
                $this->assertSame($sample, $text, "$language loses nothing");
                $lines = Lexer::Lines($sample, $language);
                $this->assertCount(substr_count($sample, "\n") + 1, $lines, "$language keeps its lines");
                $this->assertSame($sample, implode("\n", array_map(fn($l) => html_entity_decode(strip_tags($l), ENT_QUOTES), $lines)));
            }

        $this->assertSame('typescript', Languages::Key('TS'));
        $this->assertSame('phpxe', Languages::Key('phpxe'));
        $this->assertNull(Languages::Key('brainfuck'));
        $this->assertSame([['', 'x']], Lexer::Tokens('x', 'nope'));

        foreach (['php' => "<?php echo 1;", 'json' => '{"a": 1}', 'python' => "def f(x):\n    return x", 'phpxe' => '<foreach collection="{posts}" as="p"><p>{p[title]}</p></foreach>',
            'html' => '<div class="a"><p>Hi</p></div>', 'bash' => 'sudo apt install php', 'plain' => 'Just some words.', 'go' => "package main\nfunc main() {}"] as $expected => $code)
            $this->assertSame($expected, Guess::Language($code), $code);

        // A <pre> holding markup isn't code: left alone. An unknown language keeps its name, plain.
        $this->assertSame('<pre>Roses <em>are</em> red</pre>', CodeBlocks::Draw('<pre>Roses <em>are</em> red</pre>'));
        $this->assertStringContainsString('<span class="xp-code-lang">cobol</span>', CodeBlocks::Draw('<pre><code class="language-cobol">MOVE A TO B</code></pre>'));
        $this->assertStringContainsString("a\nb", strip_tags(CodeBlocks::Draw('<pre><code>a<br>b</code></pre>')));
        $this->assertSame('evil.sh', CodeBlocks::FileName('../../evil.sh'));
    }
}
