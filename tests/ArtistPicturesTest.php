<?php
declare(strict_types=1);

use App\Services\AccountExport;
use App\Services\AccountImport;
use App\Services\ArtistImages;
use App\Services\HistoryImport;

/* Artist pictures from Wikimedia Commons: below the Deezer picture unless picked, shown with their credit, only while artist images
   are on, and moved with an account export. */

/** A JPEG of the given size, in one colour. */
function test_jpeg(int $w, int $h): string {
    $img = imagecreatetruecolor($w, $h);
    imagefill($img, 0, 0, imagecolorallocate($img, 200, 80, 40));
    ob_start(); imagejpeg($img); return (string)ob_get_clean();
}

/** A Deezer picture for this name, as the pictures job leaves it (meta file and image files). */
function test_deezer_picture(string $name): void {
    $dir = ArtistImages::directory();
    $key = ArtistImages::key($name);
    file_put_contents($dir . '/meta/' . $key . '.json', json_encode(['status' => 'ok', 'name' => $name, 'method' => ArtistImages::METHOD]));
    foreach (['', '-250'] as $s) file_put_contents($dir . '/' . $key . $s . '.jpg', test_jpeg(250, 250));
    ArtistImages::forgetIndex();
}

const TEST_CREDIT = ['author' => 'A. Photographer', 'license' => 'CC BY-SA 4.0', 'license_url' => 'https://creativecommons.org/licenses/by-sa/4.0',
    'page' => 'https://commons.wikimedia.org/wiki/File:Band_live.jpg', 'file' => 'Band live.jpg', 'qid' => 'Q1'];

test('Commons pictures: shown with their credit when there is no Deezer picture; Deezer first otherwise, unless picked', function () {
    $db = fresh_db();
    $uid = make_user($db, 'dams');
    HistoryImport::run($db, $uid, [FIXTURES . '/lastfm-recenttracks.json']);
    [$aid, $name] = $db->query('SELECT a.id, a.name FROM listens l JOIN artists a ON a.id = l.artist_id LIMIT 1')->fetch(PDO::FETCH_NUM);
    $aid = (int)$aid;
    ArtistImages::saveSettings($db, true, 5, 500);
    ArtistImages::setViewer($uid);

    $c = ArtistImages::addPicture($db, $aid, null, test_jpeg(800, 600), 'commons', TEST_CREDIT);
    assert_same(null, $db->query("SELECT picture_id FROM artist_picture_picks WHERE artist_id = $aid")->fetchColumn() ?: null, 'found by the job: nobody\'s pick');
    assert_true(str_starts_with((string)ArtistImages::url($db, $name, $aid), '/artist-image/g/'), 'no Deezer picture: the Commons one shows');
    assert_same('A. Photographer', ArtistImages::zoomSet($db, $name, $aid)[0]['credit']['author'] ?? null, 'the zoom window: its credit');
    $items = ArtistImages::galleryFor($db, $name, $aid, $uid)['items'];
    assert_same(['From Wikimedia Commons', 'CC BY-SA 4.0'], [substr($items[0]['label'], 0, 22), $items[0]['credit']['license'] ?? null], 'the picture window: label and credit');
    assert_true($items[0]['removable'], 'anyone may remove it');

    test_deezer_picture($name);
    ArtistImages::setViewer($uid);   // read the gallery again
    assert_true(str_starts_with((string)ArtistImages::url($db, $name, $aid), '/artist-image/' . ArtistImages::key($name)), 'with a Deezer picture: Deezer shows');
    $zoom = ArtistImages::zoomSet($db, $name, $aid);
    assert_same(['deezer', false, true], [$zoom[0]['id'], isset($zoom[0]['credit']), isset($zoom[1]['credit'])], 'the zoom window: Deezer first, without credit; then Commons, with it');

    ArtistImages::setPick($db, $uid, $aid, (int)$c['id']);
    assert_true(str_starts_with((string)ArtistImages::url($db, $name, $aid), '/artist-image/g/'), 'picked: the Commons one shows');

    $other = make_user($db, 'sam');
    ArtistImages::setViewer($other);
    assert_true(str_starts_with((string)ArtistImages::url($db, $name, $aid), '/artist-image/g/'), 'another account without a pick: the most picked one');
    $hand = ArtistImages::addPicture($db, $aid, null, test_jpeg(500, 500), 'upload');
    ArtistImages::setViewer($other);
    assert_same('/artist-image/g/' . $db->query('SELECT file FROM artist_pictures WHERE id = ' . (int)$c['id'])->fetchColumn(), ArtistImages::url($db, $name, $aid), 'one pick beats none: still the Commons one');
    ArtistImages::setPick($db, $uid, $aid, null);
    ArtistImages::setViewer($other);
    assert_same('/artist-image/g/' . $db->query('SELECT file FROM artist_pictures WHERE id = ' . (int)$hand['id'])->fetchColumn(), ArtistImages::url($db, $name, $aid), 'no picks: added by hand, then Deezer, then Commons');

    ArtistImages::saveSettings($db, false, 5, 500);
    $off = new PDO('sqlite:' . getenv('EARLOG_DB'), null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
    ArtistImages::removeGalleryPicture($off, (int)$hand['id'], $uid);
    ArtistImages::setViewer($uid);
    assert_same(null, ArtistImages::url($off, $name, $aid), 'artist images off: neither Deezer nor Commons shows');
    assert_same([], ArtistImages::galleryFor($off, $name, $aid, $uid)['items'], 'nor in the picture window');
});

test('Account export: a Commons picture moves with its credit, and is not added twice', function () {
    $db = fresh_db();
    $uid = make_user($db, 'dams');
    HistoryImport::run($db, $uid, [FIXTURES . '/lastfm-recenttracks.json']);
    $aid = (int)$db->query('SELECT artist_id FROM listens WHERE artist_id IS NOT NULL LIMIT 1')->fetchColumn();
    ArtistImages::setViewer($uid);
    $c = ArtistImages::addPicture($db, $aid, null, test_jpeg(800, 600), 'commons', TEST_CREDIT);
    ArtistImages::setPick($db, $uid, $aid, (int)$c['id']);

    $export = AccountExport::run($db, $uid, true);
    $db2 = fresh_db();
    $uid2 = make_user($db2, 'dams');
    AccountImport::run($db2, $uid2, $export['path']);
    $row = $db2->query('SELECT id, source, user_id, credit FROM artist_pictures')->fetch(PDO::FETCH_ASSOC);
    assert_same(['commons', null], [$row['source'], $row['user_id']], 'source, added by nobody');
    assert_same(TEST_CREDIT, json_decode((string)$row['credit'], true), 'credit');
    assert_same((string)$row['id'], (string)$db2->query("SELECT picture_id FROM artist_picture_picks WHERE user_id = $uid2")->fetchColumn(), 'pick restored');
    AccountImport::run($db2, $uid2, $export['path']);
    assert_same(1, (int)$db2->query('SELECT COUNT(*) FROM artist_pictures')->fetchColumn(), 'imported again: not added twice');
});
