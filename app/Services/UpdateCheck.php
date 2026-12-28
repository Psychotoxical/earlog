<?php
declare(strict_types=1);

namespace App\Services;

use App\Config;

/**
 * Tells signed-in accounts that a newer Earlog is out. Once a day at most, the server asks GitHub for the latest release of the
 * repository of EARLOG_SOURCE_URL (the project's own by default) and keeps the answer, with its notes, in storage/cache/update-check.json:
 * the release notes window (views/partials/release-modal.php) shows them without asking GitHub again.
 * Only the User-Agent "Earlog/<version>" is sent: nothing about the accounts or their listening. EARLOG_UPDATE_CHECK=0 turns
 * it off. The question is asked after the page has been sent where the server allows it, so GitHub never slows a page down.
 */
final class UpdateCheck
{
    private const EVERY = 86400;      // seconds between two questions
    private const TIMEOUT = 4;        // seconds
    private const NOTES_MAX = 40000;  // bytes of release notes kept

    public static function enabled(): bool
    {
        $set = Config::env('UPDATE_CHECK');
        return $set === false || trim($set) !== '0';
    }

    /** "owner/repo" of the source code when it is on GitHub, else null (nothing to ask). */
    public static function repository(): ?string
    {
        $m = [];
        return preg_match('#^https?://github\.com/([A-Za-z0-9_.-]+)/([A-Za-z0-9_.-]+?)(?:\.git)?/?$#i', Config::sourceUrl(), $m) === 1
            ? $m[1] . '/' . $m[2] : null;
    }

    /**
     * The newer release, if there is one: ['version' => '1.2.0', 'url' => release page, 'notes' => its notes in Markdown ('' when the
     * saved answer has none), 'published' => its date (0 if unknown)]. Asks GitHub again when the saved answer is more than a day old.
     */
    public static function available(): ?array
    {
        if (!self::enabled() || ($repo = self::repository()) === null) {
            return null;
        }
        $saved = self::read();
        if (($saved['repo'] ?? '') !== $repo) {
            $saved = ['repo' => $repo];   // another repository: the saved answer was not about it
        }
        if (time() - (int)($saved['checked_at'] ?? 0) >= self::EVERY) {
            self::write(['checked_at' => time()] + $saved);   // claimed first: other pages don't ask at the same time
            if (ResultCache::canDefer()) {
                ResultCache::later(static fn () => self::refresh($repo));
            } else {
                $saved = self::refresh($repo);   // servers that can't work after the answer: once a day, at most TIMEOUT seconds
            }
        }
        $latest = (string)($saved['latest'] ?? '');
        if ($latest === '' || version_compare($latest, Config::VERSION, '<=')) {
            return null;
        }
        return ['version' => $latest, 'url' => (string)($saved['url'] ?? Config::sourceUrl()), 'notes' => (string)($saved['notes'] ?? ''),
            'published' => (int)($saved['published'] ?? 0)];
    }

    /** Asks GitHub and saves the answer. A failed question keeps the previous answer and is asked again a day later. */
    public static function refresh(string $repo): array
    {
        $saved = self::read();
        if (($saved['repo'] ?? '') !== $repo) {
            $saved = ['repo' => $repo];
        }
        $ch = curl_init('https://api.github.com/repos/' . $repo . '/releases/latest');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => self::TIMEOUT, CURLOPT_TIMEOUT => self::TIMEOUT,
            CURLOPT_USERAGENT => 'Earlog/' . Config::VERSION, CURLOPT_HTTPHEADER => ['Accept: application/vnd.github+json'],
        ]);
        $body = curl_exec($ch);
        $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $data = is_string($body) && $status === 200 ? json_decode($body, true) : null;
        $tag = is_array($data) ? ltrim((string)($data['tag_name'] ?? ''), 'vV') : '';
        if (preg_match('/^\d+\.\d+\.\d+$/', $tag) === 1) {
            $url = (string)($data['html_url'] ?? '');
            $notes = is_string($data['body'] ?? null) ? $data['body'] : '';
            $published = strtotime((string)($data['published_at'] ?? '')) ?: 0;
            $saved = ['repo' => $repo, 'latest' => $tag, 'url' => preg_match('#^https://github\.com/#', $url) === 1 ? $url : Config::sourceUrl(),
                'notes' => mb_strcut($notes, 0, self::NOTES_MAX, 'UTF-8'), 'published' => $published];
        }
        $saved['checked_at'] = time();
        self::write($saved);
        return $saved;
    }

    /**
     * Release notes in Markdown as HTML, for the release notes window. Only what release notes use: # to #### titles, "- " and
     * "* " lists, paragraphs, **bold**, *italic*, `code`, ``` code blocks, [links](https://…) and bare https addresses. Everything is
     * escaped first, so the notes can hold no HTML of their own; a link that is not https stays text.
     */
    public static function notesHtml(string $md): string
    {
        $inline = static function (string $s): string {
            $code = [];
            $s = preg_replace_callback('/`([^`]+)`/', static function (array $m) use (&$code): string {
                $code[] = '<code>' . e($m[1]) . '</code>';
                return "\u{E000}" . (count($code) - 1) . "\u{E001}";
            }, $s) ?? $s;
            $s = e($s);
            $s = preg_replace_callback('/\[([^\]]+)\]\((https:\/\/[^\s)]+)\)|(?<![="\w])(https:\/\/[^\s<]+[^\s<.,;:!?)])/', static function (array $m): string {
                $url = $m[2] !== '' ? $m[2] : $m[3];
                $text = $m[2] !== '' ? $m[1] : $m[3];
                return '<a href="' . $url . '" target="_blank" rel="noopener">' . $text . '</a>';   // already escaped
            }, $s) ?? $s;
            $s = preg_replace('/\*\*(.+?)\*\*/', '<strong>$1</strong>', $s) ?? $s;
            $s = preg_replace('/(?<![\w*])\*(?!\s)(.+?)(?<!\s)\*(?![\w*])/', '<em>$1</em>', $s) ?? $s;
            return preg_replace_callback("/\u{E000}(\d+)\u{E001}/", static fn(array $m): string => $code[(int)$m[1]] ?? '', $s) ?? $s;
        };
        $out = '';
        $list = false;
        $para = [];
        $block = null;
        $flush = static function () use (&$out, &$para, $inline): void {
            if ($para) $out .= '<p>' . $inline(implode(' ', $para)) . '</p>';
            $para = [];
        };
        foreach (preg_split('/\R/', $md) ?: [] as $line) {
            if ($block !== null) {
                if (str_starts_with(ltrim($line), '```')) { $out .= '<pre><code>' . e(implode("\n", $block)) . '</code></pre>'; $block = null; }
                else $block[] = $line;
                continue;
            }
            $t = trim($line);
            if (str_starts_with($t, '```')) { $flush(); if ($list) { $out .= '</ul>'; $list = false; } $block = []; continue; }
            if (preg_match('/^[-*] +(.*)$/', $t, $m)) {
                $flush();
                if (!$list) { $out .= '<ul>'; $list = true; }
                $out .= '<li>' . $inline($m[1]) . '</li>';
                continue;
            }
            if ($list && $t !== '' && preg_match('/^\s+\S/', $line)) {   // a list item that goes on, indented, on the next line
                $out = substr($out, 0, -5) . ' ' . $inline($t) . '</li>';
                continue;
            }
            if ($list) { $out .= '</ul>'; $list = false; }
            if (preg_match('/^(#{1,4}) +(.*?)#*$/', $t, $m)) { $flush(); $out .= '<h3>' . $inline(trim($m[2])) . '</h3>'; continue; }
            if ($t === '') { $flush(); continue; }
            $para[] = $t;
        }
        if ($block !== null) $out .= '<pre><code>' . e(implode("\n", $block)) . '</code></pre>';
        $flush();
        return $out . ($list ? '</ul>' : '');
    }

    private static function file(): string
    {
        return Config::storage() . '/cache/update-check.json';
    }

    private static function read(): array
    {
        $raw = @file_get_contents(self::file());
        $data = is_string($raw) ? json_decode($raw, true) : null;
        return is_array($data) ? $data : [];
    }

    private static function write(array $data): void
    {
        $dir = dirname(self::file());
        if (!is_dir($dir)) {
            @mkdir($dir, 0750, true);
        }
        @file_put_contents(self::file(), json_encode($data), LOCK_EX);
    }
}
