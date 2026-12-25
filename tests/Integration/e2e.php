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
    return rows("SELECT value FROM {p}configuration WHERE name = 'DEMOFOUNDATION_$name'")[0]['value'] ?? null;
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

check('the tables exist', count(rows("SHOW TABLES LIKE '{p}demo\\_banner%'")) === 2);
check('the tabs belong to the module', count(rows("SELECT 1 FROM {p}tab WHERE module = 'demofoundation'")) === 3);
check('defaults are stored', setting('LIMIT') === '3' && setting('DEVICES') === 'desktop,mobile');
check(
    'defaults are stored for every shop',
    rows("SELECT 1 FROM {p}configuration WHERE name LIKE 'DEMOFOUNDATION%' AND (id_shop IS NOT NULL OR id_shop_group IS NOT NULL)") === [],
);
check('the hook is registered', count(rows(
    "SELECT 1 FROM {p}hook_module hm JOIN {p}hook h USING (id_hook) JOIN {p}module m USING (id_module) WHERE m.name = 'demofoundation' AND h.name = 'displayHome'",
)) === 1);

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

$languages = array_column(rows('SELECT id_lang FROM {p}lang'), 'id_lang');
$page = request($settingsUrl);
check('the settings form is displayed', str_contains($page, 'DEMOFOUNDATION_HEADING_' . $languages[0]), substr(strip_tags($page), 0, 1500));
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

foreach ($languages as $language) {
    $input['DEMOFOUNDATION_HEADING_' . $language] = 'Tom & Jerry';
}

$page = request($settingsUrl, ['DEMOFOUNDATION_LIMIT' => '99'] + $input);
check('an invalid form is refused', str_contains($page, 'Enter a number from 1 to 20.') && setting('LIMIT') === '3', messages($page));
check('nothing else was stored', setting('BACKGROUND') === '#ffffff');
check('rejected input is displayed again', str_contains($page, 'value="99"') && str_contains($page, 'value="Tom &amp; Jerry"'));

$page = request($settingsUrl, $input);
check('a valid form is stored', setting('LIMIT') === '5' && setting('DEVICES') === 'mobile' && setting('CATEGORIES') === '2', messages($page));
check('success is reported after a redirect', str_contains((string) curl_getinfo($curl, CURLINFO_EFFECTIVE_URL), 'conf=6'));
check('plain text survives the HTML purifier', html_entity_decode((string) preg_match('#<textarea[^>]*DEMOFOUNDATION_NOTE[^>]*>(.*?)</textarea>#s', $page, $m) ? html_entity_decode($m[1]) : '') === $note, $m[1] ?? '');
check('the password is stored but never displayed', setting('API_KEY') === 'k&y"1' && !str_contains($page, 'k&amp;y'));

request($settingsUrl, ['DEMOFOUNDATION_API_KEY' => ''] + $input);
check('a blank password keeps the stored one', setting('API_KEY') === 'k&y"1');

$html = request($baseUrl . '/');
check('the hook reads the settings', str_contains($html, '<h2>Tom &amp; Jerry</h2>'), 'HTTP ' . status());

// --- Entities ---------------------------------------------------------------------------------

function banner(string $title, ?string $image = null): string
{
    global $bannersUrl, $languages;

    $post = ['submitAdddemo_banner' => '1', 'active' => '1'];

    foreach ($languages as $language) {
        $post['title_' . $language] = $title;
    }

    if ($image !== null) {
        $post['cover'] = new CURLFile($image, 'image/png', 'cover.png');
    }

    return request($bannersUrl, $post);
}

/** @return list<int> */
function order(): array
{
    return array_map(intval(...), array_column(rows('SELECT id_demo_banner FROM {p}demo_banner ORDER BY position'), 'id_demo_banner'));
}

$page = request($bannersUrl . '&adddemo_banner');
check('the entity form is displayed', str_contains($page, 'name="title_' . $languages[0] . '"') && str_contains($page, 'name="cover"'), messages($page));

$png = tempnam(sys_get_temp_dir(), 'e2e');
$canvas = imagecreatetruecolor(2400, 1200);
imagepng($canvas, $png);
$fake = tempnam(sys_get_temp_dir(), 'e2e');
file_put_contents($fake, '<?php echo "not an image";');

$page = banner('Fake', $fake);
check('a fake image is refused before anything is saved', rows('SELECT 1 FROM {p}demo_banner') === [], messages($page));

foreach (['A', 'B', 'C'] as $title) {
    $page = banner($title, $title === 'A' ? $png : null);
}

check('entities get consecutive positions', array_map(intval(...), array_column(rows('SELECT position FROM {p}demo_banner ORDER BY id_demo_banner'), 'position')) === [0, 1, 2], messages($page));
[$a, $b, $c] = order();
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

$page = request($bannersUrl, ['submitFilterdemo_banner' => '1', 'demo_bannerFilter_b!title' => 'B', 'submitFilter' => '1']);
check('the list can be filtered by a translated column', preg_match_all('/id="tr_/', $page) === 1, messages($page));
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
check('deleting closes the gap', order() === [$a, $b, $d] && (int) rows('SELECT MAX(position) AS m FROM {p}demo_banner')[0]['m'] === 2);
request($bannersUrl, ['submitBulkdeletedemo_banner' => '1', 'demo_bannerBox[0]' => (string) $a, 'demo_bannerBox[1]' => (string) $d]);
check('bulk deletion removes images and closes gaps', order() === [$b] && !hasFile("$files{$d}_cover.webp") && (int) rows('SELECT position FROM {p}demo_banner')[0]['position'] === 0);

// --- Permissions ------------------------------------------------------------------------------

$roles = "(SELECT id_authorization_role FROM {p}authorization_role WHERE slug LIKE 'ROLE\\_MOD\\_TAB\\_ADMINDEMOFOUNDATION%' AND slug NOT LIKE '%\\_READ')";
$db->exec(str_replace('{p}', $prefix, "DELETE FROM {p}access WHERE id_authorization_role IN $roles"));
$page = request($settingsUrl, ['DEMOFOUNDATION_LIMIT' => '7'] + $input);
check('an employee with read access cannot change settings', setting('LIMIT') === '5', messages($page));
request($bannersUrl, ['ajax' => '1', 'action' => 'updatePositions', 'id' => (string) $b, 'way' => '0', $table . '[0]' => "tr_1_{$b}_0"]);
check('nor reorder entities', status() === 403, 'HTTP ' . status());

// --- Removal ----------------------------------------------------------------------------------

exec(PHP_BINARY . ' -d memory_limit=1G ' . escapeshellarg($shop . '/bin/console') . ' prestashop:module uninstall demofoundation --no-interaction 2>&1', $output, $code);
check('the module can be uninstalled', $code === 0, implode("\n", $output));
check('nothing is left behind', rows("SHOW TABLES LIKE '{p}demo\\_banner%'") === []
    && rows("SELECT 1 FROM {p}tab WHERE module = 'demofoundation'") === []
    && rows("SELECT 1 FROM {p}configuration WHERE name LIKE 'DEMOFOUNDATION%'") === []);

unlink($png);
unlink($fake);
echo "\n$passed checks passed\n";
