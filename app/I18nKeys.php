<?php
declare(strict_types=1);

namespace App;

/**
 * Every text the pages and scripts can show, found in the code: what a language file (app/lang/<code>.php) can translate. Read by
 * tests/I18nTest.php (is every text of French there? is every language file sound?) and by scripts/translations.php (what a
 * language still lacks, a new language's file). Not used to show pages.
 *
 * - The PHP texts: the English strings given to t(), tn(), th(), thn(), your_t() and t_key(), and to I18n::text() / I18n::plural(),
 *   in app/, views/ and public/index.php; plus the texts given through a variable (indirect()).
 * - The date formats: the first string given to ldate() or I18n::date() (each can get a "@date:<format>" order).
 * - The script texts: the English strings given to earlogT() / earlogTn() in public/assets/*.js and in the scripts of the views.
 */
final class I18nKeys
{
    /** @var array{texts: array<string, array{file: string, your: bool}>, dates: list<string>, scripts: list<string>}|null */
    private static ?array $found = null;

    /** English text => where it is first used and whether it is a "your" text (three wordings). */
    public static function texts(): array
    {
        return self::scan()['texts'];
    }

    /** The date formats the code uses. */
    public static function dates(): array
    {
        return self::scan()['dates'];
    }

    /** The texts of the scripts (app/lang/scripts.php must list them all). */
    public static function scripts(): array
    {
        return self::scan()['scripts'];
    }

    /** The PHP files read: app/ (but not its translations), views/, public/index.php. */
    public static function files(): array
    {
        $root = dirname(__DIR__);
        $out = [];
        foreach (['app', 'views'] as $dir) {
            $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root . '/' . $dir, \FilesystemIterator::SKIP_DOTS));
            foreach ($it as $file) {
                $rel = str_replace('\\', '/', substr((string)$file, strlen($root) + 1));
                if (str_ends_with($rel, '.php') && !str_starts_with($rel, 'app/lang/') && $rel !== 'app/I18nKeys.php') {
                    $out[] = $rel;
                }
            }
        }
        sort($out);
        $out[] = 'public/index.php';

        return $out;
    }

    private static function scan(): array
    {
        if (self::$found !== null) {
            return self::$found;
        }
        $root = dirname(__DIR__);
        $texts = [];
        $dates = [];
        $add = static function (string $en, string $file, bool $your = false) use (&$texts): void {
            if (!isset($texts[$en])) {
                $texts[$en] = ['file' => $file, 'your' => $your];
            } elseif ($your) {
                $texts[$en]['your'] = true;
            }
        };
        foreach (self::files() as $f) {
            $toks = token_get_all((string)file_get_contents($root . '/' . $f));
            $n = count($toks);
            for ($i = 0; $i < $n; $i++) {
                if (!is_array($toks[$i]) || $toks[$i][0] !== T_STRING) {
                    continue;
                }
                $fn = $toks[$i][1];
                $prev = $toks[$i - 1] ?? null;
                $static = is_array($prev) && $prev[0] === T_DOUBLE_COLON && is_array($toks[$i - 2] ?? null) && str_ends_with($toks[$i - 2][1], 'I18n');
                if ($static) {
                    if (!in_array($fn, ['text', 'plural', 'date'], true)) continue;
                } elseif (!in_array($fn, ['t', 'tn', 'your_t', 'th', 'thn', 't_key', 'ldate'], true)
                    || (is_array($prev) && in_array($prev[0], [T_OBJECT_OPERATOR, T_DOUBLE_COLON, T_FUNCTION], true))) {
                    continue;
                }
                if (($toks[$i + 1] ?? null) !== '(') continue;
                $plural = in_array($fn, ['tn', 'plural', 'thn'], true);
                $isDate = in_array($fn, ['ldate', 'date'], true);
                $depth = 0;
                $arg = 0;
                $before = null;   // the token before a string: a string compared ($level === 'day' ? …) is no text
                for ($m = $i + 1; $m < $n; $m++) {
                    $x = $toks[$m];
                    if ($x === '(' || $x === '[') { $depth++; continue; }
                    if ($x === ')' || $x === ']') { if (--$depth === 0) break; continue; }
                    if ($x === ',' && $depth === 1) { $arg++; continue; }
                    if (is_array($x) && $x[0] === T_WHITESPACE) continue;
                    $compared = is_array($before) && in_array($before[0], [T_IS_IDENTICAL, T_IS_NOT_IDENTICAL, T_IS_EQUAL, T_IS_NOT_EQUAL], true);
                    $before = $x;
                    if ($depth === 1 && !$compared && is_array($x) && $x[0] === T_CONSTANT_ENCAPSED_STRING && ($plural ? $arg >= 1 && $arg <= 2 : $arg === 0)) {
                        $en = $x[1][0] === "'" ? str_replace(["\\'", '\\\\'], ["'", '\\'], substr($x[1], 1, -1)) : stripcslashes(substr($x[1], 1, -1));
                        if ($isDate) {
                            $dates[$en] = true;
                        } else {
                            $add($en, $f, $fn === 'your_t');
                        }
                    }
                }
            }
        }
        foreach (self::indirect() as $en) {
            $add($en, '(given through a variable)');
        }

        $scripts = ['Enter a title for the new release.', 'The listens move to the release with this MBID (created if it does not exist yet).',
            'A new release is created for the listens (no MBID yet).', 'Move to “{title}” ({sub}).', 'Move to “{title}”.'];   // inside a ternary
        $jsFiles = array_merge(glob($root . '/public/assets/*.js') ?: [], glob($root . '/views/*.php') ?: [], glob($root . '/views/partials/*.php') ?: []);
        foreach ($jsFiles as $js) {
            $code = (string)preg_replace('#^\s*//.*$#m', '', (string)file_get_contents($js));   // not the examples of the comments
            // earlogT('text'…), earlogTn(n, 'one', 'many'…) (n may hold a call: selected()), earlogT(cond ? 'a' : 'b')
            preg_match_all("/earlogTn?\\((?:(?:[^'()]|\\([^'()]*\\))*?, )?'((?:[^'\\\\]|\\\\.)*)'(?:, '((?:[^'\\\\]|\\\\.)*)')?/", $code, $mm, PREG_SET_ORDER);
            preg_match_all("/earlogT\\([^'()]*\\? '((?:[^'\\\\]|\\\\.)*)' : '((?:[^'\\\\]|\\\\.)*)'/", $code, $mt, PREG_SET_ORDER);
            foreach (array_merge($mm, $mt) as $x) {
                foreach (array_slice($x, 1) as $s) {
                    if ($s !== '') $scripts[] = $s;
                }
            }
        }
        $scripts = array_values(array_unique(array_map(static fn(string $s): string => json_decode('"' . str_replace("\\'", "'", $s) . '"') ?? $s, $scripts)));
        foreach ($scripts as $en) {
            $add($en, '(a script)');
        }

        return self::$found = ['texts' => $texts, 'dates' => array_keys($dates), 'scripts' => $scripts];
    }

    /** Texts given to t() through a variable, so the scan cannot see them where they are shown. */
    public static function indirect(): array
    {
        $root = dirname(__DIR__);
        $out = ['{fresh} of {total} artists played', '{fresh} of {total} releases played', '{fresh} of {total} tracks played', 'All-time',
            '#{rank} of your most played artists', '#{rank} of your most played releases', '#{rank} of your most played tracks', 'play', 'plays',
            'same artist', 'shares an artist', 'other artist', 'Your artists will appear once scrobbles arrive.', 'Your releases will appear once scrobbles arrive.',
            'Your tracks will appear once scrobbles arrive.', '“{name}” was merged into this artist, so its link led here.', '“{name}” was merged into this release, so its link led here.',
            '“{name}” was merged into this track, so its link led here.', '“{name}” was merged into this label, so its link led here.', 'ARTIST', 'TRACK', 'LABEL', 'RELEASE',
            'Edit picture', 'Add picture', 'Edit artwork', 'Add artwork', 'Edit logo', 'Add logo', 'Change', 'Set', 'Not Various Artists', 'Mark as Various Artists',
            'Marked as Various Artists: click to unmark', 'Mark as Various Artists (a compilation): each track is then credited to its own artists', 'Labels: {labels}', 'Label: {labels}',
            'Release', 'Label',
            // the editing windows: names, merge texts, artwork sources, gallery labels
            'Edit artist name', 'Edit release name', 'Edit track name', 'Edit name', 'uploaded', 'downloaded from a URL', 'from the Cover Art Archive', 'from iTunes',
            'from Deezer', 'from Wikidata', 'from the MusicBrainz logo link', 'From Deezer', 'Uploaded', 'From a link', 'Deezer suggestion', 'From Wikimedia Commons',
            'Added by hand', 'Cover Art Archive: this release', 'Cover Art Archive: release group', 'Cover Art Archive: other editions (MusicBrainz matches)',
            // Settings: the tabs, the job tabs and their counts, the user name rule, the password rules
            'Account', 'Theme', 'Scrobbling', 'Metadata', 'Merges', 'Data', 'Lookup', 'Unmatched', 'Covers', 'Label logos', 'To review', 'From releases', 'Pictures',
            'Commons', 'to look up with “Run”', 'not found', 'to fetch with “Run”', 'failed', 'to review', 'to check with “Run”', 'errors', USERNAME_RULE,
            'The password must be at least ' . PASSWORD_MIN . ' characters.', 'The password must be at most ' . PASSWORD_MAX . ' characters.',
            // page titles (the tab title is translated by the layout)
            'Not found', 'Sign in', 'Create account', 'Search', 'Undo merge', 'Other'];
        foreach (\App\Services\Overviews::FRESH_BUCKETS as $en) $out[] = $en;   // Fresh or old: the bucket names
        foreach (\App\Services\Dashboard::PERIODS as $en) $out[] = $en;
        foreach (\App\Services\Timeline::SORTS as $en) $out[] = $en;   // My Library's Sort menu
        // the Theme tab: the groups and what each colour paints
        foreach ((new \ReflectionClassConstant(\App\Services\Theme::class, 'INFO'))->getValue() as [$group, $help]) { $out[] = $group; $out[] = $help; }
        // the merge window: the texts of each kind
        if (preg_match('/\$mergeText = \[(.*?)\n\]\[\$mergeKind\];/s', (string)file_get_contents($root . '/views/partials/merge-modal.php'), $mt)) {
            preg_match_all("/'((?:[^'\\\\]|\\\\.)*)'|\"((?:[^\"\\\\]|\\\\.)*)\"/", $mt[1], $ms, PREG_SET_ORDER);
            foreach ($ms as $s) {
                $en = stripcslashes($s[2] ?? '') !== '' ? stripcslashes($s[2]) : stripcslashes($s[1]);
                if (!in_array($en, ['artist', 'release', 'track', 'label'], true)) $out[] = $en;
            }
        } else {
            throw new \RuntimeException('the texts of merge-modal.php ($mergeText) were not found');
        }

        return $out;
    }

    /** The {placeholders} of a text, sorted ("{n} of {total}" => ["n", "total"]). */
    public static function placeholders(string $s): array
    {
        preg_match_all('/\{(\w+)\}/', $s, $m);
        $out = array_values(array_unique($m[1]));
        sort($out);

        return $out;
    }

    /**
     * What is wrong in a language file, and what it lacks. $dict: the file's array.
     * @return array{missing: list<string>, unknown: list<string>, problems: list<string>, translated: int, total: int}
     */
    public static function check(array $dict, string $code): array
    {
        $texts = self::texts();
        $problems = [];
        $meta = $dict['@language'] ?? null;
        if (!is_array($meta) || !is_string($meta['name'] ?? null) || $meta['name'] === '') {
            $problems[] = '@language: no name';
        } else {
            if (!in_array($meta['plural'] ?? 'one', ['one', 'zero-one'], true)) $problems[] = '@language: plural must be "one" or "zero-one"';
            if (isset($meta['locale']) && !preg_match('/^[a-z]{2,3}(-[A-Za-z0-9]+)*$/', (string)$meta['locale'])) $problems[] = '@language: locale like "de-DE"';
        }
        foreach (['M', 'F', 'D', 'l'] as $k) {
            $names = $dict['@names'][$k] ?? null;
            if ($names !== null && (!is_array($names) || count($names) !== ($k === 'M' || $k === 'F' ? 12 : 7))) $problems[] = '@names ' . $k . ': ' . ($k === 'M' || $k === 'F' ? 12 : 7) . ' names';
        }
        $missing = [];
        $unknown = [];
        $translated = 0;
        foreach ($texts as $en => $info) {
            $v = $dict[$en] ?? null;
            if ($v === null || (is_array($v) && array_filter($v, 'is_string') === [])) {
                $missing[] = $en;
                continue;
            }
            $translated++;
            $want = self::placeholders(I18n::english($en));
            foreach (is_array($v) ? $v : ['' => $v] as $form => $s) {
                if (!is_string($s)) continue;
                // a placeholder the English does not have would show as it is; one left out is lost (but a singular may leave out {n}:
                // "l'autre album" for "the {n} other release")
                $extra = array_diff(self::placeholders($s), $want, $form === 'other' ? ['name'] : []);
                $lost = array_diff($want, self::placeholders($s), ['n']);
                if ($extra || $lost) {
                    $problems[] = $en . ($form !== '' ? ' (' . $form . ')' : '') . ': ' . ($extra ? 'unknown {' . implode('} {', $extra) . '}' : '') . ($extra && $lost ? ', ' : '') . ($lost ? 'without {' . implode('} {', $lost) . '}' : '');
                }
            }
        }
        $dates = array_flip(self::dates());
        foreach ($dict as $k => $v) {
            if (!is_string($k)) continue;
            if (str_starts_with($k, '@date:')) {
                if (!isset($dates[substr($k, 6)])) $unknown[] = $k;
            } elseif ($k !== '' && $k[0] !== '@' && !isset($texts[$k])) {
                $unknown[] = $k;
            }
        }

        return ['missing' => $missing, 'unknown' => $unknown, 'problems' => $problems, 'translated' => $translated, 'total' => count($texts)];
    }
}
