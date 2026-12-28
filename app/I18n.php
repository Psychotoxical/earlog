<?php
declare(strict_types=1);

namespace App;

/**
 * The language of the pages: English (the text written in the code, and the fallback) or one of the translations in
 * app/lang/<code>.php, each an array of English text => translated text (null: not translated yet, shown in English). Adding a
 * language is adding its file: its "@language" entry gives its name, locale, plural rule and way of writing numbers (see fr.php).
 * The texts the scripts need are listed once for every language, in app/lang/scripts.php.
 *
 * - The language of a request: the signed-in account's choice (Settings › Account), else the browser's (Accept-Language), else
 *   English. Set once by the router (set()); scripts and the API stay in English.
 * - text(): a translated text, with {name} placeholders filled in. A text with no translation shows in English. A text can name
 *   where it is used after a "|" ("Cancel|undo merge"), to be translated there apart from the same English elsewhere; the part
 *   before the "|" is the English.
 * - plural(): "{n} listen" / "{n} listens", by the language's rule ("one": only 1 takes the singular; "zero-one": 0 and 1 do, as in
 *   French).
 * - date(): date() with the format and the month and day names of the language. The format is the English one; a translation file
 *   gives its own order under "@date:<format>" ("M j, Y" => "j M Y"). A format can name where it is used after a "|", like a text.
 * - number(): 1,234.5 in English, 1 234,5 in French (the language's "decimal" and "thousands").
 * - Entries whose English text says "your" can give three wordings, picked like your() does (see helpers.php your_t()):
 *   ['own' => …, 'other' => … {name} …, 'solo' => …].
 */
final class I18n
{
    /** How English writes: the defaults of every language's "@language" entry. */
    private const ENGLISH = ['name' => 'English', 'locale' => 'en-US', 'plural' => 'one', 'decimal' => '.', 'thousands' => ',', 'day1' => '1'];

    private static string $lang = 'en';
    /** @var array<string, mixed> */
    private static array $dict = [];
    /** @var array<string,string> */
    private static array $meta = self::ENGLISH;
    /** @var list<string>|null */
    private static ?array $codes = null;

    /** The codes of the languages: English, then one per file of app/lang/ (fr.php => fr). */
    public static function codes(): array
    {
        if (self::$codes === null) {
            self::$codes = ['en'];
            foreach (glob(__DIR__ . '/lang/*.php') ?: [] as $file) {
                $code = basename($file, '.php');
                if (preg_match('/^[a-z]{2,3}$/', $code)) {
                    self::$codes[] = $code;
                }
            }
        }

        return self::$codes;
    }

    /** code => the language's own name, for the language menu (reads every language file: only for the menu). */
    public static function languages(): array
    {
        $out = [];
        foreach (self::codes() as $code) {
            $d = $code === 'en' ? [] : require __DIR__ . '/lang/' . $code . '.php';
            $out[$code] = (string)($d['@language']['name'] ?? ($code === 'en' ? self::ENGLISH['name'] : $code));
        }

        return $out;
    }

    public static function isLanguage(string $code): bool
    {
        return in_array($code, self::codes(), true);
    }

    public static function set(string $lang): void
    {
        $lang = self::isLanguage($lang) ? $lang : 'en';
        self::$lang = $lang;
        self::$dict = [];
        if ($lang !== 'en') {
            $d = require __DIR__ . '/lang/' . $lang . '.php';
            self::$dict = is_array($d) ? $d : [];
        }
        $meta = is_array(self::$dict['@language'] ?? null) ? self::$dict['@language'] : [];
        self::$meta = array_filter($meta, static fn($v): bool => is_string($v) && $v !== '') + self::ENGLISH;
    }

    public static function lang(): string
    {
        return self::$lang;
    }

    /** The locale of the language, for the scripts (fr-FR). */
    public static function locale(): string
    {
        return self::$meta['locale'];
    }

    /** What the scripts need to write like the language: its locale and plural rule (layout.php gives it as window.earlogLang). */
    public static function scriptSettings(): array
    {
        return ['locale' => self::$meta['locale'], 'plural' => self::$meta['plural']];
    }

    /** The version of the current language's file (when it last changed): saved pages (ResultCache) are made again after a change. */
    public static function revision(): string
    {
        return self::$lang === 'en' ? '' : (string)@filemtime(__DIR__ . '/lang/' . self::$lang . '.php');
    }

    /** The first supported language of an Accept-Language header ("fr-FR,fr;q=0.9,en;q=0.8" => "fr"), by its q order; else 'en'. */
    public static function fromBrowser(string $header): string
    {
        $best = 'en';
        $bestQ = -1.0;
        foreach (explode(',', $header) as $part) {
            if (!preg_match('/^\s*([a-z]{2,3})(?:-[a-z0-9]+)*\s*(?:;\s*q\s*=\s*([0-9.]+))?\s*$/i', $part, $m)) {
                continue;
            }
            $code = strtolower($m[1]);
            $q = isset($m[2]) && $m[2] !== '' ? (float)$m[2] : 1.0;
            if (self::isLanguage($code) && $q > 0 && $q > $bestQ) {   // equal q: the first one listed wins; q=0 means "not this one"
                [$best, $bestQ] = [$code, $q];
            }
        }

        return $best;
    }

    /** The English of a text: the text without where it is used ("Cancel|undo merge" => "Cancel"). */
    public static function english(string $en): string
    {
        return str_contains($en, '|') ? (string)strstr($en, '|', true) : $en;
    }

    /** The translation of an English text (the English when there is none), {placeholders} filled in. */
    public static function text(string $en, array $vars = []): string
    {
        $s = self::$dict[$en] ?? self::english($en);
        if (is_array($s)) {
            $s = (string)($s['own'] ?? self::english($en));
        }

        return $vars === [] ? (string)$s : self::fill((string)$s, $vars);
    }

    /** The raw entry of a text: a string, an array of wordings (see the class comment), or null when it is not translated. */
    public static function entry(string $en)
    {
        return self::$dict[$en] ?? null;
    }

    /** Whether $n takes the singular in the current language. */
    public static function singular(int|float $n): bool
    {
        return self::$meta['plural'] === 'zero-one' ? abs($n) < 2 : $n == 1;
    }

    /** "{n} listen" or "{n} listens" in the current language, {n} written as a number of the language. */
    public static function plural(int|float $n, string $one, string $many, array $vars = []): string
    {
        return self::text(self::singular($n) ? $one : $many, ['n' => self::number($n)] + $vars);
    }

    /** The text with a capital first letter ("décembre 2025" => "Décembre 2025"), for a date at the start of a title. */
    public static function ucfirst(string $s): string
    {
        return mb_strtoupper(mb_substr($s, 0, 1)) . mb_substr($s, 1);
    }

    public static function number(int|float $n, int $decimals = 0): string
    {
        return number_format((float)$n, $decimals, self::$meta['decimal'], self::$meta['thousands']);
    }

    /** A number as PHP writes it ("2.5", "<0.1"), with the language's decimal mark. */
    public static function decimalMark(string $s): string
    {
        return self::$meta['decimal'] === '.' ? $s : str_replace('.', self::$meta['decimal'], $s);
    }

    /**
     * date() in the current language: the English format is swapped for the language's own ("@date:M j, Y"), and the month and day
     * names (M, F, D, l) are the language's; the first of the month is written as its "day1" says (French: "1er").
     */
    public static function date(string $format, ?int $ts = null): string
    {
        $ts ??= time();
        if (self::$lang === 'en') {
            return date(self::english($format), $ts);
        }
        $format = (string)(self::$dict['@date:' . $format] ?? self::english($format));
        $names = self::$dict['@names'] ?? [];
        $out = '';
        $len = strlen($format);
        for ($i = 0; $i < $len; $i++) {
            $c = $format[$i];
            if ($c === '\\' && $i + 1 < $len) {
                $out .= $format[++$i];
                continue;
            }
            $out .= match ($c) {
                'M' => $names['M'][(int)date('n', $ts) - 1] ?? date('M', $ts),
                'F' => $names['F'][(int)date('n', $ts) - 1] ?? date('F', $ts),
                'D' => $names['D'][(int)date('N', $ts) - 1] ?? date('D', $ts),
                'l' => $names['l'][(int)date('N', $ts) - 1] ?? date('l', $ts),
                'j' => date('j', $ts) === '1' ? self::$meta['day1'] : date('j', $ts),
                default => ctype_alpha($c) ? date($c, $ts) : $c,
            };
        }

        return $out;
    }

    /** The texts the scripts write (app/lang/scripts.php), in the current language: English text => translation, only those translated. */
    public static function forScripts(): array
    {
        if (self::$lang === 'en') {
            return [];
        }
        $out = [];
        foreach (require __DIR__ . '/lang/scripts.php' as $en) {
            if (isset(self::$dict[$en]) && is_string(self::$dict[$en])) {
                $out[$en] = self::$dict[$en];
            }
        }

        return $out;
    }

    public static function fill(string $s, array $vars): string
    {
        return preg_replace_callback('/\{(\w+)\}/', static fn(array $m): string => array_key_exists($m[1], $vars) ? (string)$vars[$m[1]] : $m[0], $s) ?? $s;
    }
}
