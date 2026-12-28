<?php
declare(strict_types=1);

/**
 * The translations of the pages (app/lang/<code>.php): how far each language is, what one lacks, and the file of a new language.
 *
 * Usage:
 *   php scripts/translations.php                          every language: texts translated, missing, problems
 *   php scripts/translations.php <code>                   one language: its missing texts, its problems, texts the code no longer has
 *   php scripts/translations.php new <code> <name> <locale>
 *                                                         a file for a new language (php scripts/translations.php new de Deutsch de-DE):
 *                                                         every text of the pages, set to null (not translated: shown in English)
 *   php scripts/translations.php update <code>            adds to a language's file the texts the code has gained since, set to null
 *
 * A text set to null shows in English; translating is replacing null with the text in "…". The file says what to keep in mind at
 * its top. The language appears in Settings › Account › Language as soon as its file is there.
 */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require dirname(__DIR__) . '/app/bootstrap.php';

use App\I18n;
use App\I18nKeys;

$langDir = dirname(__DIR__) . '/app/lang';
$args = array_slice($argv, 1);
$q = static fn(string $s): string => var_export($s, true);

/** The PHP lines of the given texts, set to null, grouped by the file they were first found in. */
$entries = static function (array $only) use ($q): string {
    $out = '';
    $group = null;
    foreach (I18nKeys::texts() as $en => $info) {
        if (!isset($only[$en])) continue;
        if ($info['file'] !== $group) {
            $group = $info['file'];
            $out .= "\n    // " . $group . "\n";
        }
        $out .= '    ' . $q($en) . ' => ' . ($info['your'] ? "['own' => null, 'other' => null, 'solo' => null]" : 'null') . ",\n";
    }

    return $out;
};

if (($args[0] ?? '') === 'new') {
    [, $code, $name, $locale] = $args + [1 => '', 2 => '', 3 => ''];
    if (!preg_match('/^[a-z]{2,3}$/', $code) || $code === 'en' || $name === '' || !preg_match('/^[a-z]{2,3}(-[A-Za-z0-9]+)*$/', $locale)) {
        fwrite(STDERR, "Usage: php scripts/translations.php new <code> <name> <locale>   (new de Deutsch de-DE)\n");
        exit(1);
    }
    $file = $langDir . '/' . $code . '.php';
    if (is_file($file)) {
        fwrite(STDERR, $file . " already exists: use \"update $code\" to add the new texts.\n");
        exit(1);
    }
    $dates = '';
    foreach (I18nKeys::dates() as $format) {
        if (preg_match('/[MFDlj]/', I18n::english($format)) && preg_match_all('/[a-zA-Z]/', I18n::english($format)) > 1) $dates .= '    ' . $q('@date:' . $format) . " => null,\n";
    }
    $php = <<<PHP
<?php
/**
 * $name. English text => $name text (see App\\I18n). null: not translated yet, shown in English.
 *
 * - Keep every {placeholder} as it is ({n}, {name}…): the page puts a number or a name there. Their order may change.
 * - A pair "{n} listen" / "{n} listens" is the singular and the plural: which one shows follows "plural" below.
 * - A text with ['own' => …, 'other' => …, 'solo' => …] says "your": 'own' on your own pages, 'other' on someone else's
 *   profile (with {name}, their name), 'solo' on a server with a single profile (no "your", no name).
 * - A text written in capitals (ARTIST) stays in capitals; HTML in a text (<strong>…</strong>) stays as it is.
 * - "Cancel|undo merge": the part after "|" says where the text is used; translate only the part before it.
 * - Dates: "@date:<format>" gives the order of a date format (PHP's date() letters: j day, M short month, F month, Y year,
 *   D short day, l day, H:i time). Leave one at null to keep the English order. Month and day names are in "@names".
 * - Check the file: php tests/run.php I18n, and php scripts/translations.php $code
 */

return [
    // The language: its own name (for the language menu), its locale (for the scripts), its plural rule ('one': only 1 is singular,
    // as in English; 'zero-one': 0 and 1 are, as in French), how it writes numbers, and how it writes the first day of a month.
    '@language' => ['name' => {$q($name)}, 'locale' => {$q($locale)}, 'plural' => 'one', 'decimal' => '.', 'thousands' => ',', 'day1' => '1'],

    // Month and day names (Monday first): 12 short and 12 full months, 7 short and 7 full days.
    '@names' => [
        'M' => null,   // ['Jan', 'Feb', …]
        'F' => null,   // ['January', 'February', …]
        'D' => null,   // ['Mon', 'Tue', …]
        'l' => null,   // ['Monday', 'Tuesday', …]
    ],

    // The order of the date formats the pages use
$dates
PHP;
    $php .= rtrim($entries(array_fill_keys(array_keys(I18nKeys::texts()), true)), "\n") . "\n];\n";
    file_put_contents($file, $php);
    echo "Created $file with " . count(I18nKeys::texts()) . " texts to translate.\n";
    exit(0);
}

if (($args[0] ?? '') === 'update') {
    $code = (string)($args[1] ?? '');
    $file = $langDir . '/' . $code . '.php';
    if (!I18n::isLanguage($code) || $code === 'en' || !is_file($file)) {
        fwrite(STDERR, "No language file app/lang/$code.php\n");
        exit(1);
    }
    $dict = require $file;
    $new = array_diff_key(I18nKeys::texts(), $dict);
    if (!$new) {
        echo "$code.php has every text already.\n";
        exit(0);
    }
    $php = (string)file_get_contents($file);
    $at = strrpos($php, '];');
    if ($at === false) {
        fwrite(STDERR, "The end of the array (\"];\") was not found in $file\n");
        exit(1);
    }
    $add = "\n    // New texts, " . date('Y-m-d') . $entries(array_fill_keys(array_keys($new), true));
    file_put_contents($file, rtrim(substr($php, 0, $at)) . "\n" . $add . substr($php, $at));
    echo "Added " . count($new) . " texts to $code.php.\n";
    exit(0);
}

$codes = $args ? [$args[0]] : array_values(array_diff(I18n::codes(), ['en']));
foreach ($codes as $code) {
    $file = $langDir . '/' . $code . '.php';
    if ($code === 'en' || !is_file($file)) {
        fwrite(STDERR, "No language file app/lang/$code.php\n");
        exit(1);
    }
    $c = I18nKeys::check(require $file, $code);
    printf("%-4s %5d of %d texts translated (%d%%), %d missing, %d problems, %d no longer used\n", $code, $c['translated'], $c['total'],
        floor($c['translated'] / max(1, $c['total']) * 100), count($c['missing']), count($c['problems']), count($c['unknown']));
    if ($args) {
        if ($c['problems']) echo "\nProblems:\n  " . implode("\n  ", $c['problems']) . "\n";
        if ($c['unknown']) echo "\nTexts the code no longer has (they can go):\n  " . implode("\n  ", $c['unknown']) . "\n";
        if ($c['missing']) echo "\nMissing (shown in English):\n  " . implode("\n  ", $c['missing']) . "\n";
    }
}
