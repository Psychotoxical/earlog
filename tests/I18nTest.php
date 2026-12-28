<?php
declare(strict_types=1);

use App\I18n;

/* Translation: the language of a request, plurals, numbers and dates in French, the three wordings of "your" texts, and every text of
   the translated pages present in the French file. */

/** Runs $fn with the page in $lang, then back to English. */
function in_language(string $lang, callable $fn): void {
    I18n::set($lang);
    try { $fn(); } finally { I18n::set('en'); }
}

test('the language of the browser: the supported one with the highest q, else English', function (): void {
    assert_same('fr', I18n::fromBrowser('fr-FR,fr;q=0.9,en;q=0.8'));
    assert_same('en', I18n::fromBrowser('en-US,fr;q=0.9'));
    // zz: a language Earlog has no file for (not a real one, so the test holds whatever languages app/lang/ gets)
    assert_same('fr', I18n::fromBrowser('zz-ZZ,zz;q=0.9,fr;q=0.5'));
    assert_same('en', I18n::fromBrowser('zz-ZZ,zz;q=0.9'));
    assert_same('en', I18n::fromBrowser('fr;q=0,zz'), 'q=0 means not this one');
    assert_same('en', I18n::fromBrowser(''));
    I18n::set('xx');
    assert_same('en', I18n::lang(), 'an unknown language is English');
});

test('English: the text itself, numbers and plurals as before', function (): void {
    I18n::set('en');
    assert_same('Overview', t('Overview'));
    assert_same('Hello Sam', t('Hello {name}', ['name' => 'Sam']));
    assert_same('1 listen', tn(1, '{n} listen', '{n} listens'));
    assert_same('0 listens', tn(0, '{n} listen', '{n} listens'));
    assert_same('12,345 listens', tn(12345, '{n} listen', '{n} listens'));
    assert_same('1,234.5', num(1234.5, 1));
    assert_same('Mar 1, 2025', ldate('M j, Y', mktime(12, 0, 0, 3, 1, 2025)));
    assert_same('5 listens', count_title(5, 'listen', 'listens'));
    assert_same('2.5', num_plain(2.5));
    assert_same('Monday, December 1, 2025', I18n::ucfirst(ldate('l, F j, Y', mktime(12, 0, 0, 12, 1, 2025))));
    assert_same('Cancel', t('Cancel|undo merge'), 'the English of a text with where it is used');
});

test('French: texts, plurals (0 and 1 singular), numbers and dates', function (): void {
    in_language('fr', function (): void {
        assert_same('Vue d\'ensemble', t('Overview'));
        assert_same('Retour', t('Cancel|undo merge'), 'a text with where it is used, translated apart');
        assert_same('Not translated', t('Not translated'), 'a missing text stays in English');
        assert_same('0 écoute', tn(0, '{n} listen', '{n} listens'));
        assert_same('1 écoute', tn(1, '{n} listen', '{n} listens'));
        assert_same('2 écoutes', tn(2, '{n} listen', '{n} listens'));
        assert_same("12\u{202F}345 écoutes", tn(12345, '{n} listen', '{n} listens'));
        assert_same("1\u{202F}234,5", num(1234.5, 1));
        assert_same('1er mars 2025', ldate('M j, Y', mktime(12, 0, 0, 3, 1, 2025)));
        assert_same('14 févr. 2025', ldate('M j, Y', mktime(12, 0, 0, 2, 14, 2025)));
        assert_same('ven. 14 févr. 2025', ldate('D, M j, Y', mktime(12, 0, 0, 2, 14, 2025)));
        assert_same('décembre 2024', ldate('F Y', mktime(12, 0, 0, 12, 5, 2024)));
        assert_same('5 déc., 09:07', ldate('M j, H:i', mktime(9, 7, 0, 12, 5, 2024)));
        assert_same('2025-02-14', ldate('Y-m-d', mktime(12, 0, 0, 2, 14, 2025)), 'a format with no names is untouched');
        assert_same('5 listens', count_title(5, 'listen', 'listens'), 'count_title() stays English, for the pages not translated yet');
        assert_same('{n} écoutes', I18n::forScripts()['{n} listens'] ?? null, 'the scripts get their texts');
        assert_same('Lundi 1er décembre 2025', I18n::ucfirst(ldate('l, F j, Y', mktime(12, 0, 0, 12, 1, 2025))));
        assert_same('lun. 1er déc.', ldate('D. M d', mktime(12, 0, 0, 12, 1, 2025)));
        assert_same('2,5', num_plain(2.5));
        assert_same('<0,1', num_plain('<0.1'));
    });
    assert_same([], I18n::forScripts(), 'English needs no strings in the scripts');
});

test('"your" texts: own pages, someone\'s profile, a single-account server', function (): void {
    try {
        profile_owner(['id' => 7, 'username' => 'Sam']);
        can_edit(true);
        assert_same('YOUR LISTENING SPACE', your_t('YOUR LISTENING SPACE'));
        in_language('fr', fn() => assert_same('VOTRE ESPACE D\'ÉCOUTE', your_t('YOUR LISTENING SPACE')));
        can_edit(false);
        assert_same("SAM'S LISTENING SPACE", your_t('YOUR LISTENING SPACE'));
        in_language('fr', function (): void {
            assert_same('L\'ESPACE D\'ÉCOUTE DE SAM', your_t('YOUR LISTENING SPACE'), 'a heading in capitals has the name in capitals');
            assert_same('Les dernières écoutes de Sam, mises à jour automatiquement', your_t('Your latest listens, refreshed automatically'));
        });
        profile_owner(['id' => 7, 'username' => 'Sam', 'solo' => true]);
        in_language('fr', fn() => assert_same('Chercher dans les écoutes…', your_t('Search your listens…')));
    } finally {
        can_edit(false);
    }
});

test('every text of the pages and scripts has a French translation', function (): void {
    $fr = require dirname(__DIR__) . '/app/lang/fr.php';
    $missing = [];
    // a text given twice in the file: PHP keeps the last one without a word
    preg_match_all("/^    ('(?:[^'\\\\]|\\\\.)*'|\"(?:[^\"\\\\]|\\\\.)*\")\\s*(?:=>|\\R\\s*=>)/m", (string)file_get_contents(dirname(__DIR__) . '/app/lang/fr.php'), $keys);
    foreach (array_count_values($keys[1]) as $k => $c) if ($c > 1) $missing[] = $k . ' (given ' . $c . ' times in fr.php)';
    $check = \App\I18nKeys::check($fr, 'fr');
    foreach ($check['missing'] as $en) $missing[] = $en . ' (' . \App\I18nKeys::texts()[$en]['file'] . ')';
    foreach (\App\I18nKeys::dates() as $format) {
        if (preg_match('/[MF][^j]*j/', \App\I18n::english($format)) && !isset($fr['@date:' . $format])) {   // the month before the day: French puts it after
            $missing[] = '@date:' . $format . ' (a date format with names, no French order)';
        }
    }
    assert_true(count(\App\I18nKeys::texts()) > 1500, 'the scan finds the texts (' . count(\App\I18nKeys::texts()) . ')');
    assert_same([], $missing, 'texts with no French translation');
});

test('the scripts\' texts are all listed in app/lang/scripts.php, and only those', function (): void {
    $listed = require dirname(__DIR__) . '/app/lang/scripts.php';
    $found = \App\I18nKeys::scripts();
    assert_same([], array_values(array_diff($found, $listed)), 'texts of the scripts missing from scripts.php');
    assert_same([], array_values(array_diff($listed, $found)), 'texts in scripts.php that no script writes any more');
});

test('every language file is sound: its settings, placeholders, no texts the code no longer has', function (): void {
    foreach (\App\I18n::codes() as $code) {
        if ($code === 'en') continue;
        $check = \App\I18nKeys::check(require dirname(__DIR__) . '/app/lang/' . $code . '.php', $code);
        assert_same([], $check['problems'], $code . '.php: problems');
        assert_same([], $check['unknown'], $code . '.php: texts the code no longer has');
    }
});
