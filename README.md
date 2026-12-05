# Code Highlight for xepress

Share code in your articles and pages. The editor gets a **{ }** button: paste or type code, pick its language (or
let it guess), and optionally give it a file name, line numbers, a first line number, lines to mark and long-line
wrapping. A preview below shows it exactly as the site will. Double-click a code block (or click in it and press
**{ }**) to change it later.

On the site, every code block is highlighted and framed with its file name and language, a **#** link to it, and
**Copy** and **Download** buttons. Highlighting happens on the server, so pages load no highlighting library and
read fine with scripts off. Colours follow each visitor's light or dark mode, or are always light or always dark.

**Languages:** Bash / shell, C, C++, C#, CSS, Diff, Go, HTML, INI / TOML / .env, Java, JavaScript, JSON, Kotlin,
Markdown, PHP, **phpxe templates**, Python, Ruby, Rust, SQL, Swift, TypeScript, XML / SVG, YAML and plain text.
Inside HTML and phpxe templates, `<style>` and `<script>` are coloured as CSS and JavaScript. phpxe templates also
show their `{variables}` (in text, attribute values and `<{tag}>` names), `\{escaped}` braces, control tags (`<if>`,
`<elseif />`, `<else />`, `<foreach>`, `<children />`, `<slot>`, `<is_first>`, `<is_last>`, `<is_at>`) and
components (`<bulma-box>`, `<site-layout>`).

## Install

In your site's **Admin → Plugins → Find plugins**, install **Code Highlight** from the official marketplace and
switch it on. Or download this repository as a .zip and upload it in **Admin → Plugins**. It needs xepress 0.3.0 or
newer and PHP 8.2 or newer.

## Settings

**Admin → Plugins → Code Highlight → Settings**:

| Setting | Default | What it does |
|---|---|---|
| Colours | Follow light/dark | Or always light, or always dark |
| New code blocks show line numbers | off | What the { } dialog starts with |
| Copy button | on | On every code block |
| Download button | on | On code blocks with a file name (saved under that name) |
| Frame code blocks that don't name a language | on | Older or pasted `<pre>` code gets the frame and Copy, no colours |
| Guess the language of code blocks that don't name one | off | Colours them from tell-tale signs; plain when unsure |

## What it stores

Plain HTML that reads fine without the plugin, so switching it off (or exporting your content) loses nothing:

```html
<pre class="xp-code xp-code-numbers xp-code-start-10 xp-code-mark-12-14 xp-code-wrap" title="src/app.php">
<code class="language-php">…the code…</code></pre>
```

Markdown's fenced code (```` ```php ````) in imported content gives `<pre><code class="language-php">`, which is
highlighted the same way. A `<pre>` holding other formatting (a poem in bold and italics) is left alone.

## Themes

The colours are CSS variables on `.xp-code`, so a theme can change them:

```css
.xp-code { --xp-code-bg: #fdf6e3; --t-k: #859900; --t-s: #2aa198; }
```

Token classes: `t-k` keyword, `t-b` built-in, `t-t` type, `t-f` function, `t-v` variable, `t-s` string, `t-n` number,
`t-c` comment, `t-o` operator, `t-p` punctuation, `t-a` attribute/key, `t-g` tag, `t-m` meta, `t-h` heading,
`t-i`/`t-d` inserted/deleted, `t-r` escape.

## Develop

`src/Languages.php` holds each language's rules (regular expressions, tried in order) and keyword lists;
`src/Lexer.php` runs them; `src/CodeBlocks.php` reads stored blocks and draws them; `src/Guess.php` guesses.
`assets/editor.js` is the { } button, `assets/code.js` the Copy and Download buttons.

Tests run inside an xepress checkout (with `composer install` done):

```bash
php tests/run.php /path/to/xepress
```

## License

MIT
