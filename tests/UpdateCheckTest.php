<?php
declare(strict_types=1);

use App\Services\UpdateCheck;

/* The release notes window: GitHub's Markdown as HTML, with nothing of the notes' own HTML getting through. */

test('release notes: titles, lists, bold, code and links as HTML', function (): void {
    $html = UpdateCheck::notesHtml("### New\n- **French.** Choose it in `Settings`.\n- See [the guide](https://example.org/a_b).\n\nDocker: `docker compose pull`.\nThen restart.");
    assert_same('<h3>New</h3><ul><li><strong>French.</strong> Choose it in <code>Settings</code>.</li>'
        . '<li>See <a href="https://example.org/a_b" target="_blank" rel="noopener">the guide</a>.</li></ul>'
        . '<p>Docker: <code>docker compose pull</code>. Then restart.</p>', $html);
});

test('release notes: their own HTML is escaped, and only https links become links', function (): void {
    $html = UpdateCheck::notesHtml("<script>alert(1)</script> [x](javascript:alert(1)) [y](http://example.org) `<b>` **<i>a</i>**");
    assert_true(!str_contains($html, '<script') && !str_contains($html, '<i>') && !str_contains($html, '<b>'), 'no HTML of the notes: ' . $html);
    assert_true(!str_contains($html, 'href='), 'no link but https: ' . $html);
    assert_same('<p>See <a href="https://github.com/a/b/pull/7" target="_blank" rel="noopener">https://github.com/a/b/pull/7</a>.</p>',
        UpdateCheck::notesHtml('See https://github.com/a/b/pull/7.'), 'a bare https address');
});

test('release notes: a code block keeps its lines, and is not formatted', function (): void {
    assert_same('<pre><code>a **b**' . "\n" . 'c &lt; d</code></pre>', UpdateCheck::notesHtml("```\na **b**\nc < d\n```"));
});
