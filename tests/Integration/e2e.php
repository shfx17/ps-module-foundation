<?php

declare(strict_types=1);

/*
 * Drives the example module through a real back office over HTTP.
 *
 * Usage: php tests/Integration/e2e.php <shop directory> <shop URL>
 * Requires a disposable shop with the module installed by tools/install-demo.sh.
 * Environment: E2E_EMAIL, E2E_PASSWORD.
 */

[, $shop, $baseUrl] = $argv;
$shop = rtrim((string) realpath($shop), '/');
$baseUrl = rtrim($baseUrl, '/');
$parameters = (require $shop . '/app/config/parameters.php')['parameters'];
$admin = basename(dirname((glob($shop . '/admin*/ajax-tab.php') ?: glob($shop . '/admin*/index.php'))[0] ?? 'admin/x'));
foreach (glob($shop . '/admin*/index.php') ?: [] as $candidate) {
    if (basename(dirname($candidate)) !== 'admin-api') {
        $admin = basename(dirname($candidate));
    }
}

$db = new PDO(
    sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $parameters['database_host'], $parameters['database_port'] ?: 3306, $parameters['database_name']),
    $parameters['database_user'],
    $parameters['database_password'],
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION],
);
$prefix = $parameters['database_prefix'];
$passed = 0;

function check(string $what, bool $condition, string $details = ''): void
{
    global $passed;

    if (!$condition) {
        fwrite(STDERR, "FAILED: $what\n$details\n");
        exit(1);
    }

    ++$passed;
    echo "ok  $what\n";
}

/** @return list<array<string, mixed>> */
function rows(string $sql): array
{
    global $db, $prefix;

    return $db->query(str_replace('{p}', $prefix, $sql))->fetchAll(PDO::FETCH_ASSOC);
}

function setting(string $name): ?string
{
    return rows("SELECT value FROM {p}configuration WHERE name = 'DEMOFOUNDATION_$name' AND id_shop IS NULL AND id_shop_group IS NULL")[0]['value'] ?? null;
}

/** Runs a console command of the shop. @return array{int, string} exit code and output */
function console(string $command): array
{
    global $shop;

    $output = [];
    exec(PHP_BINARY . ' -d memory_limit=1G ' . escapeshellarg($shop . '/bin/console') . " $command --no-interaction 2>&1", $output, $code);

    return [$code, implode("\n", $output)];
}

function hasFile(string $path): bool
{
    // Files are changed by the web server, so PHP's cached answer may be outdated.
    clearstatcache();

    return is_file($path);
}

$curl = curl_init();
curl_setopt_array($curl, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true, CURLOPT_COOKIEFILE => '', CURLOPT_TIMEOUT => 120]);

/** @param array<string, mixed>|null $post */
function request(string $url, ?array $post = null): string
{
    global $curl;

    curl_setopt($curl, CURLOPT_URL, $url);

    if ($post === null) {
        curl_setopt($curl, CURLOPT_HTTPGET, true);
    } else {
        curl_setopt($curl, CURLOPT_POST, true);
        curl_setopt($curl, CURLOPT_POSTFIELDS, $post);
    }

    $body = curl_exec($curl);

    return is_string($body) ? $body : throw new RuntimeException(curl_error($curl));
}

function status(): int
{
    global $curl;

    return (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
}

function messages(string $html): string
{
    preg_match_all('#<div class="(?:bootstrap|alert alert-[^"]*)".*?</div>#s', $html, $matches);

    return trim((string) preg_replace('/\s+/', ' ', strip_tags(implode(' | ', $matches[0]))));
}

// --- Installation -----------------------------------------------------------------------------

check('the tables exist', count(rows("SHOW TABLES LIKE '{p}demo\\_banner%'")) === 3);
check('the tabs belong to the module', count(rows("SELECT 1 FROM {p}tab WHERE module = 'demofoundation'")) === 3);
check('defaults are stored', setting('LIMIT') === '3' && setting('DEVICES') === 'desktop,mobile');
check(
    'defaults are stored for every shop',
    rows("SELECT 1 FROM {p}configuration WHERE name LIKE 'DEMOFOUNDATION%' AND (id_shop IS NOT NULL OR id_shop_group IS NOT NULL)") === [],
);
check('the hook is registered', count(rows(
    "SELECT 1 FROM {p}hook_module hm JOIN {p}hook h USING (id_hook) JOIN {p}module m USING (id_module) WHERE m.name = 'demofoundation' AND h.name = 'displayHome'",
)) === 1);

$languages = array_column(rows('SELECT id_lang, iso_code FROM {p}lang'), 'id_lang', 'iso_code');
check('the shop has English and Polish', isset($languages['en'], $languages['pl']));
check('tabs are named in each language', array_column(rows(
    "SELECT l.iso_code, tl.name FROM {p}tab t JOIN {p}tab_lang tl USING (id_tab) JOIN {p}lang l USING (id_lang) WHERE t.class_name = 'AdminDemoFoundationSettings' AND l.iso_code IN ('en', 'pl') ORDER BY l.iso_code",
), 'name', 'iso_code') === ['en' => 'Settings', 'pl' => 'Ustawienia']);

// --- Upgrade ----------------------------------------------------------------------------------

// Brings the shop back to what version 1.0.0 of the module left behind, including a changed setting and a banner.
$footerHook = "id_module = (SELECT id_module FROM {p}module WHERE name = 'demofoundation') AND id_hook = (SELECT id_hook FROM {p}hook WHERE name = 'displayFooter')";
$hasFooterHook = static fn(): bool => rows("SELECT 1 FROM {p}hook_module WHERE $footerHook") !== [];
$sql = static fn(string $sql): int|false => $db->exec(str_replace('{p}', $prefix, $sql));
$sql('DROP TABLE {p}demo_banner_shop');
$sql("DELETE cl FROM {p}configuration_lang cl JOIN {p}configuration c USING (id_configuration) WHERE c.name = 'DEMOFOUNDATION_FOOTER'");
$sql("DELETE FROM {p}configuration WHERE name = 'DEMOFOUNDATION_FOOTER'");
$sql("DELETE FROM {p}hook_module WHERE $footerHook");
$sql("UPDATE {p}configuration SET value = '7' WHERE name = 'DEMOFOUNDATION_LIMIT'");
$sql("INSERT INTO {p}demo_banner (id_demo_banner, position, active) VALUES (1, 0, 1)");
$sql("INSERT INTO {p}demo_banner_lang (id_demo_banner, id_lang, title) SELECT 1, id_lang, 'Old' FROM {p}lang");

// A tab taken over by another module makes the upgrade fail after the table and the setting were created.
$sql("UPDATE {p}module SET version = '1.0.0' WHERE name = 'demofoundation'");
$sql("UPDATE {p}tab SET module = 'stranger' WHERE class_name = 'AdminDemoFoundationBanners'");
[$code, $output] = console('prestashop:module upgrade demofoundation');
// The exit code says nothing: PrestaShop returns 0 even when an upgrade fails.
check('a failed upgrade is reported', str_contains($output, 'Cannot upgrade module demofoundation'), $output);
check('the reason is logged', rows("SELECT 1 FROM {p}log WHERE severity = 3 AND message LIKE 'demofoundation:%AdminDemoFoundationBanners%stranger%'") !== [], $output);
check('a failed upgrade leaves nothing behind', rows("SHOW TABLES LIKE '{p}demo\\_banner\\_shop'") === [] && setting('FOOTER') === null && !$hasFooterHook());
check('a failed upgrade keeps existing data', count(rows('SELECT 1 FROM {p}demo_banner')) === 1 && setting('LIMIT') === '7');

$sql("UPDATE {p}tab SET module = 'demofoundation' WHERE class_name = 'AdminDemoFoundationBanners'");
$sql("UPDATE {p}module SET version = '1.0.0' WHERE name = 'demofoundation'");
[$code, $output] = console('prestashop:module upgrade demofoundation');
check('the module can be upgraded', $code === 0 && !str_contains($output, 'Cannot upgrade'), $output);
check('the version is updated', rows("SELECT version FROM {p}module WHERE name = 'demofoundation'")[0]['version'] === '1.1.0');
check('the upgrade adds the new table, setting and hook', count(rows("SHOW TABLES LIKE '{p}demo\\_banner\\_shop'")) === 1
    && count(rows("SELECT 1 FROM {p}configuration_lang cl JOIN {p}configuration c USING (id_configuration) WHERE c.name = 'DEMOFOUNDATION_FOOTER' AND cl.value = 'See you soon'")) === count($languages)
    && $hasFooterHook());
check('the upgrade keeps existing settings, tabs and hooks', setting('LIMIT') === '7'
    && count(rows("SELECT 1 FROM {p}tab WHERE module = 'demofoundation'")) === 3
    && count(rows("SELECT 1 FROM {p}hook_module WHERE id_module = (SELECT id_module FROM {p}module WHERE name = 'demofoundation')")) === 2);
check('the upgrade script migrates existing entities', count(rows('SELECT 1 FROM {p}demo_banner_shop WHERE id_demo_banner = 1 AND id_shop = 1')) === 1);

// PrestaShop disables a module whose upgrade failed.
console('prestashop:module enable demofoundation');
$sql("UPDATE {p}configuration SET value = '3' WHERE name = 'DEMOFOUNDATION_LIMIT'");
foreach (['demo_banner', 'demo_banner_lang', 'demo_banner_shop'] as $name) {
    $sql("DELETE FROM {p}$name");
}

// --- Login ------------------------------------------------------------------------------------

$credentials = [getenv('E2E_EMAIL') ?: 'admin@example.com', getenv('E2E_PASSWORD') ?: 'TestAdmin123!'];
$login = request("$baseUrl/$admin/");

if (preg_match('/<input[^>]*name="_token"[^>]*value="([^"]+)"/', $login, $matches) === 1) {
    // PrestaShop 9
    $home = request((string) curl_getinfo($curl, CURLINFO_EFFECTIVE_URL), [
        'email' => $credentials[0],
        'passwd' => $credentials[1],
        '_token' => $matches[1],
        'submit_login' => '',
    ]);
} else {
    $answer = json_decode(request("$baseUrl/$admin/index.php?controller=AdminLogin", [
        'ajax' => '1',
        'token' => '',
        'controller' => 'AdminLogin',
        'submitLogin' => '1',
        'email' => $credentials[0],
        'passwd' => $credentials[1],
        'redirect' => '',
    ]), true);
    $home = request((string) ($answer['redirect'] ?? ''));
}

preg_match_all('/href="([^"]*controller=(AdminDemoFoundation\w*)[^"]*)"/', $home, $matches, PREG_SET_ORDER);
$urls = [];

foreach ($matches as [, $url, $controller]) {
    $url = html_entity_decode($url);
    $urls[$controller] = str_starts_with($url, 'http') ? $url : $baseUrl . '/' . ltrim($url, '/');
}

check(
    'the menu shows the module pages',
    isset($urls['AdminDemoFoundationSettings'], $urls['AdminDemoFoundationBanners']),
    substr(trim((string) preg_replace('/\s+/', ' ', strip_tags($home))), 0, 1500),
);
$settingsUrl = $urls['AdminDemoFoundationSettings'];
$bannersUrl = $urls['AdminDemoFoundationBanners'];

// --- Settings ---------------------------------------------------------------------------------

$page = request($settingsUrl);
check('the settings form is displayed', str_contains($page, 'DEMOFOUNDATION_HEADING_' . $languages['en']), substr(strip_tags($page), 0, 1500));
check('the form shows stored values', str_contains($page, 'value="Our offers"'));

$note = "1 < 2 && \"quoted\"\nsecond line";
$input = [
    'submitFoundationSettings' => '1',
    'DEMOFOUNDATION_ENABLED' => '1',
    'DEMOFOUNDATION_LIMIT' => '5',
    'DEMOFOUNDATION_DEVICES[0]' => 'mobile',
    'DEMOFOUNDATION_NOTE' => $note,
    'DEMOFOUNDATION_BACKGROUND' => '#ff0000',
    'DEMOFOUNDATION_API_KEY' => 'k&y"1',
    'DEMOFOUNDATION_CATEGORIES[0]' => '2',
];

foreach ($languages as $iso => $language) {
    $input['DEMOFOUNDATION_HEADING_' . $language] = $iso === 'pl' ? 'Żółw & Jaś' : 'Tom & Jerry';
    $input['DEMOFOUNDATION_FOOTER_' . $language] = $iso === 'pl' ? 'Do zobaczenia' : 'See you soon';
}

$page = request($settingsUrl, ['DEMOFOUNDATION_LIMIT' => '99'] + $input);
check('an invalid form is refused', str_contains($page, 'Enter a number from 1 to 20.') && setting('LIMIT') === '3', messages($page));
check('nothing else was stored', setting('BACKGROUND') === '#ffffff');
check('rejected input is displayed again', str_contains($page, 'value="99"') && str_contains($page, 'value="Tom &amp; Jerry"'));

$page = request($settingsUrl, ['DEMOFOUNDATION_HEADING_' . $languages['pl'] => ''] + $input);
check('a required field has to be filled in for each language', setting('LIMIT') === '3' && str_contains($page, 'value="Tom &amp; Jerry"'), messages($page));

$page = request($settingsUrl, $input);
check('a valid form is stored', setting('LIMIT') === '5' && setting('DEVICES') === 'mobile' && setting('CATEGORIES') === '2', messages($page));
check('success is reported after a redirect', str_contains((string) curl_getinfo($curl, CURLINFO_EFFECTIVE_URL), 'conf=6'));
check('plain text survives the HTML purifier', html_entity_decode((string) preg_match('#<textarea[^>]*DEMOFOUNDATION_NOTE[^>]*>(.*?)</textarea>#s', $page, $m) ? html_entity_decode($m[1]) : '') === $note, $m[1] ?? '');
check('the password is stored but never displayed', setting('API_KEY') === 'k&y"1' && !str_contains($page, 'k&amp;y'));

request($settingsUrl, ['DEMOFOUNDATION_API_KEY' => ''] + $input);
check('a blank password keeps the stored one', setting('API_KEY') === 'k&y"1');

$html = request($baseUrl . '/');
check('the hook reads the settings', str_contains($html, '<h2>Tom &amp; Jerry</h2>'), 'HTTP ' . status());
check('the hook added by the upgrade is displayed', str_contains($html, '<p>See you soon</p>'));
$html = request($baseUrl . '/pl/');
check('translated settings follow the language of the visitor', str_contains($html, '<h2>Żółw &amp; Jaś</h2>') && str_contains($html, '<p>Do zobaczenia</p>') && !str_contains($html, 'Tom &amp; Jerry'), 'HTTP ' . status());
check('the form shows a value for each language', preg_match('/HEADING_' . $languages['pl'] . '"[^>]*value="Żółw &amp; Jaś"/s', $page) === 1 && preg_match('/HEADING_' . $languages['en'] . '"[^>]*value="Tom &amp; Jerry"/s', $page) === 1);

// --- Entities ---------------------------------------------------------------------------------

/** @param array<string, string> $extra */
function banner(string $title, ?string $image = null, array $extra = []): string
{
    global $bannersUrl, $languages;

    $post = $extra + ['submitAdddemo_banner' => '1', 'active' => '1'];

    foreach ($languages as $iso => $language) {
        $post['title_' . $language] = "$title-$iso";
    }

    if ($image !== null) {
        $post['cover'] = new CURLFile($image, 'image/png', 'cover.png');
    }

    return request($bannersUrl, $post);
}

/** Whether the last request ended with the given confirmation of PrestaShop. */
function confirmed(int $code): bool
{
    global $curl;

    return preg_match("/[?&]conf=$code(&|$)/", (string) curl_getinfo($curl, CURLINFO_EFFECTIVE_URL)) === 1;
}

/** @return list<int> */
function order(): array
{
    return array_map(intval(...), array_column(rows('SELECT id_demo_banner FROM {p}demo_banner ORDER BY position'), 'id_demo_banner'));
}

$page = request($bannersUrl . '&adddemo_banner');
check('the entity form is displayed', str_contains($page, 'name="title_' . $languages['en'] . '"') && str_contains($page, 'name="cover"'), messages($page));

$png = tempnam(sys_get_temp_dir(), 'e2e');
$canvas = imagecreatetruecolor(2400, 1200);
imagepng($canvas, $png);
$fake = tempnam(sys_get_temp_dir(), 'e2e');
file_put_contents($fake, '<?php echo "not an image";');

$page = banner('Fake', $fake);
check('a fake image is refused before anything is saved', rows('SELECT 1 FROM {p}demo_banner') === [], messages($page));

foreach (['A', 'B', 'C'] as $title) {
    $page = banner($title, $title === 'A' ? $png : null);
    check("adding banner $title is confirmed", confirmed(3), messages($page));
}

check('entities get consecutive positions', array_map(intval(...), array_column(rows('SELECT position FROM {p}demo_banner ORDER BY id_demo_banner'), 'position')) === [0, 1, 2], messages($page));
[$a, $b, $c] = order();
check('titles are stored for each language', array_column(rows("SELECT l.iso_code, title FROM {p}demo_banner_lang JOIN {p}lang l USING (id_lang) WHERE id_demo_banner = $a AND l.iso_code IN ('en', 'pl') ORDER BY l.iso_code"), 'title', 'iso_code') === ['en' => 'A-en', 'pl' => 'A-pl']);
$page = banner('C2', extra: ['id_demo_banner' => (string) $c]);
check('editing an entity is confirmed', confirmed(4) && order() === [$a, $b, $c] && count(rows("SELECT 1 FROM {p}demo_banner_lang WHERE id_demo_banner = $c AND title LIKE 'C2-%'")) === count($languages), messages($page));
$files = $shop . '/img/modules/demofoundation/';
check('the image is resized and stored in both formats', (getimagesize("$files{$a}_cover.webp") ?: [0])[0] === 1920 && hasFile("$files{$a}_cover.jpg"));

$page = request($bannersUrl);
check('the list is sortable by drag and drop', str_contains($page, 'tableDnD') && str_contains($page, "tr_") && str_contains($page, 'dragHandle'), messages($page));
preg_match('/id="table-([\w-]+)"[^>]*tableDnD|class="table[^"]*tableDnD[^"]*"[^>]*id="table-([\w-]+)"/', $page, $m);
$table = ($m[1] ?? '') ?: ($m[2] ?? 'demo_banner');

request($bannersUrl, [
    'ajax' => '1', 'action' => 'updatePositions', 'id' => (string) $c, 'way' => '0',
    $table . '[0]' => "tr_1_{$c}_2", $table . '[1]' => "tr_1_{$a}_0", $table . '[2]' => "tr_1_{$b}_1",
]);
check('dragging a row changes the order', status() === 200 && order() === [$c, $a, $b], 'HTTP ' . status() . ' ' . json_encode(order()));

$page = request($bannersUrl, ['submitFilterdemo_banner' => '1', 'demo_bannerFilter_b!title' => 'B-en', 'submitFilter' => '1']);
check('the list can be filtered by a translated column', preg_match_all('/id="tr_/', $page) === 1, messages($page));
$page = request($bannersUrl, ['submitFilterdemo_banner' => '1', 'demo_bannerFilter_b!title' => 'B-pl', 'submitFilter' => '1']);
check('only the language of the employee is searched', preg_match_all('/id="tr_/', $page) === 0, messages($page));
request($bannersUrl, ['submitResetdemo_banner' => '1']);

request($bannersUrl . "&id_demo_banner=$b&statusdemo_banner");
check('the status can be toggled', (int) rows("SELECT active FROM {p}demo_banner WHERE id_demo_banner = $b")[0]['active'] === 0);

$page = request($bannersUrl . "&id_demo_banner=$a&updatedemo_banner");
check('the form shows the image', str_contains($page, "{$a}_cover.webp?v="), messages($page));
check('the form links to image removal', preg_match('/href="([^"]*deleteSlotImage=cover[^"]*)"/', $page, $m) === 1);
$deleteUrl = html_entity_decode($m[1]);
request(str_starts_with($deleteUrl, 'http') ? $deleteUrl : "$baseUrl/$admin/$deleteUrl");
check('the image can be removed', !hasFile("$files{$a}_cover.webp") && !hasFile("$files{$a}_cover.jpg") && count(order()) === 3);

banner('D', $png);
$d = order()[3];
request($bannersUrl . "&id_demo_banner=$c&deletedemo_banner");
check('deleting is confirmed', confirmed(1));
check('deleting closes the gap', order() === [$a, $b, $d] && (int) rows('SELECT MAX(position) AS m FROM {p}demo_banner')[0]['m'] === 2);
request($bannersUrl, ['submitBulkdeletedemo_banner' => '1', 'demo_bannerBox[0]' => (string) $a, 'demo_bannerBox[1]' => (string) $d]);
check('bulk deletion is confirmed', confirmed(2));
check('bulk deletion removes images and closes gaps', order() === [$b] && !hasFile("$files{$d}_cover.webp") && (int) rows('SELECT position FROM {p}demo_banner')[0]['position'] === 0);

// --- Multistore -------------------------------------------------------------------------------

exec(PHP_BINARY . ' -d memory_limit=1G -d display_errors=stderr ' . escapeshellarg(__DIR__ . '/add-shop.php') . ' ' . escapeshellarg($shop) . ' 2>&1', $added);
check('a second shop can be added', preg_match('/Added shop (\d+)$/', implode("\n", $added), $m) === 1, implode("\n", $added));
$second = (int) $m[1];

/** Selects a shop in the back office, null means all shops. */
function selectShop(?int $id): void
{
    global $settingsUrl;

    request($settingsUrl . '&setShopContext=' . ($id === null ? '' : "s-$id"));
}

/** @return list<int> ids displayed in the list of banners */
function listed(): array
{
    global $bannersUrl;

    preg_match_all('/id="tr_[^_"]*_(\d+)_/', request($bannersUrl), $matches);

    return array_map(intval(...), $matches[1]);
}

/** @return array<string, string> shops the form for a new banner has selected, as a browser would submit them */
function preselectedShops(): array
{
    global $bannersUrl;

    // PrestaShop ticks the boxes with a script, based on this list.
    preg_match('/selected_shops = new Array\(([^)]*)\)/', request($bannersUrl . '&adddemo_banner'), $matches);
    preg_match_all('/\d+/', $matches[1] ?? '', $ids);
    $fields = [];

    foreach ($ids[0] as $id) {
        $fields["checkBoxShopAsso_demo_banner[$id]"] = $id;
    }

    return $fields;
}

/** @return list<int> */
function shopsOf(int $banner): array
{
    return array_map(intval(...), array_column(rows("SELECT id_shop FROM {p}demo_banner_shop WHERE id_demo_banner = $banner ORDER BY id_shop"), 'id_shop'));
}

$heading = $input['DEMOFOUNDATION_HEADING_' . $languages['en']];
$html = request($baseUrl . '/second/');
check('a new shop inherits the settings', str_contains($html, '<h2>' . htmlspecialchars($heading) . '</h2>'), 'HTTP ' . status() . ' ' . curl_getinfo($curl, CURLINFO_EFFECTIVE_URL));

selectShop($second);
request($settingsUrl, ['DEMOFOUNDATION_HEADING_' . $languages['en'] => 'Second shop', 'DEMOFOUNDATION_LIMIT' => '9'] + $input);
check('settings can be changed for one shop', str_contains(request($baseUrl . '/second/'), '<h2>Second shop</h2>'));
check('other shops keep theirs', setting('LIMIT') === '5' && str_contains(request($baseUrl . '/en/'), '<h2>' . htmlspecialchars($heading) . '</h2>'));

$selected = preselectedShops();
banner('Second', extra: $selected);
$own = max(order());
check('an entity belongs to the selected shop', $own !== $b && shopsOf($own) === [$second], json_encode([$selected, shopsOf($own)]));
check('the list shows entities of the selected shop', listed() === [$own], json_encode(listed()));
selectShop(1);
check('and hides those of other shops', listed() === [$b], json_encode(listed()));

selectShop(null);
$page = request($bannersUrl . '&adddemo_banner');
check('the form offers shop association', str_contains($page, 'checkBoxShopAsso_demo_banner'), messages($page));
banner('Shared', $png, ['checkBoxShopAsso_demo_banner[1]' => '1', "checkBoxShopAsso_demo_banner[$second]" => '1']);
$shared = max(order());
check('an entity can belong to several shops', shopsOf($shared) === [1, $second] && order() === [$b, $own, $shared], json_encode([shopsOf($shared), order()]));
check('all shops together list every entity once', listed() === [$b, $own, $shared], json_encode(listed()));

selectShop($second);
request($bannersUrl, [
    'ajax' => '1', 'action' => 'updatePositions', 'id' => (string) $shared, 'way' => '0',
    $table . '[0]' => "tr_1_{$shared}_2", $table . '[1]' => "tr_1_{$own}_1",
]);
check('dragging in one shop keeps entities of other shops in place', status() === 200 && order() === [$b, $shared, $own], json_encode(order()));

request($bannersUrl . "&id_demo_banner=$shared&deletedemo_banner");
check('deleting in one shop keeps the entity and its image in the other', shopsOf($shared) === [1] && in_array($shared, order(), true) && hasFile("$files{$shared}_cover.webp"), json_encode([shopsOf($shared), order()]));
selectShop(1);
request($bannersUrl . "&id_demo_banner=$shared&deletedemo_banner");
check('deleting in the last shop removes both', order() === [$b, $own] && !hasFile("$files{$shared}_cover.webp"), json_encode(order()));
selectShop(null);

// --- Permissions ------------------------------------------------------------------------------

$roles = "(SELECT id_authorization_role FROM {p}authorization_role WHERE slug LIKE 'ROLE\\_MOD\\_TAB\\_ADMINDEMOFOUNDATION%' AND slug NOT LIKE '%\\_READ')";
$db->exec(str_replace('{p}', $prefix, "DELETE FROM {p}access WHERE id_authorization_role IN $roles"));
$page = request($settingsUrl, ['DEMOFOUNDATION_LIMIT' => '7'] + $input);
check('an employee with read access cannot change settings', setting('LIMIT') === '5', messages($page));
request($bannersUrl, ['ajax' => '1', 'action' => 'updatePositions', 'id' => (string) $b, 'way' => '0', $table . '[0]' => "tr_1_{$b}_0"]);
check('nor reorder entities', status() === 403, 'HTTP ' . status());

// --- Removal ----------------------------------------------------------------------------------

[$code, $output] = console('prestashop:module uninstall demofoundation');
check('the module can be uninstalled', $code === 0, $output);
check('nothing is left behind', rows("SHOW TABLES LIKE '{p}demo\\_banner%'") === []
    && rows("SELECT 1 FROM {p}tab WHERE module = 'demofoundation'") === []
    && rows("SELECT 1 FROM {p}configuration WHERE name LIKE 'DEMOFOUNDATION%'") === []);

unlink($png);
unlink($fake);
echo "\n$passed checks passed\n";
