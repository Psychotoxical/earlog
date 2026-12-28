<?php
/**
 * Settings, in tabs (switched in the page, no reload; the open tab is kept in the URL hash and across form posts).
 * The Metadata tab groups the background jobs in two sections (Releases, Artists), one tab per job plus a To review tab. A job's
 * status line, progress bar and log open below it only while it runs (the runner script at the bottom drives each [data-batch-url] row).
 * Forms share one layout: .field (label, input, help), .switch-row (on/off), .form-actions (Save on the right).
 */
$n = static fn($v): string => num((int)$v);
$settingsTabs = array_map('t', ['account' => 'Account', 'theme' => 'Theme', 'scrobbling' => 'Scrobbling', 'metadata' => 'Metadata', 'merges' => 'Merges', 'data' => 'Data']);
$serverUrl = (isset($_SERVER['HTTPS']) ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
$importFiles = $importFiles ?? [];
$lastImports = $lastImports ?? [];
$importSource = $importSource ?? '';
$exports = $exports ?? [];
$fileSize = static fn(int $b): string => $b >= 1048576 ? t('{n} MB', ['n' => num($b / 1048576, 1)]) : t('{n} KB', ['n' => num(max(1, (int)round($b / 1024)))]);
?>
<div class="page-heading">
  <div>
    <p class="eyebrow"><?= e(t('PREFERENCES')) ?></p>
    <h1><?= e(t('Settings')) ?></h1>
    <p class="muted"><?= e(t('Manage your account, scrobbling, metadata and data.')) ?></p>
  </div>
</div>

<?php
$tabItems = [];
foreach ($settingsTabs as $key => $label) {
    $tabItems[$key] = ['#' . $key, $label];
}
$activeTab = 'account';
$tabsLabel = t('Settings');
require __DIR__ . '/partials/tabs.php';
?>
<div class="settings-tabs" data-settings-tabs>

<!-- ============================================================ Account -->
<div class="settings-tab" id="tab-account" data-tab="account">
<section class="panel settings-panel">
  <div class="panel-heading">
    <div>
      <h2><?= e(t('Profile')) ?></h2>
      <p><?= th('Your profile: {link}', ['link' => '<a href="' . e(purl('/')) . '">' . e($serverUrl . purl('/')) . '</a>']) ?></p>
    </div>
  </div>
  <form method="post" action="/settings/visibility">
    <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
    <label class="switch-row">
      <span class="switch-text">
        <strong><?= e(t('Public profile')) ?></strong>
        <small><?= e(t('On: anyone with the link can browse your listens, library and timeline (read only). Off: only you. Settings are never shown. Search engines are always asked not to index profiles.')) ?></small>
      </span>
      <input class="switch" type="checkbox" name="public" value="1" <?= !empty($profilePublic) ? 'checked' : '' ?>>
    </label>
    <div class="form-actions">
      <button class="button primary" type="submit"><?= e(t('Save')) ?></button>
    </div>
  </form>
</section>

<section class="panel settings-panel">
  <div class="panel-heading">
    <div>
      <h2><?= e(t('Language')) ?></h2>
      <p><?= e(t('The language of your pages. Automatic follows your browser; visitors of your profile see it in their own browser\'s language.')) ?></p>
    </div>
  </div>
  <form method="post" action="/settings/language">
    <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
    <div class="field">
      <label class="field-label" for="acc-language"><?= e(t('Language')) ?></label>
      <select class="field-input" id="acc-language" name="language">
        <option value=""<?= ($languageSaved ?? '') === '' ? ' selected' : '' ?>><?= e(t('Automatic (the browser\'s language)')) ?></option>
        <?php foreach (\App\I18n::languages() as $code => $langName): ?>
        <option value="<?= e($code) ?>" lang="<?= e($code) ?>"<?= ($languageSaved ?? '') === $code ? ' selected' : '' ?>><?= e($langName) ?></option>
        <?php endforeach; ?>
      </select>
      <span class="field-help"><?= e(t('Every page is translated. The help pages are in English.')) ?></span>
    </div>
    <div class="form-actions">
      <button class="button primary" type="submit"><?= e(t('Save')) ?></button>
    </div>
  </form>
</section>

<section class="panel settings-panel">
  <div class="panel-heading">
    <div>
      <h2><?= e(t('Account')) ?></h2>
      <p><?= e(t('Your user name and email. You can sign in with either.')) ?></p>
    </div>
  </div>
  <form method="post" action="/settings/profile">
    <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
    <div class="field">
      <label class="field-label" for="acc-username"><?= e(t('Username')) ?></label>
      <input class="field-input" id="acc-username" name="username" autocomplete="username" minlength="2" maxlength="32" pattern="<?= e(USERNAME_PATTERN) ?>" title="<?= e(t(USERNAME_RULE)) ?>" spellcheck="false" autocapitalize="off" required value="<?= e($user['username']) ?>">
      <span class="field-help"><?= e(t('2 to 32 letters, numbers, dots, dashes or underscores. Your API token keeps working after a change, and links to your profile under the old name lead to the new one.')) ?></span>
    </div>
    <div class="field">
      <label class="field-label" for="acc-email"><?= e(t('Email')) ?></label>
      <input class="field-input" id="acc-email" name="email" type="email" autocomplete="email" required value="<?= e($user['email']) ?>">
    </div>
    <div class="field">
      <label class="field-label" for="acc-current"><?= e(t('Current password')) ?></label>
      <input class="field-input" id="acc-current" name="current_password" type="password" autocomplete="current-password" required>
      <span class="field-help"><?= e(t('Needed to save any change.')) ?></span>
    </div>
    <div class="form-actions">
      <button class="button primary" type="submit"><?= e(t('Save account details')) ?></button>
    </div>
  </form>
</section>

<section class="panel settings-panel">
  <div class="panel-heading">
    <div>
      <h2><?= e(t('Password')) ?></h2>
      <p><?= e(t('At least 10 characters. Type the new one twice.')) ?></p>
    </div>
  </div>
  <form method="post" action="/settings/password" data-password-form>
    <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
    <input type="text" name="username" autocomplete="username" value="<?= e($user['username']) ?>" hidden>
    <div class="field">
      <label class="field-label" for="pw-current"><?= e(t('Current password')) ?></label>
      <input class="field-input" id="pw-current" name="current_password" type="password" autocomplete="current-password" required>
    </div>
    <div class="field-row">
      <div class="field">
        <label class="field-label" for="pw-new"><?= e(t('New password')) ?></label>
        <input class="field-input" id="pw-new" name="new_password" type="password" autocomplete="new-password" minlength="<?= PASSWORD_MIN ?>" maxlength="<?= PASSWORD_MAX ?>" required>
      </div>
      <div class="field">
        <label class="field-label" for="pw-confirm"><?= e(t('New password again')) ?></label>
        <input class="field-input" id="pw-confirm" name="new_password_confirm" type="password" autocomplete="new-password" minlength="<?= PASSWORD_MIN ?>" maxlength="<?= PASSWORD_MAX ?>" required>
        <span class="field-help" data-password-match aria-live="polite"></span>
      </div>
    </div>
    <div class="form-actions">
      <button class="button primary" type="submit"><?= e(t('Change password')) ?></button>
    </div>
  </form>
</section>
</div>

<!-- ============================================================ Theme -->
<div class="settings-tab" id="tab-theme" data-tab="theme">
<section class="panel settings-panel">
  <div class="panel-heading">
    <div>
      <h2><?= e(t('Theme')) ?></h2>
      <p><?= th('The colours and corners of your pages, also as visitors see your profile. Changes show here as you make them; {save} keeps them. A dot marks a colour you changed from the chosen theme; ↺ puts it back.', ['save' => '<strong>' . e(t('Save theme')) . '</strong>']) ?></p>
    </div>
  </div>
  <form method="post" action="/settings/theme" data-theme-form>
    <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="vars[color-scheme]" value="<?= e($themeScheme ?? 'dark') ?>" data-theme-scheme>
    <input type="hidden" name="vars[preset]" value="<?= e($themePreset ?? '') ?>" data-theme-preset-name>
    <div class="field theme-preset">
      <label class="field-label" for="theme-preset"><?= e(t('Theme')) ?></label>
      <select class="field-input" id="theme-preset" data-theme-preset data-presets="<?= e((string)json_encode($themePresets ?? [], JSON_UNESCAPED_SLASHES)) ?>">
        <option value="__default"<?= ($themePreset ?? '') === '' ? ' selected' : '' ?>><?= e(t('Earlog (original, dark)')) ?></option>
        <?php foreach (['dark' => t('Dark'), 'light' => t('Light')] as $sc => $label): ?>
        <optgroup label="<?= e($label) ?>">
          <?php foreach (($themePresets ?? []) as $pname => $pr): if ($pr['scheme'] !== $sc) continue; ?>
          <option value="<?= e($pname) ?>"<?= ($themePreset ?? '') === $pname ? ' selected' : '' ?>><?= e($pname) ?></option>
          <?php endforeach; ?>
        </optgroup>
        <?php endforeach; ?>
      </select>
      <span class="field-help"><?= e(t('Picking one fills in the colours below (corners stay as they are). Adjust anything, then Save theme.')) ?></span>
    </div>
    <?php foreach (($themeFields ?? []) as $group => $vars): ?>
    <h3 class="theme-group"><?= e(t($group)) ?></h3>
    <div class="theme-list">
      <?php foreach ($vars as $var => $f): $id = 'theme' . str_replace('-', '_', $var); ?>
      <div class="theme-row<?= $f['value'] !== $f['base'] ? ' is-changed' : '' ?>" data-theme-var="<?= e($var) ?>" data-type="<?= e($f['type']) ?>" data-default="<?= e($f['default']) ?>" data-base="<?= e($f['base']) ?>">
        <label class="theme-label" for="<?= e($id) ?>"><code><?= e($var) ?></code><span><?= e($f['help'] === '' ? '' : t($f['help'])) ?></span></label>
        <div class="theme-inputs">
          <?php if ($f['type'] === 'length'): ?>
            <input class="field-input theme-num" id="<?= e($id) ?>" type="number" min="0" max="40" step="1" value="<?= e((string)(float)$f['value']) ?>" data-theme-num aria-label="<?= e(t('{name} in pixels', ['name' => $var])) ?>"><span class="theme-unit">px</span>
            <input type="hidden" name="vars[<?= e($var) ?>]" value="<?= e($f['value']) ?>" data-theme-value>
          <?php else: ?>
            <input class="theme-picker" type="color" value="#000000" data-theme-picker aria-label="<?= e(t('Pick {name}', ['name' => $var])) ?>">
            <?php if ($f['type'] === 'alpha'): ?><input class="theme-alpha" type="range" min="0" max="1" step="0.005" value="1" data-theme-alpha aria-label="<?= e(t('Opacity of {name}', ['name' => $var])) ?>" title="<?= e(t('Opacity')) ?>"><?php endif; ?>
            <input class="field-input theme-text" id="<?= e($id) ?>" name="vars[<?= e($var) ?>]" value="<?= e($f['value']) ?>" spellcheck="false" autocomplete="off" data-theme-value>
          <?php endif; ?>
          <button class="button subtle small theme-reset" type="button" data-theme-reset title="<?= e(t('Back to the theme\'s value ({value})', ['value' => $f['base']])) ?>" aria-label="<?= e(t('Reset {name}', ['name' => $var])) ?>">↺</button>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endforeach; ?>
    <div class="form-actions">
      <span class="field-help"><?= th('Colours as {hex}, see-through ones as {rgba}; corners 0 to 40 px.', ['hex' => '<code>#rrggbb</code>', 'rgba' => '<code>' . e(t('rgba(r,g,b,opacity)')) . '</code>']) ?></span>
      <button class="button subtle" type="submit" name="reset" value="1" formnovalidate onclick="return confirm(<?= e((string)json_encode(t('Put every colour and corner back to its default?'), JSON_UNESCAPED_UNICODE)) ?>);"><?= e(t('Reset all to default')) ?></button>
      <button class="button primary" type="submit"><?= e(t('Save theme')) ?></button>
    </div>
  </form>
</section>
</div>
<script>
/* Theme tab: every row keeps its picker, opacity slider, text field (or px number) in step, and previews the value on this page
 * (an inline style on <html>, above the saved theme). Saving posts the text / hidden fields; the server keeps what differs from the defaults. */
(function () {
  'use strict';
  var form = document.querySelector('[data-theme-form]');
  if (!form) return;
  var root = document.documentElement;
  var hex = function (n) { return ('0' + Math.max(0, Math.min(255, n | 0)).toString(16)).slice(-2); };
  function parse(v) {   // -> {r,g,b,a} or null
    v = (v || '').trim().toLowerCase();
    var m = v.match(/^#([0-9a-f]{3})$/);
    if (m) v = '#' + m[1][0] + m[1][0] + m[1][1] + m[1][1] + m[1][2] + m[1][2];
    m = v.match(/^#([0-9a-f]{2})([0-9a-f]{2})([0-9a-f]{2})$/);
    if (m) return { r: parseInt(m[1], 16), g: parseInt(m[2], 16), b: parseInt(m[3], 16), a: 1 };
    m = v.match(/^rgba\(\s*(\d{1,3})\s*,\s*(\d{1,3})\s*,\s*(\d{1,3})\s*,\s*(\d*\.?\d+)\s*\)$/);
    if (m && +m[1] < 256 && +m[2] < 256 && +m[3] < 256 && +m[4] <= 1) return { r: +m[1], g: +m[2], b: +m[3], a: +m[4] };
    return null;
  }
  function format(c, type) {
    if (type === 'alpha') return 'rgba(' + c.r + ',' + c.g + ',' + c.b + ',' + (+c.a.toFixed(3)) + ')';
    return '#' + hex(c.r) + hex(c.g) + hex(c.b);
  }
  var setters = {};   // var name -> function(value) that fills a row, used by the theme dropdown
  form.querySelectorAll('[data-theme-var]').forEach(function (row) {
    var name = row.getAttribute('data-theme-var'), type = row.getAttribute('data-type');
    var base = function () { return row.getAttribute('data-base'); };   // the chosen theme's value: the dot and ↺ compare with it
    var value = row.querySelector('[data-theme-value]'), picker = row.querySelector('[data-theme-picker]');
    var alpha = row.querySelector('[data-theme-alpha]'), num = row.querySelector('[data-theme-num]');
    function preview() {
      row.classList.toggle('is-changed', value.value.trim().toLowerCase() !== base().toLowerCase());
      if (type === 'length' || parse(value.value)) root.style.setProperty(name, value.value.trim());
      row.classList.toggle('is-invalid', type !== 'length' && !parse(value.value));
    }
    function syncControls() {   // text -> picker and slider
      var c = parse(value.value);
      if (!c) return;
      if (picker) picker.value = '#' + hex(c.r) + hex(c.g) + hex(c.b);
      if (alpha) alpha.value = c.a;
    }
    function fromControls() {   // picker / slider -> text
      var c = parse(picker.value);
      if (alpha) c.a = +alpha.value;
      value.value = format(c, type);
      preview();
    }
    if (type === 'length') {
      num.addEventListener('input', function () { value.value = (num.value === '' ? 0 : Math.min(40, Math.max(0, +num.value))) + 'px'; preview(); });
    } else {
      syncControls();
      picker.addEventListener('input', fromControls);
      if (alpha) alpha.addEventListener('input', fromControls);
      value.addEventListener('input', function () { syncControls(); preview(); });
    }
    setters[name] = function (v) {
      value.value = v;
      if (num) num.value = parseFloat(v); else syncControls();
      preview();
    };
    row.querySelector('[data-theme-reset]').addEventListener('click', function () {
      setters[name](base());
    });
  });

  // The theme dropdown fills every colour row (and the page's colour scheme); corners are left as they are. Nothing is saved yet.
  var select = form.querySelector('[data-theme-preset]'), scheme = form.querySelector('[data-theme-scheme]');
  var presetName = form.querySelector('[data-theme-preset-name]');
  var presets = JSON.parse(select.getAttribute('data-presets') || '{}');
  select.addEventListener('change', function () {
    var key = select.value;
    if (!key) return;
    var p = key === '__default' ? { scheme: 'dark', vars: {} } : presets[key];
    if (!p) return;
    form.querySelectorAll('[data-theme-var]').forEach(function (row) {
      if (row.getAttribute('data-type') === 'length') return;
      var name = row.getAttribute('data-theme-var'), v = p.vars[name] || row.getAttribute('data-default');
      row.setAttribute('data-base', v);
      row.querySelector('[data-theme-reset]').title = earlogT('Back to the theme\'s value ({value})', { value: v });
      setters[name](v);
    });
    presetName.value = key === '__default' ? '' : key;
    scheme.value = p.scheme;
    root.style.colorScheme = p.scheme;
  });
})();
</script>

<!-- ============================================================ Scrobbling -->
<div class="settings-tab" id="tab-scrobbling" data-tab="scrobbling">
<section class="panel settings-panel">
  <div class="panel-heading">
    <div>
      <h2><?= e(t('Connect a scrobbler')) ?></h2>
      <p><?= e(t('Point a ListenBrainz-compatible client at this server with your API token.')) ?></p>
    </div>
  </div>
  <?php if ($token): ?>
  <div class="token-warning">
    <strong><?= e(t('Copy your new token now.')) ?></strong>
    <p><?= e(t('For security, it will not be shown again after you leave this page.')) ?></p>
    <code id="api-token"><?= e($token) ?></code>
    <button class="button subtle small" type="button" data-copy="#api-token"><?= e(t('Copy token')) ?></button>
  </div>
  <?php endif; ?>
  <dl class="copy-list">
    <dt><?= e(t('Server URL')) ?></dt>
    <dd><code id="conn-url"><?= e($serverUrl) ?></code><button class="button subtle small" type="button" data-copy="#conn-url"><?= e(t('Copy')) ?></button></dd>
    <dt><?= e(t('API endpoint')) ?></dt>
    <dd><code id="conn-endpoint"><?= e($serverUrl . '/1/submit-listens') ?></code><button class="button subtle small" type="button" data-copy="#conn-endpoint"><?= e(t('Copy')) ?></button></dd>
    <dt>Authorization</dt>
    <dd><code>Token YOUR_API_TOKEN</code></dd>
  </dl>
  <form method="post" action="/settings/token" data-confirm="<?= e(t('Regenerate your API token? Scrobblers using the current one stop working until you give them the new one.')) ?>">
    <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
    <div class="form-actions">
      <span class="field-help"><?= e($token ? t('Your new token is shown above.') : t('Your token is stored as a password hash and cannot be shown again; regenerate it to get a new one.')) ?></span>
      <button class="button subtle" type="submit"><?= e(t('Regenerate API token')) ?></button>
    </div>
  </form>
</section>

<section class="panel settings-panel">
  <div class="panel-heading">
    <div>
      <h2><?= e(t('ListenBrainz relay')) ?></h2>
      <p><?= e(t('Forward new scrobbles from this account to your ListenBrainz profile.')) ?></p>
    </div>
  </div>
  <?php if (!\App\Services\SecretBox::ready()): ?>
  <div class="notice warn">
    <?= th('The relay needs an encryption key for your ListenBrainz token, and this server has none yet. Whoever runs it: run {cmd} and set what it prints as {key} (with Docker, in {compose}), then restart the server (see {help}).', [
        'cmd' => '<code>php scripts/generate-app-key.php</code>', 'key' => '<code>EARLOG_APP_KEY</code>', 'compose' => '<code>docker-compose.yml</code>',
        'help' => '<a href="/docs/scrobblers.html#relay" target="_blank" rel="noopener">' . e(t('Help › Connecting a scrobbler › Forwarding to ListenBrainz')) . '</a>',
    ]) ?>
  </div>
  <?php endif; ?>
  <form method="post" action="/settings/relay">
    <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
    <label class="switch-row">
      <span class="switch-text">
        <strong><?= e(t('Relay to ListenBrainz')) ?></strong>
        <small><?= e($relayConfigured ? t('A ListenBrainz token is saved.') : t('No ListenBrainz token saved yet.')) ?></small>
      </span>
      <input class="switch" type="checkbox" name="relay_enabled" value="1" <?= !empty($relaySettings['enabled']) ? 'checked' : '' ?>>
    </label>
    <div class="field">
      <label class="field-label" for="listenbrainz-token"><?= e(t('ListenBrainz user token')) ?></label>
      <input class="field-input" id="listenbrainz-token" name="listenbrainz_token" type="password" autocomplete="new-password" placeholder="<?= e($relayConfigured ? t('Leave blank to keep the current token') : t('Paste your ListenBrainz token')) ?>">
      <span class="field-help"><?= e(t('Encrypted at rest and never displayed again. The relay uses the official ListenBrainz API.')) ?></span>
    </div>
    <div class="form-actions">
      <button class="button primary" type="submit"><?= e(t('Save relay settings')) ?></button>
    </div>
  </form>
</section>
</div>

<!-- ============================================================ Metadata -->
<?php
/*
 * Two sections, Releases and Artists, each with its jobs in tabs (in the order they build on each other) and a "To review" tab.
 * Each tab shows what it is waiting for: to run (grey), to review (amber), not found or failed (red), or ✓. The runner script
 * keeps the counts live, and "Run all waiting" runs a section's jobs one after the other (Run, never the retry buttons).
 * Without JavaScript every tab is shown, one under the other.
 */
$ago = static function (int $ts): string {
    $d = max(0, time() - $ts);
    if ($d < 60) return t('just now');
    if ($d < 3600) return t('{n} min ago', ['n' => (int)floor($d / 60)]);
    if ($d < 86400) return t('{n} h ago', ['n' => (int)floor($d / 3600)]);
    return t('on {date}', ['date' => ldate('M j, H:i', $ts)]);
};
/* One tab button. $badges: [kind => [count, label]] with kind run / review / error; $off: the job is switched off. */
$subtab = static function (string $id, string $label, array $badges, bool $off = false) use ($n): string {
    $out = '<button type="button" class="subtab" role="tab" id="' . e($id) . '-tab" aria-controls="' . e($id) . '" aria-selected="false" data-subtab="' . e($id) . '">'
        . '<span class="subtab-label">' . e(t($label)) . '</span><span class="subtab-badges">';
    $any = false;
    foreach (['run', 'review', 'error'] as $kind) {
        if (!isset($badges[$kind])) continue;
        [$count, $what] = $badges[$kind];
        $any = $any || $count > 0;
        $out .= '<span class="count is-' . $kind . '" data-badge="' . $kind . '" data-label="' . e(t($what)) . '" title="' . e($n($count) . ' ' . t($what)) . '"' . ($count > 0 ? '' : ' hidden') . '>' . $n($count) . '</span>';
    }
    $out .= $off ? '<span class="subtab-off">' . e(t('off')) . '</span>' : '<span class="subtab-ok" data-badge="ok" title="' . e(t('Nothing waiting')) . '"' . ($any ? ' hidden' : '') . '>✓</span>';
    return $out . '</span></button>';
};
/* The totals of a section: the sums of its tabs (kept up to date by the script). */
$totals = static function (array $tabs) use ($n): string {
    $sum = ['run' => 0, 'review' => 0, 'error' => 0];
    foreach ($tabs as $badges) foreach ($badges as $kind => [$count]) $sum[$kind] += $count;
    $labels = ['run' => t('to run'), 'review' => t('to review'), 'error' => t('not found or failed')];
    $out = '';
    foreach ($sum as $kind => $count) {
        $out .= '<span class="count is-' . $kind . '" data-total="' . $kind . '"' . ($count > 0 ? '' : ' hidden') . '><b>' . $n($count) . '</b> ' . e($labels[$kind]) . '</span>';
    }
    return $out . '<span class="subtab-ok" data-total="ok"' . (array_sum($sum) > 0 ? ' hidden' : '') . '>✓ ' . e(t('Nothing waiting')) . '</span>';
};
$imagesOn = !empty($imageSettings['enabled']);
$relTabs = [
    'lookup' => ['run' => [(int)($releaseStats['pending'] ?? 0), 'to look up with “Run”']],
    'unmatched' => ['run' => [(int)($releaseRetryStats['pending'] ?? 0), 'to look up with “Run”'], 'error' => [(int)($releaseRetryStats['not_found'] ?? 0), 'not found']],
    'covers' => ['run' => [(int)$jobStats['pending'], 'to fetch with “Run”'], 'error' => [(int)$jobStats['failed'], 'failed']],
    'logos' => ['run' => [(int)($logoStats['pending'] ?? 0), 'to look up with “Run”'], 'error' => [(int)($logoStats['failed'] ?? 0), 'failed']],
    'review' => ['review' => [(int)($releaseStats['needs_review'] ?? 0), 'to review']],
];
$artTabs = [
    'lookup' => ['run' => [(int)($artistStats['pending'] ?? 0), 'to look up with “Run”']],
    'unmatched' => ['run' => [(int)($artistRetryStats['pending'] ?? 0), 'to look up with “Run”'], 'error' => [(int)($artistRetryStats['not_found'] ?? 0), 'not found']],
    'from-releases' => ['run' => [(int)$fromReleaseStats['pending'], 'to check with “Run”'], 'error' => [(int)$fromReleaseStats['nomatch'], 'not found']],
    'pictures' => $imagesOn ? ['run' => [(int)($imageStats['pending'] ?? 0), 'to look up with “Run”'], 'error' => [(int)$imageStats['errors'], 'errors']] : [],
    'commons' => $imagesOn ? ['run' => [(int)($commonsStats['pending'] ?? 0), 'to look up with “Run”'], 'error' => [(int)($commonsStats['failed'] ?? 0), 'failed']] : [],
    'review' => ['review' => [(int)($artistStats['needs_review'] ?? 0), 'to review']],
];
$auto = $autoStatus ?? ['on' => true, 'last' => null];
?>
<div class="settings-tab" id="tab-metadata" data-tab="metadata">
<section class="panel settings-panel">
  <div class="panel-heading">
    <div>
      <h2><?= e(t('Metadata')) ?></h2>
      <p><?= e(t('MusicBrainz IDs, covers and artist pictures. New scrobbles are looked up by themselves; run a job here for a backlog. What a job could not find is only tried again with its own retry button.')) ?></p>
    </div>
  </div>

  <div class="auto-status <?= $auto['on'] ? 'is-on' : 'is-off' ?>" role="status">
    <span class="auto-dot" aria-hidden="true"></span>
    <div>
      <strong><?= e($auto['on'] ? t('Automatic lookups after each scrobble: On') : t('Automatic lookups after each scrobble: Off')) ?></strong>
      <?php if ($auto['on']): ?>
      <span class="muted"> · <?= e($auto['last'] !== null ? t('last ran {ago}', ['ago' => $ago($auto['last'])]) : t('not run yet (it runs after the next scrobble)')) ?></span>
      <span class="auto-what"><?= e($imagesOn ? t('Covers, release MBIDs, artist MBIDs and label logos, the picture of the artist just played, and Commons pictures, a few seconds after each scrobble.') : t('Covers, release MBIDs, artist MBIDs and label logos (artist pictures too, once they are switched on in Artists › Pictures), a few seconds after each scrobble.')) ?></span>
      <?php else: ?>
      <span class="auto-what"><?= th('This server sets {setting}, so new scrobbles wait for the jobs below (or the command-line workers). Remove that setting from the server\'s environment and restart the web server to turn it back on.', ['setting' => '<code>EARLOG_AUTO_METADATA=0</code>']) ?></span>
      <?php endif; ?>
    </div>
  </div>

  <?php if ((string)\App\Config::env('CONTACT') === ''): ?>
  <div class="notice warn">
    <?= th('MusicBrainz asks every client for a way to reach whoever runs it, and is stricter with anonymous ones. Whoever runs this server can set {setting} to an e-mail address or a URL (see {help}): it is sent in the User-Agent of every MusicBrainz request.', [
        'setting' => '<code>EARLOG_CONTACT</code>',
        'help' => '<a href="/docs/reference.html#configuration" target="_blank" rel="noopener">' . e(t('Help › Reference › Configuration')) . '</a>',
    ]) ?>
  </div>
  <?php endif; ?>
  <?php if (empty($hasScrobbles)): ?>
  <div class="empty-small"><?= e(t('Nothing to look up yet: the jobs appear once you have scrobbles.')) ?></div>
  <?php else: ?>
  <noscript><p class="muted small-text"><?= e(t('JavaScript is required to run the jobs.')) ?></p></noscript>

  <!-- ======================== Releases -->
  <section class="meta-section" data-meta-section="releases" aria-labelledby="meta-releases-title">
    <div class="meta-section-head">
      <h3 id="meta-releases-title"><?= e(t('Releases')) ?></h3>
      <span class="meta-section-totals" data-section-totals><?= $totals($relTabs) ?></span>
      <div class="meta-section-actions">
        <span class="muted small-text" data-run-all-status hidden></span>
        <button class="button primary" type="button" data-run-all data-tip="<?= e(t('Runs Lookup, Unmatched, Covers and Label logos one after the other, for what is waiting. What could not be found or failed is not tried again.')) ?>"><?= e(t('Run all waiting')) ?></button>
        <button class="button" type="button" data-stop-all hidden><?= e(t('Stop')) ?></button>
      </div>
    </div>
    <div class="subtabs" role="tablist" aria-label="<?= e(t('Release jobs')) ?>">
      <?= $subtab('metadata-releases-lookup', 'Lookup', $relTabs['lookup']) ?>
      <?= $subtab('metadata-releases-unmatched', 'Unmatched', $relTabs['unmatched']) ?>
      <?= $subtab('metadata-releases-covers', 'Covers', $relTabs['covers']) ?>
      <?= $subtab('metadata-releases-logos', 'Label logos', $relTabs['logos']) ?>
      <?= $subtab('metadata-releases-review', 'To review', $relTabs['review']) ?>
    </div>

    <div class="subpane" id="metadata-releases-lookup" role="tabpanel" aria-labelledby="metadata-releases-lookup-tab" data-subpane data-run-stat="pending">
    <div class="job batch-panel" data-batch-url="/settings/release-batch" data-csrf="<?= e(csrf_token()) ?>" data-job-name="<?= e(t('Release MBIDs')) ?>">
      <div class="job-head">
        <div class="job-text">
          <strong class="job-name"><?= e(t('Release MBIDs')) ?></strong>
          <span class="job-desc"><?= e(t('Finds the MusicBrainz release of releases without one: from the scrobbles first, then by search. What it cannot find goes to Unmatched; uncertain matches go to To review.')) ?></span>
          <span class="job-stats">
            <span><?= th('{n} of {total} with MBID', ['n' => '<b data-stat="with_mbid">' . $n($releaseStats['with_mbid'] ?? 0) . '</b>', 'total' => '<b data-stat="total">' . $n($releaseStats['total'] ?? 0) . '</b>']) ?></span>
            <span><?= th('{n} without', ['n' => '<b data-stat="without">' . $n($releaseStats['without'] ?? 0) . '</b>']) ?></span>
            <span><?= th('{n} to look up with “Run”', ['n' => '<b data-stat="pending">' . $n($releaseStats['pending'] ?? 0) . '</b>']) ?></span>
            <span><?= th('{n} to review', ['n' => '<b data-stat="needs_review">' . $n($releaseStats['needs_review'] ?? 0) . '</b>']) ?></span>
          </span>
        </div>
        <div class="button-group job-actions" role="group" aria-label="<?= e(t('Release MBIDs')) ?>">
          <button class="button" type="button" data-action="run"><?= e(t('Run')) ?></button>
          <button class="button" type="button" data-action="resume" hidden><?= e(t('Resume')) ?></button>
          <button class="button" type="button" data-action="stop" hidden><?= e(t('Stop')) ?></button>
          <button class="button" type="button" data-action="hide" hidden><?= e(t('Hide log')) ?></button>
        </div>
      </div>
      <div class="batch-status muted small-text" role="status" aria-live="polite" hidden></div>
      <progress class="batch-progress" hidden></progress>
      <div class="batch-log" role="log" hidden></div>
    </div>
    </div>

    <div class="subpane" id="metadata-releases-unmatched" role="tabpanel" aria-labelledby="metadata-releases-unmatched-tab" data-subpane data-run-stat="pending" data-error-stat="not_found">
    <div class="job batch-panel" data-batch-url="/settings/release-retry-batch" data-csrf="<?= e(csrf_token()) ?>" data-job-name="<?= e(t('Unmatched releases')) ?>">
      <div class="job-head">
        <div class="job-text">
          <strong class="job-name"><?= e(t('Unmatched releases')) ?></strong>
          <span class="job-desc"><?= e(t('Searches again for the releases Release MBIDs could not find: among all the releases of their artist on MusicBrainz, with looser title rules (format words such as 7" or LP, “s/t”, splits, cut-off titles). Uncertain matches go to To review.')) ?></span>
          <span class="job-stats">
            <span><?= th('{n} to look up with “Run”', ['n' => '<b data-stat="pending">' . $n($releaseRetryStats['pending'] ?? 0) . '</b>']) ?></span>
            <span><?= th('{n} found', ['n' => '<b data-stat="found">' . $n($releaseRetryStats['found'] ?? 0) . '</b>']) ?></span>
            <span><?= th('{n} to review', ['n' => '<b data-stat="review">' . $n($releaseRetryStats['review'] ?? 0) . '</b>']) ?></span>
            <span><?= th('{n} not found', ['n' => '<b data-stat="not_found">' . $n($releaseRetryStats['not_found'] ?? 0) . '</b>']) ?></span>
          </span>
        </div>
        <div class="button-group job-actions" role="group" aria-label="<?= e(t('Unmatched releases')) ?>">
          <button class="button" type="button" data-action="run"><?= e(t('Run')) ?></button>
          <button class="button" type="button" data-action="resume" hidden><?= e(t('Resume')) ?></button>
          <button class="button" type="button" data-action="stop" hidden><?= e(t('Stop')) ?></button>
          <button class="button" type="button" data-action="retry" data-stat-key="not_found" <?= (int)($releaseRetryStats['not_found'] ?? 0) > 0 ? '' : 'hidden' ?>><?= e(t('Check again the ones not found')) ?></button>
          <button class="button" type="button" data-action="hide" hidden><?= e(t('Hide log')) ?></button>
        </div>
      </div>
      <div class="batch-status muted small-text" role="status" aria-live="polite" hidden></div>
      <progress class="batch-progress" hidden></progress>
      <div class="batch-log" role="log" hidden></div>
    </div>
    </div>

    <div class="subpane" id="metadata-releases-covers" role="tabpanel" aria-labelledby="metadata-releases-covers-tab" data-subpane data-run-stat="pending" data-error-stat="failed">
    <div class="job batch-panel" data-batch-url="/settings/metadata-batch" data-csrf="<?= e(csrf_token()) ?>" data-job-name="<?= e(t('Covers and release data')) ?>">
      <div class="job-head">
        <div class="job-text">
          <strong class="job-name"><?= e(t('Covers and release data')) ?></strong>
          <span class="job-desc"><?= e(t('Fetches the release data and the cover of every release that has an MBID (MusicBrainz and the Cover Art Archive).')) ?></span>
          <span class="job-stats">
            <span><?= th('{n} done', ['n' => '<b data-stat="done">' . $n($jobStats['done']) . '</b>']) ?></span>
            <span><?= th('{n} to fetch with “Run”', ['n' => '<b data-stat="pending">' . $n($jobStats['pending']) . '</b>']) ?></span>
            <span><?= th('{n} failed', ['n' => '<b data-stat="failed">' . $n($jobStats['failed']) . '</b>']) ?></span>
          </span>
        </div>
        <div class="button-group job-actions" role="group" aria-label="<?= e(t('Covers and release data')) ?>">
          <button class="button" type="button" data-action="run"><?= e(t('Run')) ?></button>
          <button class="button" type="button" data-action="resume" hidden><?= e(t('Resume')) ?></button>
          <button class="button" type="button" data-action="stop" hidden><?= e(t('Stop')) ?></button>
          <button class="button" type="button" data-action="retry" data-stat-key="failed" <?= (int)$jobStats['failed'] > 0 ? '' : 'hidden' ?>><?= e(t('Retry failed')) ?></button>
          <button class="button" type="button" data-action="hide" hidden><?= e(t('Hide log')) ?></button>
        </div>
      </div>
      <?php if (!empty($recentErrors)): $total = max((int)($jobErrorTotal ?? 0), count($recentErrors)); ?>
      <details class="job-details">
        <summary>⚠ <?= e(tn($total, '{n} recent error', '{n} recent errors')) ?><?= $total > count($recentErrors) ? ' ' . e(t('(latest {n} listed)', ['n' => count($recentErrors)])) : '' ?></summary>
        <ul class="job-list">
          <?php foreach ($recentErrors as $e): ?>
          <li><?= e($e['release_mbid']) ?>: <?= e($e['last_error']) ?> <?= e(t('(attempts: {n}, status: {status})', ['n' => (int)$e['attempts'], 'status' => $e['status']])) ?></li>
          <?php endforeach; ?>
        </ul>
      </details>
      <?php endif; ?>
      <div class="batch-status muted small-text" role="status" aria-live="polite" hidden></div>
      <progress class="batch-progress" hidden></progress>
      <div class="batch-log" role="log" hidden></div>
    </div>
    </div>

    <div class="subpane" id="metadata-releases-logos" role="tabpanel" aria-labelledby="metadata-releases-logos-tab" data-subpane data-run-stat="pending" data-error-stat="failed">
    <div class="job batch-panel" data-batch-url="/settings/label-logos-batch" data-csrf="<?= e(csrf_token()) ?>" data-job-name="<?= e(t('Label logos')) ?>">
      <div class="job-head">
        <div class="job-text">
          <strong class="job-name"><?= e(t('Label logos')) ?></strong>
          <span class="job-desc"><?= e(t('Looks for each label’s logo on Wikidata (through its MusicBrainz page) and keeps it for the label page. A logo you picked by hand is never replaced. Labels without a MusicBrainz id are skipped.')) ?></span>
          <span class="job-stats">
            <span><?= th('{n} logos', ['n' => '<b data-stat="found">' . $n($logoStats['found'] ?? 0) . '</b>']) ?></span>
            <span><?= th('{n} checked', ['n' => '<b data-stat="done">' . $n($logoStats['done'] ?? 0) . '</b>']) ?></span>
            <span><?= th('{n} to look up with “Run”', ['n' => '<b data-stat="pending">' . $n($logoStats['pending'] ?? 0) . '</b>']) ?></span>
            <span><?= th('{n} failed', ['n' => '<b data-stat="failed">' . $n($logoStats['failed'] ?? 0) . '</b>']) ?></span>
          </span>
        </div>
        <div class="button-group job-actions" role="group" aria-label="<?= e(t('Label logos')) ?>">
          <button class="button" type="button" data-action="run"><?= e(t('Run')) ?></button>
          <button class="button" type="button" data-action="resume" hidden><?= e(t('Resume')) ?></button>
          <button class="button" type="button" data-action="stop" hidden><?= e(t('Stop')) ?></button>
          <button class="button" type="button" data-action="retry" data-stat-key="failed" <?= (int)($logoStats['failed'] ?? 0) > 0 ? '' : 'hidden' ?>><?= e(t('Retry failed')) ?></button>
          <button class="button" type="button" data-action="hide" hidden><?= e(t('Hide log')) ?></button>
        </div>
      </div>
      <div class="batch-status muted small-text" role="status" aria-live="polite" hidden></div>
      <progress class="batch-progress" hidden></progress>
      <div class="batch-log" role="log" hidden></div>
    </div>
    </div>

    <div class="subpane" id="metadata-releases-review" role="tabpanel" aria-labelledby="metadata-releases-review-tab" data-subpane data-review-stat="needs_review">
<?php $reviewKind = 'releases'; $reviewItems = $reviewReleases ?? []; require __DIR__ . '/partials/review-list.php'; ?>
    </div>
  </section>

  <!-- ======================== Artists -->
  <section class="meta-section" data-meta-section="artists" aria-labelledby="meta-artists-title">
    <div class="meta-section-head">
      <h3 id="meta-artists-title"><?= e(t('Artists')) ?></h3>
      <span class="meta-section-totals" data-section-totals><?= $totals($artTabs) ?></span>
      <div class="meta-section-actions">
        <span class="muted small-text" data-run-all-status hidden></span>
        <button class="button primary" type="button" data-run-all data-tip="<?= e($imagesOn ? t('Runs Lookup, Unmatched, From releases, Pictures and Commons one after the other, for what is waiting. What could not be found or failed is not tried again.') : t('Runs Lookup, Unmatched and From releases one after the other, for what is waiting. What could not be found or failed is not tried again.')) ?>"><?= e(t('Run all waiting')) ?></button>
        <button class="button" type="button" data-stop-all hidden><?= e(t('Stop')) ?></button>
      </div>
    </div>
    <div class="subtabs" role="tablist" aria-label="<?= e(t('Artist jobs')) ?>">
      <?= $subtab('metadata-artists-lookup', 'Lookup', $artTabs['lookup']) ?>
      <?= $subtab('metadata-artists-unmatched', 'Unmatched', $artTabs['unmatched']) ?>
      <?= $subtab('metadata-artists-from-releases', 'From releases', $artTabs['from-releases']) ?>
      <?= $subtab('metadata-artists-pictures', 'Pictures', $artTabs['pictures'], !$imagesOn) ?>
      <?= $subtab('metadata-artists-commons', 'Commons', $artTabs['commons'], !$imagesOn) ?>
      <?= $subtab('metadata-artists-review', 'To review', $artTabs['review']) ?>
    </div>

    <div class="subpane" id="metadata-artists-lookup" role="tabpanel" aria-labelledby="metadata-artists-lookup-tab" data-subpane data-run-stat="pending">
    <div class="job batch-panel" data-batch-url="/settings/artist-batch" data-csrf="<?= e(csrf_token()) ?>" data-job-name="<?= e(t('Artist MBIDs')) ?>">
      <div class="job-head">
        <div class="job-text">
          <strong class="job-name"><?= e(t('Artist MBIDs')) ?></strong>
          <span class="job-desc"><?= e(t('Finds the MusicBrainz artist of artists without one, by search. What it cannot find goes to Unmatched; uncertain matches go to To review.')) ?></span>
          <span class="job-stats">
            <span><?= th('{n} of {total} with MBID', ['n' => '<b data-stat="with_mbid">' . $n($artistStats['with_mbid']) . '</b>', 'total' => '<b data-stat="total">' . $n($artistStats['total']) . '</b>']) ?></span>
            <span><?= th('{n} without', ['n' => '<b data-stat="without">' . $n($artistStats['without']) . '</b>']) ?></span>
            <span><?= th('{n} to look up with “Run”', ['n' => '<b data-stat="pending">' . $n($artistStats['pending'] ?? 0) . '</b>']) ?></span>
            <span><?= th('{n} to review', ['n' => '<b data-stat="needs_review">' . $n($artistStats['needs_review'] ?? 0) . '</b>']) ?></span>
          </span>
        </div>
        <div class="button-group job-actions" role="group" aria-label="<?= e(t('Artist MBIDs')) ?>">
          <button class="button" type="button" data-action="run"><?= e(t('Run')) ?></button>
          <button class="button" type="button" data-action="resume" hidden><?= e(t('Resume')) ?></button>
          <button class="button" type="button" data-action="stop" hidden><?= e(t('Stop')) ?></button>
          <button class="button" type="button" data-action="hide" hidden><?= e(t('Hide log')) ?></button>
        </div>
      </div>
      <div class="batch-status muted small-text" role="status" aria-live="polite" hidden></div>
      <progress class="batch-progress" hidden></progress>
      <div class="batch-log" role="log" hidden></div>
    </div>
    </div>

    <div class="subpane" id="metadata-artists-unmatched" role="tabpanel" aria-labelledby="metadata-artists-unmatched-tab" data-subpane data-run-stat="pending" data-error-stat="not_found">
    <div class="job batch-panel" data-batch-url="/settings/artist-retry-batch" data-csrf="<?= e(csrf_token()) ?>" data-job-name="<?= e(t('Unmatched artists')) ?>">
      <div class="job-head">
        <div class="job-text">
          <strong class="job-name"><?= e(t('Unmatched artists')) ?></strong>
          <span class="job-desc"><?= e(t('Searches again for the artists Artist MBIDs could not find: with looser name rules (spaces, punctuation, accents and “The” ignored, aliases, close spellings), then by the tracks and releases you played. Uncertain matches go to To review.')) ?></span>
          <span class="job-stats">
            <span><?= th('{n} to look up with “Run”', ['n' => '<b data-stat="pending">' . $n($artistRetryStats['pending'] ?? 0) . '</b>']) ?></span>
            <span><?= th('{n} found', ['n' => '<b data-stat="found">' . $n($artistRetryStats['found'] ?? 0) . '</b>']) ?></span>
            <span><?= th('{n} to review', ['n' => '<b data-stat="review">' . $n($artistRetryStats['review'] ?? 0) . '</b>']) ?></span>
            <span><?= th('{n} not found', ['n' => '<b data-stat="not_found">' . $n($artistRetryStats['not_found'] ?? 0) . '</b>']) ?></span>
          </span>
        </div>
        <div class="button-group job-actions" role="group" aria-label="<?= e(t('Unmatched artists')) ?>">
          <button class="button" type="button" data-action="run"><?= e(t('Run')) ?></button>
          <button class="button" type="button" data-action="resume" hidden><?= e(t('Resume')) ?></button>
          <button class="button" type="button" data-action="stop" hidden><?= e(t('Stop')) ?></button>
          <button class="button" type="button" data-action="retry" data-stat-key="not_found" <?= (int)($artistRetryStats['not_found'] ?? 0) > 0 ? '' : 'hidden' ?>><?= e(t('Check again the ones not found')) ?></button>
          <button class="button" type="button" data-action="hide" hidden><?= e(t('Hide log')) ?></button>
        </div>
      </div>
      <?php if (!empty($recentArtistErrors)): $total = max((int)($artistErrorTotal ?? 0), count($recentArtistErrors)); ?>
      <details class="job-details">
        <summary>⚠ <?= e(tn($total, '{n} artist without a match yet', '{n} artists without a match yet')) ?><?= $total > count($recentArtistErrors) ? ' ' . e(t('(latest {n} listed)', ['n' => count($recentArtistErrors)])) : '' ?></summary>
        <ul class="job-list">
          <?php foreach ($recentArtistErrors as $e): ?>
          <li><a href="<?= e(artist_href((int)$e['id'], (string)$e['name'])) ?>"><?= e($e['name']) ?></a>: <?= e($e['last_error']) ?></li>
          <?php endforeach; ?>
        </ul>
      </details>
      <?php endif; ?>
      <div class="batch-status muted small-text" role="status" aria-live="polite" hidden></div>
      <progress class="batch-progress" hidden></progress>
      <div class="batch-log" role="log" hidden></div>
    </div>
    </div>

    <div class="subpane" id="metadata-artists-from-releases" role="tabpanel" aria-labelledby="metadata-artists-from-releases-tab" data-subpane data-run-stat="pending" data-error-stat="nomatch">
    <div class="job batch-panel" data-batch-url="/settings/artist-from-releases-batch" data-csrf="<?= e(csrf_token()) ?>" data-job-name="<?= e(t('Artist MBIDs from releases')) ?>">
      <div class="job-head">
        <div class="job-text">
          <strong class="job-name"><?= e(t('Artist MBIDs from releases')) ?></strong>
          <span class="job-desc"><?= e(t('For artists without an MBID whose releases have one: takes the MBID of the credited artist with exactly the same name. Nothing is guessed.')) ?></span>
          <span class="job-stats">
            <span><?= th('{n} to check with “Run”', ['n' => '<b data-stat="pending">' . $n($fromReleaseStats['pending']) . '</b>']) ?></span>
            <span><?= th('{n} found', ['n' => '<b data-stat="filled">' . $n($fromReleaseStats['filled']) . '</b>']) ?></span>
            <span><?= th('{n} not found', ['n' => '<b data-stat="nomatch">' . $n($fromReleaseStats['nomatch']) . '</b>']) ?></span>
          </span>
        </div>
        <div class="button-group job-actions" role="group" aria-label="<?= e(t('Artist MBIDs from releases')) ?>">
          <button class="button" type="button" data-action="run"><?= e(t('Run')) ?></button>
          <button class="button" type="button" data-action="resume" hidden><?= e(t('Resume')) ?></button>
          <button class="button" type="button" data-action="stop" hidden><?= e(t('Stop')) ?></button>
          <button class="button" type="button" data-action="retry" data-stat-key="nomatch" <?= (int)$fromReleaseStats['nomatch'] > 0 ? '' : 'hidden' ?>><?= e(t('Check again the ones not found')) ?></button>
          <button class="button" type="button" data-action="hide" hidden><?= e(t('Hide log')) ?></button>
        </div>
      </div>
      <div class="batch-status muted small-text" role="status" aria-live="polite" hidden></div>
      <progress class="batch-progress" hidden></progress>
      <div class="batch-log" role="log" hidden></div>
    </div>
    </div>

    <div class="subpane" id="metadata-artists-pictures" role="tabpanel" aria-labelledby="metadata-artists-pictures-tab" data-subpane<?= $imagesOn ? ' data-run-stat="pending" data-error-stat="errors"' : '' ?>>
    <?php if ($imagesOn): ?>
    <div class="job batch-panel" data-batch-url="/settings/artist-images-batch" data-csrf="<?= e(csrf_token()) ?>" data-job-name="<?= e(t('Artist pictures')) ?>">
      <div class="job-head">
        <div class="job-text">
          <strong class="job-name"><?= e(t('Artist pictures')) ?></strong>
          <span class="job-desc"><?= e(t('Looks up the artists of your lists on Deezer, most played first, one request every few seconds. Run it again later to continue where it stopped. The artist of each new scrobble gets its picture by itself.')) ?></span>
          <span class="job-stats">
            <span><?= th('{n} of {total} decided', ['n' => '<b data-stat="decided">' . $n($imageStats['decided']) . '</b>', 'total' => '<b data-stat="total">' . $n($imageStats['total']) . '</b>']) ?></span>
            <span><?= th('{n} with a picture', ['n' => '<b data-stat="with_picture">' . $n($imageStats['with_picture']) . '</b>']) ?></span>
            <span><?= th('{n} without', ['n' => '<b data-stat="no_picture">' . $n($imageStats['no_picture']) . '</b>']) ?></span>
            <span><?= th('{n} to look up with “Run”', ['n' => '<b data-stat="pending">' . $n($imageStats['pending'] ?? 0) . '</b>']) ?></span>
            <span><?= th('{n} errors (retried later)', ['n' => '<b data-stat="errors">' . $n($imageStats['errors']) . '</b>']) ?></span>
          </span>
        </div>
        <div class="button-group job-actions" role="group" aria-label="<?= e(t('Artist pictures')) ?>">
          <button class="button" type="button" data-action="run"><?= e(t('Run')) ?></button>
          <button class="button" type="button" data-action="resume" hidden><?= e(t('Resume')) ?></button>
          <button class="button" type="button" data-action="stop" hidden><?= e(t('Stop')) ?></button>
          <button class="button" type="button" data-action="retry" data-stat-key="errors" <?= (int)$imageStats['errors'] > 0 ? '' : 'hidden' ?>><?= e(t('Retry errors')) ?></button>
          <button class="button" type="button" data-action="hide" hidden><?= e(t('Hide log')) ?></button>
        </div>
      </div>
      <div class="batch-status muted small-text" role="status" aria-live="polite" hidden></div>
      <progress class="batch-progress" hidden></progress>
      <div class="batch-log" role="log" hidden></div>
    </div>
    <?php else: ?>
    <div class="job is-off">
      <div class="job-head">
        <div class="job-text">
          <strong class="job-name"><?= e(t('Artist pictures')) ?></strong>
          <span class="job-desc"><?= e(t('Off. Switch artist images on below to look pictures up on Deezer.')) ?></span>
        </div>
      </div>
    </div>
    <?php endif; ?>
    <form class="pictures-settings" method="post" action="/settings/artist-images">
      <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
      <label class="switch-row">
        <span class="switch-text">
          <strong><?= e(t('Artist images')) ?></strong>
          <small><?= e(t('Pictures of artists from Deezer\'s public search, and photos from Wikimedia Commons (the Commons tab), kept on this server. Only the artist\'s name is sent to Deezer, its MusicBrainz id to MusicBrainz and its Wikidata id to Wikimedia; never anything about your account or your listening. Shared by all accounts.')) ?></small>
        </span>
        <input class="switch" type="checkbox" name="artist_images_enabled" value="1" <?= $imagesOn ? 'checked' : '' ?>>
      </label>
      <details class="settings-more">
        <summary><?= e(t('How pictures are chosen')) ?></summary>
        <p><?= e(t('A picture is used only when Deezer\'s artist has exactly the same name (accents, "&"/"and" and a leading "The" are ignored); otherwise there is none, never a guess. Pages never contact Deezer: they only show what is already stored. Pictures are fetched by the job above and, for the artist of each new scrobble, by the automatic lookups. Deezer\'s own API terms apply.')) ?></p>
        <p><?= e(t('A photo from Wikimedia Commons is the one the artist\'s Wikidata page shows. It joins the artist\'s pictures with its author and licence, which show under the artist\'s name whenever it is the picture shown. It shows when the artist has no Deezer picture, or when an account picks it. A picture far from square (a logo, a banner) is not used.')) ?></p>
      </details>
      <div class="field-row">
        <div class="field">
          <label class="field-label" for="ai-pause"><?= e(t('Pause between two requests')) ?></label>
          <input class="field-input" id="ai-pause" name="artist_images_pause" type="number" min="1" max="60" value="<?= (int)($imageSettings['pause'] ?? 5) ?>">
          <span class="field-help"><?= e(t('Seconds, 1 to 60.')) ?></span>
        </div>
        <div class="field">
          <label class="field-label" for="ai-limit"><?= e(t('Daily limit')) ?></label>
          <input class="field-input" id="ai-limit" name="artist_images_daily_limit" type="number" min="1" max="10000" value="<?= (int)($imageSettings['daily_limit'] ?? 500) ?>">
          <span class="field-help"><?= e(t('Requests per day, 1 to 10,000.')) ?></span>
        </div>
      </div>
      <div class="form-actions">
        <button class="button primary" type="submit"><?= e(t('Save artist image settings')) ?></button>
      </div>
    </form>
    </div>

    <div class="subpane" id="metadata-artists-commons" role="tabpanel" aria-labelledby="metadata-artists-commons-tab" data-subpane<?= $imagesOn ? ' data-run-stat="pending" data-error-stat="failed"' : '' ?>>
    <?php if ($imagesOn): ?>
    <div class="job batch-panel" data-batch-url="/settings/artist-commons-batch" data-csrf="<?= e(csrf_token()) ?>" data-job-name="<?= e(t('Commons pictures')) ?>">
      <div class="job-head">
        <div class="job-text">
          <strong class="job-name"><?= e(t('Commons pictures')) ?></strong>
          <span class="job-desc"><?= e(t('Looks for a photo of each artist on Wikimedia Commons (through its MusicBrainz and Wikidata pages) and adds it to the artist’s pictures, with its author and licence. It shows when there is no Deezer picture, or when you pick it. Artists without a MusicBrainz id are skipped.')) ?></span>
          <span class="job-stats">
            <span><?= th('{n} pictures', ['n' => '<b data-stat="found">' . $n($commonsStats['found'] ?? 0) . '</b>']) ?></span>
            <span><?= th('{n} checked', ['n' => '<b data-stat="done">' . $n($commonsStats['done'] ?? 0) . '</b>']) ?></span>
            <span><?= th('{n} to look up with “Run”', ['n' => '<b data-stat="pending">' . $n($commonsStats['pending'] ?? 0) . '</b>']) ?></span>
            <span><?= th('{n} failed', ['n' => '<b data-stat="failed">' . $n($commonsStats['failed'] ?? 0) . '</b>']) ?></span>
          </span>
        </div>
        <div class="button-group job-actions" role="group" aria-label="<?= e(t('Commons pictures')) ?>">
          <button class="button" type="button" data-action="run"><?= e(t('Run')) ?></button>
          <button class="button" type="button" data-action="resume" hidden><?= e(t('Resume')) ?></button>
          <button class="button" type="button" data-action="stop" hidden><?= e(t('Stop')) ?></button>
          <button class="button" type="button" data-action="retry" data-stat-key="failed" <?= (int)($commonsStats['failed'] ?? 0) > 0 ? '' : 'hidden' ?>><?= e(t('Retry failed')) ?></button>
          <button class="button" type="button" data-action="hide" hidden><?= e(t('Hide log')) ?></button>
        </div>
      </div>
      <div class="batch-status muted small-text" role="status" aria-live="polite" hidden></div>
      <progress class="batch-progress" hidden></progress>
      <div class="batch-log" role="log" hidden></div>
    </div>
    <?php else: ?>
    <div class="job is-off">
      <div class="job-head">
        <div class="job-text">
          <strong class="job-name"><?= e(t('Commons pictures')) ?></strong>
          <span class="job-desc"><?= e(t('Off. Switch artist images on in Pictures to look for photos on Wikimedia Commons too.')) ?></span>
        </div>
      </div>
    </div>
    <?php endif; ?>
    </div>

    <div class="subpane" id="metadata-artists-review" role="tabpanel" aria-labelledby="metadata-artists-review-tab" data-subpane data-review-stat="needs_review">
<?php $reviewKind = 'artists'; $reviewItems = $reviewArtists ?? []; require __DIR__ . '/partials/review-list.php'; ?>
    </div>
  </section>
  <?php endif; ?>
</section>
</div>

<!-- ============================================================ Merges -->
<div class="settings-tab" id="tab-merges" data-tab="merges">
<section class="panel settings-panel">
  <div class="panel-heading">
    <div>
      <h2><?= e(t('Merges')) ?></h2>
      <p><?= th('Everything you merged, newest first. {s1} first shows what undoing changes: the listens scrobbled as the merged item go back to it (every listen keeps the names it was scrobbled with), and later scrobbles stay on it. Release and track merges are grouped under the item they went into; the releases and tracks an artist merge moved come back with it. {s2} lists the listens you moved to another release from a day page or a search; undoing a move puts them back where they were.', ['s1' => '<strong>' . e(t('Undo…')) . '</strong>', 's2' => '<strong>' . e(t('Moved listens')) . '</strong>']) ?></p>
    </div>
  </div>
  <div class="merges" data-lazy-src="/merges"><p class="field-help"><?= e(t('Loading…')) ?></p></div>
</section>
</div>

<!-- ============================================================ Data -->
<div class="settings-tab" id="tab-data" data-tab="data">
<section class="panel settings-panel data-panel">
  <div class="panel-heading">
    <div>
      <h2><?= e(t('Listening history')) ?></h2>
      <p><?= e(t('Bring your history in from another service or server, or take it out of this one.')) ?></p>
    </div>
  </div>

  <!-- ======================== Import -->
  <section class="meta-section data-section" aria-labelledby="data-import-title">
  <div class="meta-section-head"><h3 id="data-import-title"><?= e(t('Import')) ?></h3></div>
  <p class="data-section-intro"><?= th('Put the file in the {c1} folder of the server, as downloaded (do not unzip it), then choose where it comes from below. One source at a time.', ['c1' => '<code>import</code>']) ?></p>
  <ul class="import-guide">
    <li><?= th('{s1}: the {c2} of Settings › Export on listenbrainz.org.', ['s1' => '<strong>ListenBrainz</strong>', 'c2' => '<code>.zip</code>']) ?></li>
    <li><?= th('{s1}: Last.fm has no export of its own. On {a2}, enter your Last.fm username, then download the {c3} file.', ['s1' => '<strong>Last.fm</strong>', 'a2' => '<a href="https://lastfmstats.com" target="_blank" rel="noopener">lastfmstats.com</a>', 'c3' => '<code>.json</code>']) ?></li>
    <li><?= th('{s1}: the {c2} of Account › Privacy › Download your data. The {em3} covers all the years of your account, {em4} only the last one.', ['s1' => '<strong>Spotify</strong>', 'c2' => '<code>.zip</code>', 'em3' => '<em>' . e(t('Extended streaming history')) . '</em>', 'em4' => '<em>' . e(t('Account data')) . '</em>']) ?></li>
    <li><?= th('{s1}: the {c2} file written by {c3}.', ['s1' => '<strong>Maloja</strong>', 'c2' => '<code>maloja_export_….json</code>', 'c3' => '<code>maloja export</code>']) ?></li>
    <li><?= th('{s1}: its {c2}.', ['s1' => '<strong>Koito</strong>', 'c2' => '<code>koito_export.json</code>']) ?></li>
    <li><?= th('{s1} and other portable players: the {c2} file at the root of the player\'s disk.', ['s1' => '<strong>Rockbox</strong>', 'c2' => '<code>.scrobbler.log</code>']) ?></li>
    <li><?= th('{s1}: the file of {em2} on another server. It brings the whole account: merges, name edits, settings, pictures…', ['s1' => '<strong>Earlog</strong>', 'em2' => '<em>' . e(t('Export for another Earlog')) . '</em>']) ?></li>
  </ul>
  <?php
  // Files per source; the source chosen first: the one of the last Check / Import, else the only one with files, else the last imported.
  $filesBySource = [];
  foreach (\App\Services\HistoryImport::SOURCES as $key => $label) {
      $filesBySource[$key] = array_values(array_filter($importFiles, static fn(array $f): bool => $f['format'] === $label));
  }
  $unknownFiles = array_values(array_filter($importFiles, static fn(array $f): bool => $f['format'] === null));
  $withFiles = array_keys(array_filter($filesBySource));
  $chosen = in_array($importSource ?? '', $withFiles, true) ? $importSource : null;
  if ($chosen === null && count($withFiles) === 1) $chosen = $withFiles[0];
  if ($chosen === null && $lastImports !== []) {
      uasort($lastImports, static fn(array $a, array $b): int => $b['created_at'] <=> $a['created_at']);
      $recent = (string)array_key_first($lastImports);
      if (in_array($recent, $withFiles, true)) $chosen = $recent;
  }
  ?>
  <?php if ($importFiles === []): ?>
  <p class="field-help"><?= th('No {c1}, {c2}, {c3} or {c4} file in the {c5} folder. Put your export there, then reload this page.', ['c1' => '<code>.zip</code>', 'c2' => '<code>.jsonl</code>', 'c3' => '<code>.json</code>', 'c4' => '<code>.log</code>', 'c5' => '<code>import</code>']) ?></p>
  <?php endif; ?>
  <form method="post" action="/settings/import" data-import-form>
    <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
    <fieldset class="import-sources">
      <legend><?= e(t('Import from')) ?></legend>
      <?php foreach (\App\Services\HistoryImport::SOURCES as $key => $label): $files = $filesBySource[$key]; $last = $lastImports[$key] ?? null; ?>
      <label class="import-source<?= $files === [] ? ' is-empty' : '' ?>">
        <input type="radio" name="source" value="<?= e($key) ?>" required<?= $files === [] ? ' disabled' : '' ?><?= $chosen === $key ? ' checked' : '' ?>>
        <span class="import-source-text">
          <strong><?= e($label) ?></strong>
          <span><?= e($files === [] ? t('No {source} file in the folder', ['source' => $label]) : tn(count($files), '{n} file in the folder', '{n} files in the folder')) ?></span>
          <span class="import-source-last"><?= e($last === null ? t('Not imported yet') : t('Last imported {date}', ['date' => ldate('M j, Y', $last['created_at'])]) . ' · ' . tn((int)$last['imported'], '{n} listen added', '{n} listens added')) ?></span>
        </span>
      </label>
      <?php endforeach; ?>
    </fieldset>
    <?php if ($importFiles !== []): ?>
    <ul class="file-list import-files">
      <?php foreach ($importFiles as $file): ?>
      <li data-format="<?= e((string)array_search($file['format'], \App\Services\HistoryImport::SOURCES, true)) ?>"><code><?= e($file['name']) ?></code><span><?= e($file['format'] ?? t('Format not recognised: not imported')) ?> · <?= e($fileSize($file['size'])) ?> · <?= e(ldate('M j, Y H:i', $file['mtime'])) ?></span></li>
      <?php endforeach; ?>
    </ul>
    <?php endif; ?>
    <div class="form-actions">
      <?php if ($withFiles !== []): ?><span class="field-help"><?= th('Only the files of the chosen source are imported. Listens already in your history (the same track within a minute, or any listen within 10 seconds) are skipped, so a file can be imported again safely. {s1} counts them without importing anything.', ['s1' => '<strong>' . e(t('Check')) . '</strong>']) ?></span><?php endif; ?>
      <button class="button" type="submit" name="check" value="1"<?= $withFiles === [] ? ' disabled' : '' ?>><?= e(t('Check')) ?></button>
      <button class="button primary" type="submit"<?= $withFiles === [] ? ' disabled' : '' ?>><?= e(t('Import')) ?></button>
    </div>
    <p class="import-status" role="status" hidden><span class="meta-spinner"></span><span class="import-status-text"></span><span class="import-status-time">0 s</span></p>
  </form>
  </section>

  <!-- ======================== Export -->
  <section class="meta-section data-section export-panel" aria-labelledby="data-export-title">
  <div class="meta-section-head"><h3 id="data-export-title"><?= e(t('Export')) ?></h3></div>
  <p class="data-section-intro"><?= e(t('Two exports, for two uses. Each file is written here, then kept for download for 24 hours; exporting again replaces it.')) ?></p>
  <?php
  $exportFile = static function (?array $x) use ($fileSize): string {
      if ($x === null) return '';
      return '<ul class="file-list import-files"><li><code>' . e($x['name']) . '</code><span>' . e(tn((int)$x['listens'], '{n} listen', '{n} listens'))
          . ($x['kind'] === 'earlog' ? ' · ' . e($x['pictures'] ? t('with pictures') : t('without downloaded pictures')) : '')
          . ' · ' . e($fileSize($x['size'])) . ' · ' . e(ldate('M j, Y H:i', $x['created_at'])) . ' · ' . e(t('kept until {date}', ['date' => ldate('M j, H:i', $x['created_at'] + \App\Services\HistoryExport::KEEP)])) . '</span></li></ul>';
  };
  $lbExport = $exports['listenbrainz'] ?? null;
  $stExport = $exports['earlog'] ?? null;
  ?>
  <form class="export-kind" method="post" action="/settings/export" data-export-form>
    <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="kind" value="listenbrainz">
    <h4><?= e(t('For another platform')) ?></h4>
    <p class="field-help"><?= th('All your listens as a ListenBrainz export: a {c1} with one {c2} file per month, that ListenBrainz and other services and tools can import. Artists, releases and tracks have the names you see here, with their MusicBrainz IDs; when you renamed or merged one, the name that was scrobbled is kept in {c3} ({c4}, {c5}, {c6}). Listens only: no merges, settings or pictures.', ['c1' => '<code>.zip</code>', 'c2' => '<code>.jsonl</code>', 'c3' => '<code>additional_info</code>', 'c4' => '<code>original_artist_name</code>', 'c5' => '<code>original_release_name</code>', 'c6' => '<code>original_track_name</code>']) ?></p>
    <?= $exportFile($lbExport) ?>
    <div class="form-actions">
      <?php if ($lbExport !== null): ?><a class="button primary" href="/settings/export/download?kind=listenbrainz" download><?= e(t('Download')) ?></a><?php endif; ?>
      <button class="button<?= $lbExport === null ? ' primary' : '' ?>" type="submit"><?= e($lbExport === null ? t('Export for another platform') : t('Export again')) ?></button>
    </div>
    <p class="import-status" role="status" hidden><span class="meta-spinner"></span><span class="import-status-text"></span><span class="import-status-time">0 s</span></p>
  </form>
  <form class="export-kind" method="post" action="/settings/export" data-export-form>
    <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="kind" value="earlog">
    <h4><?= e(t('For another Earlog')) ?></h4>
    <p class="field-help"><?= e(t('Your whole account, to move it to another Earlog server or to keep a copy: every listen as stored, your merges (they can still be undone there), name edits, artist lists and Various Artists marks set by hand, the artists and releases you chose among namesakes, the listens you deleted (so an import never brings them back), your theme and profile visibility, the MusicBrainz IDs and lookups of your artists and releases, your custom covers and the artist pictures you added.')) ?></p>
    <label class="switch-row">
      <span class="switch-text">
        <strong><?= e(t('Include downloaded covers and artist pictures')) ?></strong>
        <small><?= e(t('A bigger file, but the other server has nothing to download again (covers from the Cover Art Archive, pictures from Deezer). Off: it downloads them itself, which takes a while for a big library.')) ?></small>
      </span>
      <input class="switch" type="checkbox" name="pictures" value="1" checked>
    </label>
    <?= $exportFile($stExport) ?>
    <div class="form-actions">
      <?php if ($stExport !== null): ?><a class="button primary" href="/settings/export/download?kind=earlog" download><?= e(t('Download')) ?></a><?php endif; ?>
      <button class="button<?= $stExport === null ? ' primary' : '' ?>" type="submit"><?= e($stExport === null ? t('Export for another Earlog') : t('Export again')) ?></button>
    </div>
    <p class="import-status" role="status" hidden><span class="meta-spinner"></span><span class="import-status-text"></span><span class="import-status-time">0 s</span></p>
    <p class="export-steps-title"><strong><?= e(t('Moving to another Earlog')) ?></strong></p>
    <ol class="export-steps">
      <li><?= th('Here: {s1}, then {s2}. Keep the {c3} as it is (do not unzip it).', ['s1' => '<strong>' . e(t('Export for another Earlog')) . '</strong>', 's2' => '<strong>' . e(t('Download')) . '</strong>', 'c3' => '<code>.zip</code>']) ?></li>
      <li><?= th('On the other server: create your account, and put the {c1} in its {c2} folder.', ['c1' => '<code>.zip</code>', 'c2' => '<code>import</code>']) ?></li>
      <li><?= th('There, in Settings › Data › Import: choose {s1}, click {s2}, then {s3}. For a very big history, {c4} does the same from the command line.', ['s1' => '<strong>Earlog</strong>', 's2' => '<strong>' . e(t('Check')) . '</strong>', 's3' => '<strong>' . e(t('Import')) . '</strong>', 'c4' => '<code>php scripts/import-history.php &lt;username&gt; --source=earlog</code>']) ?></li>
      <li><?= e(t('Connect your scrobblers to the new server, with the token of its Settings; if you forward your listens to ListenBrainz, enter your ListenBrainz token there again.')) ?></li>
    </ol>
    <p class="field-help"><?= e(t('Not in the file: your password, your scrobbler token and your ListenBrainz token (they stay on this server), and the settings of the server itself (artist pictures on or off…). Imported into an account that already has listens, the listens already there are skipped, and what that account already has (its own merges, names…) is kept.')) ?></p>
  </form>
  </section>
</section>

<section class="panel settings-panel danger-zone">
  <div class="panel-heading">
    <div>
      <h2><?= e(t('Danger zone')) ?></h2>
      <p><?= e(t('Actions here cannot be undone.')) ?></p>
    </div>
  </div>
  <form method="post" action="/settings/delete-scrobbles" data-danger-form>
    <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
    <div class="danger-row">
      <div class="switch-text">
        <strong><?= e(t('Delete all your scrobbles')) ?></strong>
        <small><?= e(t('Removes every listen of this account, with your renames, merges, artist lists and defaults. Artists, releases, covers and other accounts are not touched.')) ?></small>
      </div>
    </div>
    <div class="field">
      <label class="field-label" for="danger-confirm"><?= th('Type {c1} to confirm', ['c1' => '<code>DELETE</code>']) ?></label>
      <input class="field-input danger-input" id="danger-confirm" name="confirm" type="text" autocomplete="off" spellcheck="false" placeholder="DELETE">
    </div>
    <div class="form-actions">
      <button class="button danger" type="submit" data-danger-submit disabled><?= e(t('Delete all scrobbles')) ?></button>
    </div>
  </form>
</section>
</div>

</div>

<script>
/* Metadata sections (Releases, Artists): one tab per job. The open tab of each section is remembered for this browser tab; the
 * first time, the first one with something waiting opens. An address such as #metadata-artists-review opens that tab (the
 * Settings tabs script below calls show()). Arrow keys move between the tabs. Without JavaScript every pane is shown. */
window.earlogSubtabs = (function () {
  'use strict';
  var KEY = 'earlog-subtab:';
  function tabsOf(sec) { return Array.prototype.slice.call(sec.querySelectorAll('[data-subtab]')); }
  function select(sec, id, remember) {
    tabsOf(sec).forEach(function (t) {
      var on = t.getAttribute('data-subtab') === id;
      t.setAttribute('aria-selected', on ? 'true' : 'false');
      t.tabIndex = on ? 0 : -1;
      t.classList.toggle('is-active', on);
    });
    Array.prototype.forEach.call(sec.querySelectorAll('[data-subpane]'), function (p) { p.hidden = p.id !== id; });
    if (remember) { try { sessionStorage.setItem(KEY + sec.getAttribute('data-meta-section'), id); } catch (e) { /* not remembered */ } }
  }
  Array.prototype.forEach.call(document.querySelectorAll('[data-meta-section]'), function (sec) {
    var tabs = tabsOf(sec);
    if (!tabs.length) return;
    var saved = null;
    try { saved = sessionStorage.getItem(KEY + sec.getAttribute('data-meta-section')); } catch (e) { saved = null; }
    var busy = tabs.filter(function (t) { return t.querySelector('[data-badge=run]:not([hidden]), [data-badge=review]:not([hidden])'); })[0];
    var first = saved && document.getElementById(saved) ? saved : (busy || tabs[0]).getAttribute('data-subtab');
    select(sec, first, false);
    var list = sec.querySelector('[role=tablist]');
    list.addEventListener('click', function (e) {
      var t = e.target.closest('[data-subtab]');
      if (!t) return;
      select(sec, t.getAttribute('data-subtab'), true);
      history.replaceState(null, '', '#' + t.getAttribute('data-subtab'));
    });
    list.addEventListener('keydown', function (e) {
      var i = tabs.indexOf(document.activeElement);
      if (i < 0) return;
      var j = { ArrowRight: i + 1, ArrowLeft: i - 1, Home: 0, End: tabs.length - 1 }[e.key];
      if (j === undefined) return;
      e.preventDefault();
      var t = tabs[(j + tabs.length) % tabs.length];
      select(sec, t.getAttribute('data-subtab'), true);
      t.focus();
    });
  });
  return {
    show: function (id) {
      var p = document.getElementById(id);
      var sec = p ? p.closest('[data-meta-section]') : null;
      if (sec) select(sec, id, true);
      return !!sec;
    }
  };
})();

/* Settings tabs: all tabs are in the page; this shows one. The open tab follows the URL hash (#metadata...) and is remembered for
 * this browser tab, so a form post (which comes back to /settings) reopens it. Without JavaScript every tab is shown. */
(function () {
  'use strict';
  var root = document.querySelector('[data-settings-tabs]');
  if (!root) return;
  var KEY = 'earlog-settings-tab';
  var panes = Array.prototype.slice.call(root.querySelectorAll('[data-tab]'));
  var links = Array.prototype.slice.call(document.querySelectorAll('.tabs .tab'));
  var names = panes.map(function (p) { return p.getAttribute('data-tab'); });

  // An address inside a tab, such as #merges-release-2895 (a release page links there): the tab opens, then that line.
  var target = null;
  function show(name, push) {
    target = null;
    if (name === 'images') name = 'metadata-artists-pictures';   // the former Artist images tab (old links, remembered tab)
    if (names.indexOf(name) < 0) {
      var tab = names.filter(function (n) { return name.indexOf(n + '-') === 0; })[0];
      if (tab) { target = name; name = tab; } else name = names[0];
    }
    panes.forEach(function (p) { p.hidden = p.getAttribute('data-tab') !== name; });
    links.forEach(function (a) {
      var on = a.getAttribute('href') === '#' + name;
      a.classList.toggle('is-active', on);
      if (on) a.setAttribute('aria-current', 'page'); else a.removeAttribute('aria-current');
    });
    try { sessionStorage.setItem(KEY, name); } catch (e) { /* private mode: not remembered */ }
    if (push && location.hash !== '#' + name) history.replaceState(null, '', '#' + name);
    reveal();
    // A tab whose content is long to build (Merges) loads it the first time it opens.
    var pane = root.querySelector('[data-tab="' + name + '"]');
    var lazy = pane ? pane.querySelector('[data-lazy-src]:not([data-loaded])') : null;
    if (lazy) {
      lazy.setAttribute('data-loaded', '1');
      fetch(lazy.getAttribute('data-lazy-src'), { credentials: 'same-origin', headers: { 'Accept': 'text/html' } })
        .then(function (r) { if (!r.ok) throw new Error('HTTP ' + r.status); return r.text(); })
        .then(function (html) { lazy.innerHTML = html; reveal(); })
        .catch(function (err) { lazy.innerHTML = '<p class="field-help"></p>'; lazy.firstChild.textContent = earlogT('Could not load the list ({error}). Reload the page to try again.', { error: err.message }); });
    }
  }

  function reveal() {
    var el = target ? document.getElementById(target) : null;
    if (!el) return;
    target = null;
    if (el.hasAttribute('data-subpane')) {   // a job's tab in Metadata: open it and bring its section into view
      window.earlogSubtabs.show(el.id);
      var sec = el.closest('[data-meta-section]');
      window.scrollTo(0, sec.getBoundingClientRect().top + window.pageYOffset - 90);
      return;
    }
    var d = el.querySelector('details');
    if (d) d.open = true;
    el.classList.add('is-target');
    // its first line just under the sticky top bar (a group can be long: its start matters)
    window.scrollTo(0, el.getBoundingClientRect().top + window.pageYOffset - 90);
  }

  document.addEventListener('click', function (e) {
    var a = e.target.closest ? e.target.closest('.tabs .tab, [data-tab-link]') : null;
    if (!a) return;
    var name = a.getAttribute('data-tab-link') || (a.getAttribute('href') || '').replace(/^#/, '');
    if (names.indexOf(name) < 0) return;
    e.preventDefault();
    show(name, true);
  });
  window.addEventListener('hashchange', function () { show(location.hash.replace(/^#/, ''), false); });

  var saved = null;
  try { saved = sessionStorage.getItem(KEY); } catch (e) { saved = null; }
  show(location.hash ? location.hash.replace(/^#/, '') : (saved || names[0]), false);
})();

/* Merges tab: filter the list by name (a group of release or track merges opens when one of its lines matches). */
(function () {
  'use strict';
  document.addEventListener('input', function (e) {
    var input = e.target.closest ? e.target.closest('[data-merges-filter]') : null;
    if (!input) return;
    var q = input.value.trim().toLowerCase();
    var box = input.closest('.merges');
    box.querySelectorAll('[data-merges-section]').forEach(function (sec) {
      var shown = 0;
      sec.querySelectorAll(':scope > .merges-list > [data-merge-text]').forEach(function (li) {
        var hit = q === '' || li.getAttribute('data-merge-text').indexOf(q) >= 0;
        li.hidden = !hit;
        if (hit) shown++;
        var d = li.querySelector('details');
        if (d) {
          if (q !== '' && hit) { if (!d.hasAttribute('data-was')) d.setAttribute('data-was', d.open ? '1' : '0'); d.open = true; }
          else if (q === '' && d.hasAttribute('data-was')) { d.open = d.getAttribute('data-was') === '1'; d.removeAttribute('data-was'); }
        }
      });
      sec.hidden = shown === 0;
    });
  });
})();

/* Danger zone: the delete button only works once DELETE is typed (the server checks it too). */
(function () {
  'use strict';
  var form = document.querySelector('[data-danger-form]');
  if (!form) return;
  var input = form.querySelector('input[name=confirm]');
  var button = form.querySelector('[data-danger-submit]');
  function sync() { button.disabled = input.value.trim() !== 'DELETE'; }
  input.addEventListener('input', sync);
  sync();
})();

/* Password: says as you type whether the two new passwords match, and blocks the form until they do (the server checks it too). */
(function () {
  'use strict';
  var form = document.querySelector('[data-password-form]');
  if (!form) return;
  var a = form.querySelector('[name=new_password]'), b = form.querySelector('[name=new_password_confirm]');
  var note = form.querySelector('[data-password-match]');
  function sync() {
    var same = a.value === b.value;
    b.setCustomValidity(b.value !== '' && !same ? earlogT('The two new passwords are not the same.') : '');
    note.textContent = b.value === '' ? '' : (same ? '✓ ' + earlogT('The passwords match.') : earlogT('The passwords are not the same yet.'));
    note.classList.toggle('is-ok', b.value !== '' && same);
  }
  a.addEventListener('input', sync);
  b.addEventListener('input', sync);
})();
</script>

<script>
(function () {
  'use strict';

  var MAX_LINES = 3000;            // log lines kept in the DOM
  var MIN_GAP_MS = 1500;           // minimum time between the STARTS of two requests
  var BACKOFF_START_MS = 3000;     // first back-off delay after HTTP 429/503; doubles each time
  var BACKOFF_MAX_MS = 60000;
  var RETRY_AFTER_MAX_MS = 300000;
  var REQUEST_TIMEOUT_MS = 120000;
  var SYMBOLS = { ok: '\u2713', warn: '\u26A0', error: '\u2717', info: '\u2022' };

  /* ---- Keeping jobs going when the tab is in the background ----
   * Browsers slow the timers of a background tab down to about one a minute after a few minutes, and may unload ("discard",
   * "sleeping tabs") a tab to save memory. So: the waits between requests run on a timer inside a small Web Worker (not slowed
   * down), a running job holds a Web Lock (browsers avoid freezing such a page, and the same job cannot run in two tabs), and
   * each job's position is saved in sessionStorage after every step: if the browser unloads the tab, the job resumes by itself
   * when the tab is loaded again; after an ordinary reload, Resume continues from there. */
  var bgTimer = (function () {
    try {
      var src = 'onmessage=function(e){setTimeout(function(){postMessage(e.data.id)},e.data.ms)}';
      var w = new Worker(URL.createObjectURL(new Blob([src], { type: 'text/javascript' })));
      var cbs = {}, n = 0;
      w.onmessage = function (e) { var f = cbs[e.data]; delete cbs[e.data]; if (f) f(); };
      return {
        set: function (fn, ms) { var id = ++n; cbs[id] = fn; w.postMessage({ id: id, ms: ms }); return id; },
        clear: function (id) { delete cbs[id]; }
      };
    } catch (e) {   // no workers: plain timers
      return { set: function (fn, ms) { return setTimeout(fn, ms); }, clear: function (id) { clearTimeout(id); } };
    }
  })();
  function saved(key) { try { return JSON.parse(sessionStorage.getItem(key) || 'null'); } catch (e) { return null; } }
  function save(key, v) { try { if (v === null) sessionStorage.removeItem(key); else sessionStorage.setItem(key, JSON.stringify(v)); } catch (e) { /* storage full or off */ } }

  function pad(n) { return n < 10 ? '0' + n : '' + n; }
  function clock() { var d = new Date(); return pad(d.getHours()) + ':' + pad(d.getMinutes()) + ':' + pad(d.getSeconds()); }
  function fmt(n) { return earlogNum(n); }   // same grouping as the PHP-rendered counters (7,412 / 7 412)

  /* ---- Log: capped at MAX_LINES, appended once per response, routine lines dropped before error lines ---- */
  function createLog(box) {
    var note = document.createElement('div');
    note.className = 'batch-log-note';
    note.hidden = true;
    var body = document.createElement('div');
    box.appendChild(note);
    box.appendChild(body);
    var entries = [];            // oldest first: { el, err }
    var droppedRoutine = 0, droppedErrors = 0;

    function buildLine(l) {
      var level = l.level || 'info';
      var el = document.createElement('div');
      el.className = 'batch-line batch-' + level;
      var t = document.createElement('span');
      t.className = 'batch-time';
      t.textContent = (SYMBOLS[level] || SYMBOLS.info) + ' ' + clock() + ' ';
      el.appendChild(t);
      if (l.label) {
        if (l.href && /^(https:\/\/|\/(?!\/))/.test(l.href)) {
          var a = document.createElement('a');
          a.href = l.href; a.target = '_blank'; a.rel = 'noopener noreferrer';
          a.textContent = l.label;
          el.appendChild(a);
        } else {
          el.appendChild(document.createTextNode(l.label));
        }
      }
      if (l.text) el.appendChild(document.createTextNode(l.text));
      return el;
    }

    return {
      show: function () { box.hidden = false; },
      append: function (lines) {
        if (!lines.length) return;
        box.hidden = false;
        var stick = box.scrollHeight - box.scrollTop - box.clientHeight < 40;
        var frag = document.createDocumentFragment();
        for (var i = 0; i < lines.length; i++) {
          var el = buildLine(lines[i]);
          frag.appendChild(el);
          entries.push({ el: el, err: lines[i].level === 'error' });
        }
        body.appendChild(frag);

        var excess = entries.length - MAX_LINES;
        if (excess > 0) {
          var drop = [], j;
          for (j = 0; j < entries.length && drop.length < excess; j++) if (!entries[j].err) drop.push(entries[j]);
          for (j = 0; j < entries.length && drop.length < excess; j++) if (entries[j].err) drop.push(entries[j]);
          var set = new Set(drop);
          drop.forEach(function (en) { en.el.remove(); if (en.err) droppedErrors++; else droppedRoutine++; });
          entries = entries.filter(function (en) { return !set.has(en); });
          var parts = [];
          if (droppedRoutine) parts.push(earlogTn(droppedRoutine, '{n} routine line', '{n} routine lines'));
          if (droppedErrors) parts.push(earlogTn(droppedErrors, '{n} error', '{n} errors'));
          note.textContent = '\u26A0 ' + earlogT('Older log lines were dropped ({dropped}). Only the latest {max} lines are kept; errors are kept longest.', { dropped: parts.join(', '), max: fmt(MAX_LINES) });
          note.hidden = false;
        }
        if (stick) box.scrollTop = box.scrollHeight;
      }
    };
  }

  /* ---- One runner per panel ---- */
  var runners = [];

  function createRunner(panel) {
    var url = panel.getAttribute('data-batch-url');
    var csrf = panel.getAttribute('data-csrf');
    function q(sel) { return panel.querySelector(sel); }
    var btn = { run: q('[data-action=run]'), resume: q('[data-action=resume]'), stop: q('[data-action=stop]'), retry: q('[data-action=retry]'), hide: q('[data-action=hide]') };
    var statusEl = q('.batch-status'), bar = q('.batch-progress');
    var logBox = q('.batch-log');
    var log = createLog(logBox);

    var running = false, stopRequested = false, resumable = false;
    var cursor = 0, retryPending = false, lastStart = 0;
    var totals = { ok: 0, failed: 0, review: 0, processed: 0 }, remaining = 0;
    var timer = null, wakeFn = null;
    var stats = {};
    Array.prototype.forEach.call(panel.querySelectorAll('[data-stat]'), function (el) { stats[el.getAttribute('data-stat')] = Number(el.textContent.replace(/[^0-9.-]/g, '')) || 0; });

    function sleep(ms) {
      return new Promise(function (resolve) {
        wakeFn = resolve;
        timer = bgTimer.set(function () { timer = null; wakeFn = null; resolve(); }, ms);
      });
    }
    function wake() {
      if (timer) { bgTimer.clear(timer); timer = null; }
      if (wakeFn) { var f = wakeFn; wakeFn = null; f(); }
    }

    function setUi() {
      btn.run.hidden = running;
      btn.resume.hidden = running || !resumable;
      btn.stop.hidden = !running;
      btn.stop.disabled = stopRequested;
      if (btn.retry) btn.retry.hidden = running || !(Number(stats[btn.retry.getAttribute('data-stat-key')]) > 0);
      if (btn.hide) btn.hide.hidden = running || logBox.hidden;
      panel.dispatchEvent(new CustomEvent('job-state', { bubbles: true, detail: { running: running } }));
    }
    function setStatus(text) { statusEl.hidden = false; statusEl.textContent = text; }
    function setProgress() {
      bar.hidden = false;
      bar.max = Math.max(1, totals.processed + remaining);
      bar.value = totals.processed;
    }
    function summary() {
      return earlogT('{processed} processed · {remaining} remaining · {ok} ok · {failed} failed', { processed: fmt(totals.processed), remaining: fmt(remaining), ok: fmt(totals.ok), failed: fmt(totals.failed) })
        + (totals.review ? ' \u00B7 ' + earlogT('{n} to review', { n: fmt(totals.review) }) : '');
    }
    function updateStats(s) {
      Object.keys(s).forEach(function (k) {
        stats[k] = s[k];
        var el = q('[data-stat=' + k + ']');
        if (el) el.textContent = fmt(s[k]);
      });
      panel.dispatchEvent(new CustomEvent('job-stats', { bubbles: true, detail: s }));
    }
    function delayFor(attempt, retryAfter) {
      var exp = Math.min(BACKOFF_MAX_MS, BACKOFF_START_MS * Math.pow(2, attempt - 1));
      var ra = 0;
      if (retryAfter) {
        var n = Number(retryAfter);
        ra = isFinite(n) ? n * 1000 : Math.max(0, Date.parse(retryAfter) - Date.now()) || 0;
        ra = Math.min(ra, RETRY_AFTER_MAX_MS);
      }
      return Math.max(exp, ra);
    }
    function secs(ms) { return earlogNum(ms / 1000, { maximumFractionDigits: ms % 1000 ? 1 : 0, minimumFractionDigits: ms % 1000 ? 1 : 0 }); }
    function snippet(t) { t = String(t || '').replace(/\s+/g, ' ').trim(); return t.length > 200 ? t.slice(0, 200) + '\u2026' : t; }

    async function post() {
      var body = new URLSearchParams();
      body.set('_csrf', csrf);
      body.set('cursor', String(cursor));
      if (retryPending) body.set('retry', '1');
      var ctrl = new AbortController();
      var to = setTimeout(function () { ctrl.abort(); }, REQUEST_TIMEOUT_MS);
      try {
        var res = await fetch(url, {
          method: 'POST', body: body, credentials: 'same-origin', signal: ctrl.signal,
          headers: { 'Accept': 'application/json', 'X-Requested-With': 'fetch' }
        });
        var text = await res.text();
        return { status: res.status, redirected: res.redirected, retryAfter: res.headers.get('Retry-After'), text: text };
      } finally {
        clearTimeout(to);
      }
    }

    var stateKey = 'earlog-job:' + url;
    var releaseLock = null;
    function persist() { save(stateKey, { cursor: cursor, totals: totals, remaining: remaining, retryPending: retryPending }); }
    // The job's lock: false when the same job already runs in another tab.
    function acquireLock() {
      if (!navigator.locks || !navigator.locks.request) return Promise.resolve(true);
      return new Promise(function (resolve) {
        navigator.locks.request(stateKey, { ifAvailable: true }, function (lock) {
          if (!lock) { resolve(false); return; }
          resolve(true);
          return new Promise(function (r) { releaseLock = r; });
        }).catch(function () { resolve(true); });
      });
    }

    async function start(opts) {
      if (running) return;
      running = true; stopRequested = false; resumable = false;
      setUi();
      if (!(await acquireLock())) {
        running = false; resumable = !opts.fresh;
        setStatus(earlogT('This job is already running in another tab of Earlog. Follow it there, or stop it there first.'));
        setUi();
        return 'locked';
      }
      if (opts.fresh) {
        cursor = 0; totals = { ok: 0, failed: 0, review: 0, processed: 0 }; remaining = 0;
        retryPending = !!opts.retry;
      }
      persist();
      setStatus(earlogT('Starting…'));
      log.append([{ level: 'info', text: opts.fresh ? (opts.retry ? earlogT('Retrying failed items…') : earlogT('Starting…')) : (opts.note || earlogT('Resuming after cursor {cursor}…', { cursor: cursor })) }]);

      var backoffs = 0, reason = 'done', contactHinted = false, importWaitShown = false, turnWaitShown = false;
      function fail(msg) {
        log.append([{ level: 'error', text: msg }]);
        setStatus(earlogT('Stopped on error: {error}', { error: msg }));
      }

      try {
        while (true) {
          if (stopRequested) { reason = 'stopped'; break; }
          var gap = MIN_GAP_MS - (performance.now() - lastStart);
          if (gap > 0) await sleep(gap);
          if (stopRequested) { reason = 'stopped'; break; }
          lastStart = performance.now();

          var r;
          try {
            r = await post();
          } catch (err) {
            fail(err && err.name === 'AbortError' ? earlogT('Request timed out after {n} s.', { n: REQUEST_TIMEOUT_MS / 1000 }) : earlogT('Network error: {error}', { error: err && err.message ? err.message : err }));
            reason = 'error'; break;
          }

          if (r.status === 429 || r.status === 503) {
            backoffs++;
            var d = delayFor(backoffs, r.retryAfter);
            log.append([{ level: 'warn', text: earlogT('HTTP {status} from the host (rate limiting). Backing off {n} s, retry #{try}…', { status: r.status, n: secs(d), try: backoffs }) }]);
            setStatus(earlogT('Rate limited (HTTP {status}). Retrying in {n} s', { status: r.status, n: secs(d) }) + ' \u00B7 ' + summary());
            await sleep(d);
            continue;
          }
          if (r.redirected) { fail(earlogT('The request was redirected (session expired?). Reload the page and log in again.')); reason = 'error'; break; }

          var data = null;
          try { data = JSON.parse(r.text); } catch (e) { data = null; }
          if (r.status < 200 || r.status >= 300 || !data || data.ok !== true) {
            fail('HTTP ' + r.status + ': ' + ((data && data.error) || snippet(r.text) || earlogT('empty response')) + (r.status === 404 || r.status === 403 ? ' ' + earlogT('(your session may have expired: reload the page and log in again)') : ''));
            reason = 'error'; break;
          }

          // Success: update state, then append everything from this response in one go.
          retryPending = false;
          var before = cursor;
          cursor = Number(data.cursor) || cursor;
          totals.ok += data.succeeded | 0;
          totals.failed += data.failed | 0;
          totals.review += data.review | 0;
          totals.processed += data.processed | 0;
          if (data.remaining !== null && data.remaining !== undefined) remaining = data.remaining | 0;
          if (data.stats) updateStats(data.stats);
          setProgress();
          persist();
          var lines = (data.lines || []).slice();

          if (data.import_busy) {   // an import is running: wait for it, then go on
            if (!importWaitShown) { importWaitShown = true; log.append(lines); }
            setStatus(earlogT('Waiting for the import to finish') + ' \u00B7 ' + summary());
            await sleep(20000);
            continue;
          }
          importWaitShown = false;
          if (data.lock_busy) {   // another job has the turn (the background lookups, another tab): ask again shortly
            if (!turnWaitShown) { turnWaitShown = true; log.append(lines); }
            setStatus(earlogT('Waiting for a turn') + ' \u00B7 ' + summary());
            await sleep(3000);
            continue;
          }
          turnWaitShown = false;

          if (data.backoff) {
            if (data.no_contact && !contactHinted) {
              contactHinted = true;
              lines.push({ level: 'info', text: earlogT('Tip for whoever runs this server: MusicBrainz is stricter with clients that give no contact. Set EARLOG_CONTACT (an e-mail address or a URL), see Help › Reference › Configuration.') });
            }
            backoffs++;
            var d2 = delayFor(backoffs, null);
            lines.push({ level: 'warn', text: earlogT('Upstream service is rate limiting. Backing off {n} s, retry #{try}…', { n: secs(d2), try: backoffs }) });
            log.append(lines);
            setStatus(earlogT('Upstream rate limit. Retrying in {n} s', { n: secs(d2) }) + ' \u00B7 ' + summary());
            await sleep(d2);
            continue;
          }
          backoffs = 0;

          // Paced on the server: wait for what it asks before the next request.
          var waitMs = Math.min(Math.max(0, Number(data.wait_ms) || 0), 120000);
          if (waitMs > 0 && !data.done && !(data.processed | 0)) {
            log.append(lines);
            setStatus(earlogT('Waiting {n} s between two requests', { n: secs(waitMs) }) + ' \u00B7 ' + summary());
            await sleep(waitMs);
            continue;
          }

          if (data.done) {
            var idle = '';
            if (!totals.processed) {
              var rk = btn.retry ? btn.retry.getAttribute('data-stat-key') : '', nFail = rk ? Number(stats[rk]) || 0 : 0;
              idle = ' ' + (nFail > 0 ? earlogTn(nFail, 'Nothing was waiting, but {n} item failed earlier: use “{button}” to try it again.', 'Nothing was waiting, but {n} items failed earlier: use “{button}” to try them again.', { button: btn.retry.textContent.trim() }) : earlogT('Nothing was waiting.'));
            }
            lines.push({ level: 'info', text: (totals.review ? earlogT('Done. {processed} processed, {ok} ok, {failed} failed, {review} to review.', { processed: fmt(totals.processed), ok: fmt(totals.ok), failed: fmt(totals.failed), review: fmt(totals.review) }) : earlogT('Done. {processed} processed, {ok} ok, {failed} failed.', { processed: fmt(totals.processed), ok: fmt(totals.ok), failed: fmt(totals.failed) })) + idle });
            log.append(lines);
            reason = 'done'; break;
          }
          if ((data.processed | 0) === 0 && cursor === before) {
            lines.push({ level: 'error', text: earlogT('The server made no progress (cursor stuck at {cursor}). Stopping to avoid an endless loop.', { cursor: cursor }) });
            log.append(lines);
            setStatus(earlogT('Stopped: no progress.') + ' ' + summary());
            reason = 'error'; break;
          }
          log.append(lines);
          setStatus(earlogT('Running…') + ' ' + summary());
          if (waitMs > 0) await sleep(waitMs);
        }
      } catch (err) {
        fail(earlogT('Unexpected error: {error}', { error: err && err.message ? err.message : err }));
        reason = 'error';
      }

      running = false;
      if (releaseLock) { releaseLock(); releaseLock = null; }
      resumable = reason === 'stopped' || reason === 'error';
      if (reason === 'done') save(stateKey, null);
      if (reason === 'stopped') {
        log.append([{ level: 'info', text: earlogT('Stopped by you after cursor {cursor}. Press Resume to continue.', { cursor: cursor }) }]);
        setStatus(earlogT('Stopped.') + ' ' + summary());
      } else if (reason === 'done') {
        setStatus(earlogT('Done.') + ' ' + summary() + '. ' + earlogT('Reload the page to refresh the error list.'));
      } else {
        // fail() already logged the reason and set the status line
        statusEl.textContent += ' \u00B7 ' + summary() + ' \u00B7 ' + earlogT('Press Resume to continue.');
      }
      setUi();
      return reason;   // 'done', 'stopped' or 'error'
    }
    // One run at a time: a second call (a button, "Run all waiting") gets the run already going.
    var current = null;
    function run(opts) {
      if (!current) current = start(opts).finally(function () { current = null; });
      return current;
    }
    function stop() {
      if (!running) return;
      stopRequested = true; wake(); setUi();
      setStatus(earlogT('Stopping after the current request…'));
    }

    btn.run.addEventListener('click', function () { run({ fresh: true, retry: false }); });
    if (btn.retry) btn.retry.addEventListener('click', function () { run({ fresh: true, retry: true }); });
    btn.resume.addEventListener('click', function () { run({ fresh: false }); });
    if (btn.hide) btn.hide.addEventListener('click', function () {   // close the status line, progress bar and log of a finished run
      statusEl.hidden = true; bar.hidden = true; logBox.hidden = true; btn.hide.hidden = true;
    });
    btn.stop.addEventListener('click', stop);

    runners.push({ panel: panel, run: run, stop: stop, isRunning: function () { return running; } });

    // A run of this job was interrupted in this tab (unloaded by the browser, or reloaded): pick it up again.
    // Nothing left for Run on the server (another tab, the automatic step or a later change finished the work): nothing to resume.
    var pendingEl = q('[data-stat=pending]');
    var prev = saved(stateKey);
    if (prev && pendingEl && Number(pendingEl.textContent.replace(/[^\d]/g, '')) === 0) { save(stateKey, null); prev = null; }
    if (prev && typeof prev.cursor === 'number') {
      cursor = prev.cursor; retryPending = !!prev.retryPending; remaining = prev.remaining | 0;
      if (prev.totals) totals = prev.totals;
      if (document.wasDiscarded) {   // the browser unloaded the tab during the run: carry on by itself
        logBox.hidden = false;
        run({ fresh: false, note: earlogT('The browser unloaded this tab during the run. Resuming after cursor {cursor}…', { cursor: cursor }) });
      } else {
        resumable = true;
        setStatus(earlogT('A run of this job did not finish ({summary}). Press Resume to continue where it stopped.', { summary: summary() }));
        setUi();
      }
    }
  }

  Array.prototype.forEach.call(document.querySelectorAll('[data-batch-url]'), createRunner);

  /* ---- Metadata sections: the counts on the tabs and in the section header follow the jobs' counters ---- */
  function tabOf(pane) { return pane ? document.getElementById(pane.id + '-tab') : null; }
  function setBadge(tab, kind, value) {
    var b = tab ? tab.querySelector('[data-badge=' + kind + ']') : null;
    if (!b) return;
    var v = Number(value) || 0;
    b.textContent = fmt(v);
    b.title = fmt(v) + ' ' + b.getAttribute('data-label');
    b.hidden = v <= 0;
    var ok = tab.querySelector('[data-badge=ok]');
    if (ok) ok.hidden = !!tab.querySelector('[data-badge=run]:not([hidden]), [data-badge=review]:not([hidden]), [data-badge=error]:not([hidden])');
  }
  function refreshTotals(sec) {
    var any = false;
    ['run', 'review', 'error'].forEach(function (kind) {
      var sum = 0;
      Array.prototype.forEach.call(sec.querySelectorAll('[data-subtab] [data-badge=' + kind + ']'), function (b) { sum += Number(b.textContent.replace(/[^\d]/g, '')) || 0; });
      var t = sec.querySelector('[data-total=' + kind + ']');
      if (t) { t.querySelector('b').textContent = fmt(sum); t.hidden = sum <= 0; }
      any = any || sum > 0;
    });
    var ok = sec.querySelector('[data-total=ok]');
    if (ok) ok.hidden = any;
  }
  document.addEventListener('job-stats', function (e) {
    var sec = e.target.closest('[data-meta-section]');
    if (!sec) return;
    var s = e.detail || {}, pane = e.target.closest('[data-subpane]'), tab = tabOf(pane);
    ['run', 'error'].forEach(function (kind) {
      var key = pane ? pane.getAttribute('data-' + kind + '-stat') : null;
      if (key && s[key] !== undefined) setBadge(tab, kind, s[key]);
    });
    var rp = sec.querySelector('[data-review-stat]');   // the To review tab: the count any job of the section reports
    if (rp && s[rp.getAttribute('data-review-stat')] !== undefined) setBadge(tabOf(rp), 'review', s[rp.getAttribute('data-review-stat')]);
    refreshTotals(sec);
  });
  document.addEventListener('job-state', function (e) {
    var tab = tabOf(e.target.closest('[data-subpane]'));
    if (tab) tab.classList.toggle('is-running', !!(e.detail && e.detail.running));
  });

  /* ---- "Run all waiting": a section's jobs one after the other, with Run (never a retry button). Stops at the first job that
   * does not finish (stopped, error, or running in another tab): its log says why. ---- */
  Array.prototype.forEach.call(document.querySelectorAll('[data-meta-section]'), function (sec) {
    var all = sec.querySelector('[data-run-all]'), stopAll = sec.querySelector('[data-stop-all]'), status = sec.querySelector('[data-run-all-status]');
    if (!all) return;
    var list = runners.filter(function (r) { return sec.contains(r.panel); });
    var chaining = false, stopping = false;
    all.addEventListener('click', async function () {
      if (chaining) return;
      chaining = true; stopping = false;
      all.hidden = true; stopAll.hidden = false; stopAll.disabled = false;
      status.hidden = false;
      var result = 'done', name = '';
      for (var i = 0; i < list.length; i++) {
        if (stopping) { result = 'stopped'; break; }
        var r = list[i];
        name = r.panel.getAttribute('data-job-name') || earlogT('job {n}', { n: i + 1 });
        var pane = r.panel.closest('[data-subpane]');
        if (pane) window.earlogSubtabs.show(pane.id);   // its log shows while it runs
        status.textContent = earlogT('{n} of {total}: {job}…', { n: i + 1, total: list.length, job: name });
        result = await r.run({ fresh: true, retry: false });
        if (result !== 'done') break;
      }
      status.textContent = result === 'done' ? earlogT('All done at {time}.', { time: clock() })
        : result === 'stopped' ? earlogT('Stopped during {job}.', { job: name })
        : earlogT('{job} did not finish (see its log); the jobs after it did not run.', { job: name });
      all.hidden = false; stopAll.hidden = true;
      chaining = false;
    });
    stopAll.addEventListener('click', function () {
      stopping = true; stopAll.disabled = true;
      list.forEach(function (r) { if (r.isRunning()) r.stop(); });
      status.textContent = earlogT('Stopping after the current request…');
    });
  });
  window.addEventListener('beforeunload', function (e) {
    if (runners.some(function (r) { return r.isRunning(); })) { e.preventDefault(); e.returnValue = ''; }
  });
})();
</script>