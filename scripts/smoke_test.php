<?php
/**
 * Smoke test for AI Safe Space Driven Analysis Production.
 *
 * It behaves like a browser: signs up test accounts, signs in and out, completes the
 * 96-question assessment, allocates a counsellor, opens reports and exports, and tries
 * to break access rules. Every check prints PASS, FAIL or WARN.
 *
 * Run (app must already be running):
 *   php scripts/smoke_test.php http://127.0.0.1:8765
 * Optional database checks (same variables the app uses, root is fine locally):
 *   DB_HOST=127.0.0.1 DB_PORT=3307 DB_NAME=safe_space DB_USER=root DB_PASS= php scripts/smoke_test.php
 * Flags:  --cleanup  delete the smoke-test accounts afterwards (needs the DB variables)
 *         --lockout  also test the sign-in lockout (it clears the lockout file afterwards)
 *         --fast     skip the 31-second instruction wait (assessment part is skipped)
 *
 * Test accounts use the e-mail pattern smoke.*@example.com.
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { exit("Run from the command line.\n"); }
if (!extension_loaded('curl') || !extension_loaded('dom')) { exit("PHP needs the curl and dom extensions.\n"); }

$flags = []; $args = [];
foreach (array_slice($argv, 1) as $a) { if (str_starts_with($a, '--')) { $flags[$a] = true; } else { $args[] = $a; } }
$BASE = rtrim($args[0] ?? 'http://127.0.0.1:8765', '/');
$PROJECT = $args[1] ?? (realpath(__DIR__ . '/..') ?: '');
$PW = 'SmokeTest#2026';
$TS = time();

/* ---------- reporting ---------- */
$R = ['PASS' => 0, 'FAIL' => 0, 'WARN' => 0]; $FAILS = []; $WARNS = []; $SEEN = []; $LEAKS = [];
function out(string $lvl, string $msg): void {
    global $R, $FAILS, $WARNS;
    if (isset($R[$lvl])) { $R[$lvl]++; }
    if ($lvl === 'FAIL') { $FAILS[] = $msg; }
    if ($lvl === 'WARN') { $WARNS[] = $msg; }
    echo str_pad($lvl, 5) . ' ' . $msg . "\n";
}
function info(string $msg): void { echo "INFO  $msg\n"; }
function check(string $name, bool $ok, string $detail = '', string $level = 'FAIL'): bool {
    out($ok ? 'PASS' : $level, $name . (($ok || $detail === '') ? '' : "  -> $detail"));
    return $ok;
}
function section(string $t): void { echo "\n== $t ==\n"; }

/* ---------- browser ---------- */
final class Browser {
    public string $jar;
    public function __construct() { $this->jar = tempnam(sys_get_temp_dir(), 'smk'); }
    public function __destruct() { @unlink($this->jar); }
    public function request(string $method, string $url, array $post = [], bool $follow = true): array {
        global $BASE, $SEEN, $LEAKS;
        if ($url !== '' && $url[0] === '/') { $url = $BASE . $url; }
        $hdr = [];
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => $follow, CURLOPT_MAXREDIRS => 10,
            CURLOPT_COOKIEJAR => $this->jar, CURLOPT_COOKIEFILE => $this->jar, CURLOPT_TIMEOUT => 40,
            CURLOPT_USERAGENT => 'SmokeTest/1.0',
            CURLOPT_HEADERFUNCTION => function ($c, $line) use (&$hdr) {
                if (stripos($line, 'HTTP/') === 0) { $hdr = []; }
                elseif (strpos($line, ':') !== false) { [$k, $v] = explode(':', $line, 2); $hdr[strtolower(trim($k))][] = trim($v); }
                return strlen($line);
            },
        ]);
        if ($method === 'POST') { curl_setopt($ch, CURLOPT_POST, true); curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post)); }
        $body = curl_exec($ch);
        $res = [
            'code' => (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE),
            'url' => (string)curl_getinfo($ch, CURLINFO_EFFECTIVE_URL),
            'body' => is_string($body) ? $body : '',
            'headers' => $hdr, 'error' => curl_error($ch),
        ];
        $res['path'] = basename((string)(parse_url($res['url'], PHP_URL_PATH) ?: ''));
        $res['ctype'] = strtolower($hdr['content-type'][0] ?? '');
        $SEEN[$res['url']] = $res['body'];
        if (str_contains($res['ctype'], 'html') && preg_match('/(Fatal error|Parse error|Warning:|Notice:|Deprecated:|Stack trace|PDOException|SQLSTATE)/', $res['body'], $m)) {
            $LEAKS[] = $m[1] . ' on ' . $res['url'];
        }
        return $res;
    }
    public function get(string $u, bool $follow = true): array { return $this->request('GET', $u, [], $follow); }
    public function post(string $u, array $p, bool $follow = true): array { return $this->request('POST', $u, $p, $follow); }
    public function cookieValue(string $re): string {
        foreach (file($this->jar, FILE_IGNORE_NEW_LINES) ?: [] as $l) {
            $l = preg_replace('/^#HttpOnly_/', '', $l);
            $f = explode("\t", $l);
            if (count($f) >= 7 && preg_match($re, $f[5])) { return $f[6]; }
        }
        return '';
    }
}

/* ---------- html helpers ---------- */
function xp(string $html): DOMXPath {
    libxml_use_internal_errors(true);
    $d = new DOMDocument();
    $d->loadHTML('<?xml encoding="utf-8"?>' . $html);
    libxml_clear_errors();
    return new DOMXPath($d);
}
function readForm(DOMXPath $x, DOMElement $f): array {
    $form = ['action' => $f->getAttribute('action'), 'method' => strtoupper($f->getAttribute('method') ?: 'GET'),
        'fields' => [], 'selects' => [], 'radios' => [], 'checks' => [], 'buttons' => [],
        'text' => trim(preg_replace('/\s+/', ' ', $f->textContent))];
    foreach ($x->query('.//input|.//select|.//textarea|.//button', $f) as $e) {
        /** @var DOMElement $e */
        $tag = $e->nodeName; $name = $e->getAttribute('name');
        $type = strtolower($e->getAttribute('type') ?: ($tag === 'button' ? 'submit' : 'text'));
        if ($tag === 'button' || ($tag === 'input' && in_array($type, ['submit', 'image'], true))) {
            if ($type === 'submit' || $type === 'image') {
                $form['buttons'][] = ['name' => $name, 'value' => $e->getAttribute('value'),
                    'label' => trim($e->textContent !== '' ? $e->textContent : $e->getAttribute('value'))];
            }
            continue;
        }
        if ($name === '') { continue; }
        if ($tag === 'select') {
            $opts = []; $sel = null;
            foreach ($x->query('.//option', $e) as $o) {
                $v = $o->hasAttribute('value') ? $o->getAttribute('value') : trim($o->textContent);
                $opts[] = ['v' => $v, 't' => trim($o->textContent)];
                if ($o->hasAttribute('selected')) { $sel = $v; }
            }
            $form['selects'][$name] = ['opts' => $opts, 'sel' => $sel];
            continue;
        }
        if ($type === 'radio') { $form['radios'][$name][] = ['v' => $e->getAttribute('value'), 'checked' => $e->hasAttribute('checked')]; continue; }
        if ($type === 'checkbox') { $form['checks'][$name] = $e->hasAttribute('value') ? $e->getAttribute('value') : 'on'; continue; }
        if (in_array($type, ['button', 'reset', 'file'], true)) { continue; }
        $form['fields'][$name] = $tag === 'textarea' ? $e->textContent : $e->getAttribute('value');
    }
    return $form;
}
function forms(string $html): array {
    $x = xp($html); $o = [];
    foreach ($x->query('//form') as $f) { $o[] = readForm($x, $f); }
    return $o;
}
function links(string $html): array {
    $x = xp($html); $o = [];
    foreach ($x->query('//a[@href]') as $a) { $o[] = ['href' => $a->getAttribute('href'), 'text' => trim(preg_replace('/\s+/', ' ', $a->textContent))]; }
    return $o;
}
function rowNode(string $html, string $needle, string $inner): array {
    $x = xp($html); $o = [];
    $q = '//tr[contains(normalize-space(.),' . xpq($needle) . ')]' . $inner;
    foreach ($x->query($q) as $n) { $o[] = [$x, $n]; }
    return $o;
}
function xpq(string $s): string { return str_contains($s, "'") ? '"' . $s . '"' : "'" . $s . "'"; }
function absUrl(string $cur, string $href): string {
    if ($href === '') { return $cur; }
    if (preg_match('#^https?://#', $href)) { return $href; }
    $p = parse_url($cur);
    $root = $p['scheme'] . '://' . $p['host'] . (isset($p['port']) ? ':' . $p['port'] : '');
    if ($href[0] === '/') { return $root . $href; }
    if ($href[0] === '?') { return $root . ($p['path'] ?? '/') . $href; }
    return $root . rtrim(dirname($p['path'] ?? '/'), '/') . '/' . $href;
}
function buildPost(array $form, array $over = [], string $btn = '/^$/', ?callable $pick = null): array {
    $p = [];
    foreach ($form['fields'] as $n => $v) { $p[$n] = array_key_exists($n, $over) ? $over[$n] : $v; }
    foreach ($form['selects'] as $n => $s) {
        if (array_key_exists($n, $over)) { $p[$n] = $over[$n]; continue; }
        $v = $s['sel'];
        if ($v === null || $v === '') { foreach ($s['opts'] as $o) { if ($o['v'] !== '') { $v = $o['v']; break; } } }
        $p[$n] = $v ?? '';
    }
    foreach ($form['radios'] as $n => $rs) {
        if (array_key_exists($n, $over)) { if ($over[$n] !== false) { $p[$n] = $over[$n]; } continue; }
        $c = null; foreach ($rs as $r) { if ($r['checked']) { $c = $r['v']; } }
        if ($c === null) { $c = $pick ? $pick($n, $rs) : $rs[0]['v']; }
        $p[$n] = $c;
    }
    foreach ($form['checks'] as $n => $v) { if (($over[$n] ?? true) !== false) { $p[$n] = $over[$n] ?? $v; } }
    $chosen = null;
    foreach ($form['buttons'] as $b) { if (preg_match($btn, $b['label'] . ' ' . $b['value'])) { $chosen = $b; break; } }
    if ($chosen === null && $btn !== '/^$/') {
        foreach ($form['buttons'] as $b) { if (!preg_match('/prev|back|cancel|decline|log ?out|sign ?out|reset/i', $b['label'] . ' ' . $b['value'])) { $chosen = $b; } }
    }
    if ($chosen !== null && $chosen['name'] !== '') { $p[$chosen['name']] = $chosen['value']; }
    foreach ($over as $n => $v) { if (!array_key_exists($n, $p) && $v !== false) { $p[$n] = $v; } }
    return $p;
}
function submitForm(Browser $b, array $page, array $form, array $over = [], string $btn = '/^$/', ?callable $pick = null): array {
    $url = absUrl($page['url'], $form['action']);
    $p = buildPost($form, $over, $btn, $pick);
    if ($form['method'] === 'GET') { return $b->get($url . (str_contains($url, '?') ? '&' : '?') . http_build_query($p)); }
    return $b->post($url, $p);
}
function textOf(string $html): string { return trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags(preg_replace('#<(script|style)[^>]*>.*?</\1>#si', '', $html))))); }
function flash(string $html): string {
    $x = xp($html);
    foreach ($x->query("//*[contains(@class,'error') or contains(@class,'alert') or contains(@class,'danger') or contains(@class,'flash') or contains(@class,'message')]") as $n) {
        $t = trim(preg_replace('/\s+/', ' ', $n->textContent));
        if ($t !== '' && strlen($t) < 300) { return $t; }
    }
    return '';
}
function roleValue(string $role, array $candidates, string $fallback): string {
    $re = ['student' => '/student/i', 'counsellor' => '/counsel/i', 'admin' => '/admin|facult/i'][$role];
    foreach ($candidates as $c) { if (preg_match($re, $c)) { return $c; } }
    return $fallback;
}
function guessOverrides(array $form, string $email, string $pw, string $name, string $reg, string $role, array $roleCandidates): array {
    $o = [];
    $fallback = ['student' => 'student', 'counsellor' => 'counsellor', 'admin' => 'faculty'][$role];
    foreach (array_keys($form['fields']) as $n) {
        if (preg_match('/pass/i', $n)) { $o[$n] = $pw; }
        elseif (preg_match('/mail|user/i', $n)) { $o[$n] = $email; }
        elseif (preg_match('/reg/i', $n)) { $o[$n] = $reg; }
        elseif (preg_match('/name/i', $n) && !preg_match('/user/i', $n)) { $o[$n] = $name; }
        elseif (preg_match('/role|type/i', $n)) { $o[$n] = roleValue($role, array_merge($roleCandidates, [$form['fields'][$n]]), $fallback); }
    }
    foreach ($form['selects'] as $n => $s) {
        $all = implode(' ', array_map(fn($op) => $op['v'] . ' ' . $op['t'], $s['opts']));
        if (preg_match('/role/i', $n) || (preg_match('/student/i', $all) && preg_match('/counsel|admin|facult/i', $all))) {
            $vals = []; foreach ($s['opts'] as $op) { $vals[] = $op['v'] . '|' . $op['t']; }
            $re = ['student' => '/student/i', 'counsellor' => '/counsel/i', 'admin' => '/admin|facult/i'][$role];
            foreach ($s['opts'] as $op) { if (preg_match($re, $op['v'] . ' ' . $op['t'])) { $o[$n] = $op['v']; break; } }
        }
    }
    foreach ($form['radios'] as $n => $rs) {
        $all = implode(' ', array_column($rs, 'v'));
        if (preg_match('/role|type/i', $n) || (preg_match('/student/i', $all) && preg_match('/counsel|admin|facult/i', $all))) {
            $re = ['student' => '/student/i', 'counsellor' => '/counsel/i', 'admin' => '/admin|facult/i'][$role];
            foreach ($rs as $r) { if (preg_match($re, $r['v'])) { $o[$n] = $r['v']; break; } }
        }
    }
    return $o;
}
function mainForm(string $html, string $needlePattern = '/pass/i'): ?array {
    foreach (forms($html) as $f) { foreach (array_keys($f['fields']) as $n) { if (preg_match($needlePattern, $n)) { return $f; } } }
    return null;
}
function roleCandidates(string $html): array {
    $x = xp($html); $c = [];
    foreach ($x->query('//*[@data-role]') as $n) { $c[] = $n->getAttribute('data-role'); }
    foreach ($x->query("//button[@name='role'] | //input[@name='role']") as $n) { $c[] = $n->getAttribute('value'); }
    return $c;
}
function login(Browser $b, string $email, string $pw, string $role): array {
    $p = $b->get('/index.php');
    $f = mainForm($p['body']);
    if (!$f) { return $p; }
    $o = guessOverrides($f, $email, $pw, '', '', $role, roleCandidates($p['body']));
    return submitForm($b, $p, $f, $o, '/log ?in|sign ?in|submit/i');
}
function signup(Browser $b, string $role, string $email, string $pw, string $name, string $reg): array {
    $p = $b->get('/signup.php');
    $f = mainForm($p['body']);
    if (!$f) { return $p; }
    $o = guessOverrides($f, $email, $pw, $name, $reg, $role, roleCandidates($p['body']));
    return submitForm($b, $p, $f, $o, '/sign ?up|register|create|submit/i');
}
function logout(Browser $b, array $page): array {
    foreach (forms($page['body']) as $f) { if (str_contains($f['action'], 'logout')) { return submitForm($b, $page, $f, [], '/log ?out|sign ?out/i'); } }
    return $b->get('/logout.php');
}
function isDashboard(array $r): bool { return (bool)preg_match('/dashboard/i', $r['path']); }
function signupOk(array $r): bool { return $r['code'] === 200 && ($r['path'] !== 'signup.php' || (bool)preg_match('/created successfully|account created|registered successfully/i', $r['body'])); }
function dumpSignupForm(Browser $b): void {
    $p = $b->get('/signup.php'); $f = mainForm($p['body']);
    if (!$f) { info('Could not read the sign-up form.'); return; }
    $parts = [];
    foreach ($f['fields'] as $n => $v) { $parts[] = "input:$n"; }
    foreach ($f['selects'] as $n => $s) { $parts[] = 'select:' . $n . '[' . implode('/', array_slice(array_map(fn($o) => $o['v'] !== '' ? $o['v'] : '(empty)', $s['opts']), 0, 6)) . ']'; }
    foreach ($f['radios'] as $n => $rs) { $parts[] = 'radio:' . $n . '[' . implode('/', array_column($rs, 'v')) . ']'; }
    foreach ($f['checks'] as $n => $v) { $parts[] = "checkbox:$n"; }
    info('Sign-up form fields: ' . implode(', ', $parts));
}
function make_registration_id(): string { return 'UAI05BT' . sprintf('%05d', random_int(90000, 99999)); }

/* ---------- database (optional) ---------- */
function dbConnect(): ?PDO {
    if (!extension_loaded('pdo_mysql')) { return null; }
    $h = getenv('DB_HOST') ?: ''; if ($h === '' && getenv('DB_USER') === false) { return null; }
    try {
        return new PDO('mysql:host=' . ($h ?: '127.0.0.1') . ';port=' . (getenv('DB_PORT') ?: '3306') . ';dbname=' . (getenv('DB_NAME') ?: 'safe_space') . ';charset=utf8mb4',
            getenv('DB_USER') ?: 'root', getenv('DB_PASS') !== false ? getenv('DB_PASS') : '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    } catch (Throwable $e) { info('DB connection failed: ' . $e->getMessage()); return null; }
}

$appLog = $PROJECT !== '' ? $PROJECT . '/logs/app.log' : '';
$lockFile = $PROJECT !== '' ? $PROJECT . '/logs/login_attempts.json' : '';
$logBefore = ($appLog && is_file($appLog)) ? filesize($appLog) : 0;
if ($lockFile && is_file($lockFile)) { @unlink($lockFile); }

echo "Smoke test for $BASE   (" . date('Y-m-d H:i:s') . ")\n";

/* =============================================================
 * 1. Server and public pages
 * ============================================================= */
section('1. Server and public pages');
$anon = new Browser();
$home = $anon->get('/index.php');
if (!check('Site answers at ' . $BASE, $home['code'] === 200, 'HTTP ' . $home['code'] . ' ' . $home['error'])) {
    echo "\nThe site is not reachable. Start the app first, then run this again.\n"; exit(2);
}
check('Sign-in heading says "Safe Space AI-Driven Analysis"', str_contains($home['body'], 'Safe Space AI-Driven Analysis'));
check('Page <title> uses the product name', (bool)preg_match('#<title>[^<]*AI Safe Space Driven Analysis Production#i', $home['body']), 'title differs', 'WARN');
check('Sign-in page has Student, Counsellor and Admin choices', (bool)preg_match('/Student/', $home['body']) && (bool)preg_match('/Counsellor/', $home['body']) && (bool)preg_match('/Admin/', $home['body']));
check('Sign-up page opens', $anon->get('/signup.php')['code'] === 200);
$nf = $anon->get('/this_page_does_not_exist.php');
$fallback = static fn(array $r): bool => $r['code'] === 200 && md5(textOf($r['body'])) === md5(textOf($GLOBALS['home']['body']));
if ($fallback($nf)) { out('WARN', 'Unknown URLs show the sign-in page (normal for php -S; on Apache/Nginx they should show the 404 page)'); }
else { check('Unknown page gives a friendly 404 (no error text)', $nf['code'] === 404 && !preg_match('/Fatal|Warning|Stack trace|PDOException|SQLSTATE/i', $nf['body']), 'HTTP ' . $nf['code']); }

section('2. Security headers, cookies and hidden files');
$h = $home['headers'];
check('Header X-Content-Type-Options: nosniff', stripos(implode(' ', $h['x-content-type-options'] ?? []), 'nosniff') !== false);
check('Header X-Frame-Options', isset($h['x-frame-options']));
check('Header Referrer-Policy', isset($h['referrer-policy']));
check('Header Content-Security-Policy', isset($h['content-security-policy']));
check('PHP version is not exposed (X-Powered-By)', !isset($h['x-powered-by']), implode(' ', $h['x-powered-by'] ?? []), 'WARN');
$sc = implode(' | ', $h['set-cookie'] ?? []);
check('Session cookie is HttpOnly', $sc !== '' && stripos($sc, 'httponly') !== false, $sc === '' ? 'no cookie set on the sign-in page' : '');
check('Session cookie has SameSite', $sc !== '' && stripos($sc, 'samesite') !== false, '', 'WARN');
foreach (['/logs/app.log', '/logs/login_attempts.json', '/config/config.php', '/config/config.example.php', '/includes/db.php', '/schema.sql', '/README.md', '/.env', '/.git/config', '/scripts/seed_sample_data.php', '/scoring/Assessment.php'] as $p) {
    $r = $anon->get($p, false);
    $leak = $r['code'] === 200 && !$fallback($r) && !preg_match('/Safe Space AI-Driven Analysis/', $r['body']);
    check("Private path not downloadable: $p", !$leak, 'HTTP ' . $r['code'] . ' and the file content was served');
}
$as = $anon->get('/assets/');
check('Directory listing is off (/assets/)', !preg_match('/Index of|Parent Directory/i', $as['body']));
$nocsrf = $anon->post('/signup.php', ['email' => "smoke.nocsrf.$TS@example.com", 'password' => 'whatever12', 'full_name' => 'No Token'], true);
check('A POST without a CSRF token is refused', $nocsrf['code'] === 403 || (bool)preg_match('/denied|forbidden|not allowed|invalid|expired|token/i', $nocsrf['body']), 'HTTP ' . $nocsrf['code']);

section('3. Pages that need sign-in (not signed in)');
foreach (['student_dashboard', 'consent', 'details', 'instruction', 'section1_instruction', 'section1_dass', 'section2_bfi', 'section3_eqsq', 'section4_home', 'review', 'submit_survey', 'survey_success', 'student_results', 'admin_dashboard', 'admin_allocate', 'admin_reports', 'counsellor_dashboard', 'student_report', 'export_times', 'get_students'] as $pg) {
    $r = $anon->get("/$pg.php", false);
    $okp = in_array($r['code'], [301, 302, 303, 307, 308, 401, 403, 404], true) || ($r['code'] === 200 && str_contains($r['body'], 'type="password"'));
    check("Not signed in: /$pg.php is blocked", $okp, 'HTTP ' . $r['code'] . ' returned content');
}

/* =============================================================
 * 4. Sign-up rules
 * ============================================================= */
section('4. Sign-up rules');
$b1 = new Browser();   // student 1
$b2 = new Browser();   // student 2
$bC = new Browser();   // counsellor
$bA = new Browser();   // admin
$stuEmail = "smoke.student.$TS@example.com"; $stuName = "Smoke Student $TS"; $stuReg = make_registration_id();
$stu2Email = "smoke.student2.$TS@example.com"; $stu2Name = 'Smoke Two <i>x</i>'; $stu2Reg = make_registration_id();
$couEmail = "smoke.counsellor.$TS@example.com"; $couName = "Smoke Counsellor $TS";
$admEmail = "smoke.admin.$TS@example.com"; $admName = "Smoke Admin $TS";

$r = signup($b1, 'student', "smoke.badreg.$TS@example.com", $PW, 'Bad Reg', 'ABC123');
check('Sign-up refuses a bad Reg ID format', !signupOk($r) || (bool)preg_match('/must look like|invalid|format/i', $r['body']), 'landed on ' . $r['path']);
$r = signup($b1, 'student', "smoke.short.$TS@example.com", 'Ab1', 'Short Pw', make_registration_id());
check('Sign-up refuses a password shorter than 8 characters', !signupOk($r), 'landed on ' . $r['path']);
$r = signup($b1, 'student', $stuEmail, $PW, $stuName, $stuReg);
check('Student sign-up works', signupOk($r), 'landed on ' . $r['path'] . ' | ' . flash($r['body']));
$r = signup($b2, 'student', $stuEmail, $PW, $stuName, make_registration_id());
check('Same e-mail again is refused with a clear message', !signupOk($r) && (bool)preg_match('/already exists/i', $r['body']), flash($r['body']));
$r = signup($b2, 'student', "smoke.dupreg.$TS@example.com", $PW, $stuName, $stuReg);
check('Same Reg ID again is refused with a clear message', !signupOk($r) && (bool)preg_match('/already exists/i', $r['body']), flash($r['body']));
$r = signup($b2, 'student', $stu2Email, $PW, $stu2Name, $stu2Reg);
check('Second student sign-up works (name with HTML characters)', signupOk($r) || (bool)preg_match('/invalid|characters|name/i', $r['body']), 'landed on ' . $r['path'] . ' | ' . flash($r['body']));
$r = signup($bC, 'counsellor', $couEmail, $PW, $couName, make_registration_id());
if (!check('Counsellor sign-up works', signupOk($r), 'landed on ' . $r['path'] . ' | ' . flash($r['body']))) { dumpSignupForm($bC); }
$r = signup($bA, 'admin', $admEmail, $PW, $admName, make_registration_id());
if (!check('Admin sign-up works', signupOk($r), 'landed on ' . $r['path'] . ' | ' . flash($r['body']))) { dumpSignupForm($bA); }

/* =============================================================
 * 5. Sign-in, sign-out, second sign-in, wrong credentials
 * ============================================================= */
section('5. Sign-in and sign-out (including the second time)');
$wb = new Browser();
$e1 = login($wb, "smoke.nobody.$TS@example.com", $PW, 'student');
$m1 = flash($e1['body']);
$e2 = login($wb, $stuEmail, 'WrongPassword9', 'student');
$m2 = flash($e2['body']);
check('Unknown e-mail does not sign in', !isDashboard($e1) && $m1 !== '', 'landed on ' . $e1['path']);
check('Wrong password does not sign in', !isDashboard($e2) && $m2 !== '', 'landed on ' . $e2['path']);
check('Unknown e-mail and wrong password show the same message', $m1 !== '' && $m1 === $m2, "'$m1' vs '$m2'");
$e3 = login($wb, $stuEmail, $PW, 'counsellor');
check('Student cannot sign in through the Counsellor button', !isDashboard($e3), 'landed on ' . $e3['path']);
$e4 = login($wb, '', '', 'student');
check('Empty sign-in shows a message', !isDashboard($e4) && flash($e4['body']) !== '', 'landed on ' . $e4['path']);

$sb = new Browser();
$stale = $sb->get('/index.php');                     // keep an old form (old token)
$sess0 = $sb->cookieValue('/sess/i');
$l1 = login($sb, $stuEmail, $PW, 'student');
check('Student sign-in works (first time)', isDashboard($l1) && stripos($l1['path'], 'student') !== false, 'landed on ' . $l1['path'] . ' | ' . flash($l1['body']));
$sess1 = $sb->cookieValue('/sess/i');
check('Session id changes after sign-in', $sess0 === '' || $sess1 === '' || $sess0 !== $sess1, '', 'WARN');
$f = mainForm($stale['body']);
if ($f) {
    $ov = guessOverrides($f, $stuEmail, $PW, '', '', 'student', roleCandidates($stale['body']));
    $again = submitForm($sb, $stale, $f, $ov, '/log ?in|sign ?in|submit/i');
    check('An old sign-in form submitted after signing in does not crash', !str_contains($again['body'], 'Something went wrong') && $again['code'] < 500, 'HTTP ' . $again['code']);
}
$dash = $sb->get('/student_dashboard.php');
check('Student dashboard shows name and 96 questions', str_contains($dash['body'], $stuName) && str_contains($dash['body'], '96'), 'name or 96 not found');
$lo = logout($sb, $dash);
$after = $sb->get('/student_dashboard.php', false);
check('Sign-out works (dashboard now needs sign-in)', in_array($after['code'], [301, 302, 303, 307, 401, 403], true), 'HTTP ' . $after['code']);
$l2 = login($sb, $stuEmail, $PW, 'student');
check('Student sign-in works (SECOND time)', isDashboard($l2) && stripos($l2['path'], 'student') !== false, 'landed on ' . $l2['path'] . ' | ' . flash($l2['body']));
logout($sb, $sb->get('/student_dashboard.php'));
$l3 = login($sb, $stuEmail, $PW, 'student');
check('Student sign-in works (THIRD time)', isDashboard($l3), 'landed on ' . $l3['path']);

/* =============================================================
 * 6. Student assessment
 * ============================================================= */
section('6. Student assessment (96 questions)');
$st = $sb;   // signed in
$studentDone = false;
if (isset($flags['--fast'])) { info('Skipped (--fast).'); }
else {
    $r = $st->get('/consent.php');
    $cf = null; foreach (forms($r['body']) as $x) { if (!empty($x['checks'])) { $cf = $x; break; } }
    if (!$cf) { out('FAIL', 'Consent page has no checkbox form'); }
    else {
        $nocheck = submitForm($st, $r, $cf, array_fill_keys(array_keys($cf['checks']), false), '/agree|continue|accept|proceed|next/i');
        check('Consent: continuing without the checkbox is refused', $nocheck['path'] === 'consent.php', 'landed on ' . $nocheck['path']);
        $r = $st->get('/consent.php'); $cf = null; foreach (forms($r['body']) as $x) { if (!empty($x['checks'])) { $cf = $x; break; } }
        $r = submitForm($st, $r, $cf, [], '/agree|continue|accept|proceed|next/i');
        check('Consent accepted, student details loaded automatically, instructions open', $r['path'] === 'instruction.php', 'landed on ' . $r['path']);
        $ins = null; foreach (forms($r['body']) as $x) { if ($x['buttons']) { $ins = $x; break; } }
        if ($ins) {
            $early = submitForm($st, $r, $ins, [], '/start|begin|continue|next/i');
            check('Start is refused before 30 seconds', $early['path'] === 'instruction.php', 'landed on ' . $early['path']);
        }
        echo "INFO  Waiting 31 seconds for the instruction timer...\n"; sleep(31);
        $r = $st->get('/instruction.php');
        $ins = null; foreach (forms($r['body']) as $x) { if ($x['buttons']) { $ins = $x; break; } }
        if ($ins) { $r = submitForm($st, $r, $ins, [], '/start|begin|continue|next/i'); }
        check('After 30 seconds Start opens Section 1 instructions', (bool)preg_match('/section1/i', $r['path']), 'landed on ' . $r['path']);

        mt_srand(2026); $posts = 0; $guard = 0; $seen = []; $paths = []; $stuck = ''; $skipTested = false; $prevTested = false; $timerFound = false;
        $pick = function ($n, $rs) { return $rs[mt_rand(0, count($rs) - 1)]['v']; };
        while ($guard++ < 500) {
            if ($r['path'] === 'review.php') { break; }
            if (preg_match('/countdown|seconds? left|time remaining/i', textOf($r['body'])) && preg_match('/section\d_(dass|bfi|eqsq|home)/', $r['path'])) { $timerFound = true; }
            $paths[$r['path']] = true;
            $sig = md5($r['path'] . textOf($r['body']));
            $seen[$sig] = ($seen[$sig] ?? 0) + 1;
            if ($seen[$sig] > 4) { $stuck = $r['path']; break; }
            $qf = null; foreach (forms($r['body']) as $x) { if (!empty($x['radios'])) { $qf = $x; break; } }
            if ($qf) {
                $rn = array_keys($qf['radios'])[0];
                if (!$skipTested && $posts === 3) {
                    $skipTested = true;
                    $t = submitForm($st, $r, $qf, [$rn => false], '/next|continue|save/i');
                    check('A question cannot be skipped (answer is compulsory)', md5($t['path'] . textOf($t['body'])) === $sig, 'the next question opened without an answer');
                    $r = $t; continue;
                }
                if (!$prevTested && $posts === 5) {
                    $prevTested = true;
                    $hasPrev = false; foreach ($qf['buttons'] as $bt) { if (preg_match('/prev|back/i', $bt['label'])) { $hasPrev = true; } }
                    if ($hasPrev) {
                        $t = submitForm($st, $r, $qf, [$rn => false], '/prev|back/i');
                        check('Previous works without answering', md5($t['path'] . textOf($t['body'])) !== $sig, 'page did not change');
                        $r = $t; continue;
                    } else { out('WARN', 'No Previous button found on question page'); }
                }
                $r = submitForm($st, $r, $qf, [], '/next|continue|save/i', $pick);
                $posts++; continue;
            }
            $moved = false;
            foreach (forms($r['body']) as $x) { foreach ($x['buttons'] as $bt) { if (preg_match('/start|begin|continue/i', $bt['label']) && !preg_match('/log ?out|sign ?out/i', $bt['label'])) { $r = submitForm($st, $r, $x, [], '/start|begin|continue/i'); $moved = true; break 2; } } }
            if (!$moved) { foreach (links($r['body']) as $l) { if (preg_match('/^\s*(start|begin|continue)/i', $l['text'])) { $r = $st->get(absUrl($r['url'], $l['href'])); $moved = true; break; } } }
            if (!$moved) { $stuck = $r['path'] . ' (no Start button or link)'; break; }
        }
        check('Assessment reaches the review page', $r['path'] === 'review.php', 'stopped at ' . ($stuck ?: $r['path']));
        check('Answered at least 96 questions', $posts >= 96, "answered $posts");
        foreach (['section1_dass.php', 'section2_bfi.php', 'section3_eqsq.php', 'section4_home.php'] as $sp) { check("Visited $sp", isset($paths[$sp])); }
        foreach (['section1_instruction.php', 'section2_instruction.php', 'section3_instruction.php', 'section4_instruction.php'] as $sp) { check("Visited $sp (own instructions)", isset($paths[$sp])); }
        check('No countdown timer on question pages', !$timerFound, 'a timer/countdown text was found on a question page', 'WARN');
        if ($r['path'] === 'review.php') {
            $rv = $r;
            $go = null; foreach (links($rv['body']) as $l) { if (str_contains($l['href'], 'submit_survey')) { $go = $l; break; } }
            if (!$go) { foreach (forms($rv['body']) as $x) { if (str_contains($x['action'], 'submit_survey')) { $go = ['href' => $x['action']]; } } }
            $r = $go ? $st->get(absUrl($rv['url'], $go['href'])) : $st->get('/submit_survey.php');
            check('Submit page opens', $r['path'] === 'submit_survey.php', 'landed on ' . $r['path']);
            $cf2 = null; foreach (forms($r['body']) as $x) { if ($x['buttons'] && !str_contains($x['action'], 'logout')) { $cf2 = $x; } }
            if ($cf2) { $r = submitForm($st, $r, $cf2, [], '/confirm|submit|yes/i'); }
            check('Confirm opens the results page', $r['path'] === 'survey_success.php' || $r['path'] === 'student_results.php', 'landed on ' . $r['path']);
            $txt = textOf($r['body']);
            check('Results say Completed', (bool)preg_match('/Completed/', $txt) && !preg_match('/Not completed/i', $txt));
            foreach (['Emotional well-being', 'Personality assessment', 'Social and emotional skills', 'Family environment'] as $sn) { check("Results list section name: $sn", stripos($txt, $sn) !== false); }
            check('Results hide category names and scores', !preg_match('/\b(DASS|BFI|Depression|Anxiety|Stress|Extraversion|Agreeableness|Conscientiousness|Neuroticism|Openness|Healthy Adjustment|Mild Concerns|Significant Difficulties)\b|\bEQ\b|\bSQ\b/', $txt), 'a category/score word is visible to the student');
            $re = $st->get('/section1_dass.php');
            check('After submit, opening a section sends the student back to results', in_array($re['path'], ['survey_success.php', 'student_results.php'], true), 'landed on ' . $re['path']);
            $studentDone = true;
        }
    }
}

/* =============================================================
 * 7. Student must not reach other roles' data
 * ============================================================= */
section('7. A student must not reach admin or counsellor pages');
foreach (['admin_dashboard', 'admin_allocate', 'admin_reports', 'counsellor_dashboard', 'student_report', 'export_times'] as $pg) {
    $r = $st->get("/$pg.php?student_id=1&id=1");
    $leak = preg_match('/Psychological Assessment Report|Student list|Allocate counsellors|Cohort mean/i', $r['body']);
    check("Student opening /$pg.php is refused", !$leak && ($r['code'] >= 400 || !in_array($r['path'], [$pg . '.php'], true) || $r['code'] === 200 && !$leak), 'HTTP ' . $r['code'] . ' landed on ' . $r['path']);
}
$gs = $st->get('/get_students.php');
$js = json_decode($gs['body'], true);
check('Student cannot read the students list (get_students.php)', !(is_array($js) && array_is_list($js) && count($js) > 0 && is_array($js[0]) && isset($js[0]['email'])), 'student got a list of students');

/* =============================================================
 * 8. Admin
 * ============================================================= */
section('8. Admin');
$ad = login($bA, $admEmail, $PW, 'admin');
check('Admin sign-in works', isDashboard($ad) && stripos($ad['path'], 'admin') !== false, 'landed on ' . $ad['path'] . ' | ' . flash($ad['body']));
$ad = $bA->get('/admin_dashboard.php');
check('Admin dashboard lists the test student', str_contains($ad['body'], $stuEmail), 'e-mail not in the list');
check('Admin dashboard: HTML in a name is shown as text, not run', !str_contains($ad['body'], '<i>x</i>'), 'raw <i>x</i> found in the page (needs escaping)');
check('Admin dashboard has the counts and filters', (bool)preg_match('/Total students/i', $ad['body']) && (bool)preg_match('/Filter/i', $ad['body']));
$al = $bA->get('/admin_allocate.php');
$rowf = rowNode($al['body'], $stuEmail, '//form');
$allocated = false;
if (!$rowf) { out('FAIL', 'Allocation page has no assign form in the test student row'); }
else {
    $form = readForm($rowf[0][0], $rowf[0][1]);
    $ov = [];
    foreach ($form['selects'] as $n => $s) { foreach ($s['opts'] as $op) { if (str_contains($op['t'], $couEmail) || str_contains($op['t'], $couName)) { $ov[$n] = $op['v']; } } }
    check('Test counsellor appears in the allocation list', (bool)$ov, 'counsellor not found in the dropdown');
    if ($ov) {
        $r = submitForm($bA, $al, $form, $ov, '/assign|save|allocate/i');
        $allocated = (bool)preg_match('/success|assigned|allocated/i', $r['body']);
        check('Assigning a counsellor shows a success message', $allocated, flash($r['body']));
    }
}
$rp = $bA->get('/admin_reports.php');
check('Admin reports page opens', $rp['code'] === 200 && $rp['path'] === 'admin_reports.php');
check('Cohort mean table has a School column', (bool)preg_match('/>\s*School\s*</i', $rp['body']) || stripos(textOf($rp['body']), 'School') !== false, '', 'WARN');
$ex = $bA->get('/export_times.php');
check('Admin Excel/time export downloads', $ex['code'] === 200 && (str_contains($ex['ctype'], 'excel') || str_contains($ex['ctype'], 'csv') || str_contains($ex['ctype'], 'sheet') || isset($ex['headers']['content-disposition'])), 'type ' . $ex['ctype']);

/* =============================================================
 * 9. Counsellor
 * ============================================================= */
section('9. Counsellor');
$co = login($bC, $couEmail, $PW, 'counsellor');
check('Counsellor sign-in works', isDashboard($co) && stripos($co['path'], 'counsellor') !== false, 'landed on ' . $co['path'] . ' | ' . flash($co['body']));
$cd = $bC->get('/counsellor_dashboard.php');
check('Counsellor sees the allocated student', $allocated && str_contains($cd['body'], $stuName), $allocated ? 'student not in the list' : 'allocation did not succeed', $allocated ? 'FAIL' : 'WARN');
check('Cohort means table has a School column', stripos(textOf($cd['body']), 'School') !== false, '', 'WARN');
$gs = $bC->get('/get_students.php');
$js = json_decode($gs['body'], true);
$ownId = -1;
if (is_array($js)) { foreach ($js as $s) { if (($s['email'] ?? '') === $stuEmail) { $ownId = (int)$s['id']; } } }
check('get_students.php returns this counsellor\'s student as JSON', $ownId >= 0, 'student not in JSON (got: ' . substr($gs['body'], 0, 120) . ')');
check('get_students.php does not leak passwords or answers', !preg_match('/password|responses|hash/i', $gs['body']));
$regUrl = ''; $expUrl = '';
if ($allocated) {
    foreach (rowNode($cd['body'], $stuReg, '//a[@href]') as [$x, $a]) {
        $href = $a->getAttribute('href');
        if (str_contains($href, 'student_report')) { $regUrl = $href; }
        if (str_contains($href, 'export_times')) { $expUrl = $href; }
    }
    if ($regUrl === '') { foreach (links($cd['body']) as $l) { if (str_contains($l['href'], 'student_report') && $regUrl === '') { $regUrl = $l['href']; } } }
}
if ($regUrl !== '' && $studentDone) {
    $q = []; parse_str((string)parse_url($regUrl, PHP_URL_QUERY), $q);
    $idKey = 'student_id'; foreach ($q as $k => $v) { if ((int)$v === $ownId) { $idKey = $k; } }
    $expKey = $idKey;
    if ($expUrl !== '') { $eq = []; parse_str((string)parse_url($expUrl, PHP_URL_QUERY), $eq); foreach ($eq as $k => $v) { if ((int)$v === $ownId) { $expKey = $k; } } }
    $rep = $bC->get(absUrl($cd['url'], $regUrl));
    $rt = textOf($rep['body']);
    check('Report opens for the allocated student', stripos($rt, 'Psychological Assessment Report') !== false, 'landed on ' . $rep['path']);
    foreach (['Big Five', 'Emotional Quotient', 'Home Adjustment'] as $sec) { check("Report has section: $sec", stripos($rt, $sec) !== false); }
    check('Report has Depression, Anxiety and Stress', (bool)preg_match('/Depression/i', $rt) && (bool)preg_match('/Anxiety/i', $rt) && (bool)preg_match('/Stress/i', $rt));
    check('Report lists the score of each question', stripos($rt, 'Question scores') !== false && preg_match_all('/I found it hard to wind down/i', $rt) >= 1);
    check('Report has no mean scores for the individual student', !preg_match('/\bmean\b/i', $rt), 'the word "mean" appears', 'WARN');
    check('Report has an integrated summary', stripos($rt, 'summary') !== false, 'no "summary" text found', 'WARN');
    check('Report offers PDF, Excel and Print', (bool)preg_match('/PDF/i', $rt) && (bool)preg_match('/Excel/i', $rt) && (bool)preg_match('/Print/i', $rt));
    foreach (['pdf', 'excel'] as $fmt) {
        $d = $bC->get(absUrl($cd['url'], $regUrl) . '&export=' . $fmt);
        $okd = $d['code'] === 200 && strlen($d['body']) > 500 && (isset($d['headers']['content-disposition']) || str_contains($d['ctype'], $fmt) || str_contains($d['ctype'], 'sheet') || str_contains($d['ctype'], 'excel'));
        check("Report download ($fmt) works", $okd, 'HTTP ' . $d['code'] . ' type ' . $d['ctype'] . ' size ' . strlen($d['body']));
    }
    if ($expUrl !== '') {
        $d = $bC->get(absUrl($cd['url'], $expUrl));
        check('Time export for the allocated student works', $d['code'] === 200 && (isset($d['headers']['content-disposition']) || str_contains($d['ctype'], 'excel') || str_contains($d['ctype'], 'csv')), 'HTTP ' . $d['code'] . ' type ' . $d['ctype']);
    }
    echo "INFO  Trying other student ids as this counsellor (every report must be refused)...\n";
    $leaks = [];
    for ($i = 1; $i <= 40; $i++) {
        if ($i === $ownId) { continue; }
        $r = $bC->get(absUrl($cd['url'], 'student_report.php') . '?' . $idKey . '=' . $i);
        if (stripos(textOf($r['body']), 'Psychological Assessment Report') !== false) { $leaks[] = $i; }
        $r = $bC->get(absUrl($cd['url'], 'export_times.php') . '?' . $expKey . '=' . $i);
        if ($r['code'] === 200 && (isset($r['headers']['content-disposition']) || str_contains($r['ctype'], 'excel'))) {
            preg_match_all('/UAI\d{2}[A-Z]{2}\d{5}/', $r['body'], $mm);
            $others = array_diff(array_unique($mm[0]), [$stuReg]);
            if ($others) { $leaks[] = "export $i shows " . implode('/', $others); }
        }
    }
    check('Counsellor cannot open reports or exports of students who are not allocated to them (ids 1-40)', !$leaks, 'opened: ' . implode(', ', $leaks));
} else { out('WARN', 'Report checks skipped (student not completed/allocated, or the View report link was not found)'); }
foreach (['admin_dashboard', 'admin_allocate'] as $pg) {
    $r = $bC->get("/$pg.php");
    check("Counsellor opening /$pg.php is refused", !preg_match('/Allocate counsellors|Student list/i', $r['body']) && ($r['code'] >= 400 || $r['path'] !== "$pg.php"), 'HTTP ' . $r['code']);
}

/* =============================================================
 * 10. Optional: lockout
 * ============================================================= */
if (isset($flags['--lockout'])) {
    section('10. Sign-in lockout');
    $lb = new Browser();
    for ($i = 0; $i < 6; $i++) { login($lb, $couEmail, 'Wrong' . $i . 'Pass', 'counsellor'); }
    $r = login($lb, $couEmail, $PW, 'counsellor');
    check('After repeated failures even the correct password is refused for a while', !isDashboard($r), 'signed in anyway');
    if ($lockFile && is_file($lockFile)) { @unlink($lockFile); info('Lockout file cleared.'); }
}

/* =============================================================
 * 11. Database
 * ============================================================= */
section('11. Database');
$pdo = dbConnect();
if (!$pdo) { out('WARN', 'Database checks skipped. Run with DB_HOST=127.0.0.1 DB_PORT=3307 DB_NAME=safe_space DB_USER=root DB_PASS= to include them.'); }
else {
    try {
        $tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
        foreach (['users', 'overall_survey_responses', 'allocations'] as $t) { check("Table exists: $t", in_array($t, $tables, true)); }
        $extra = array_diff($tables, ['users', 'overall_survey_responses', 'allocations']);
        check('No unused extra tables', !$extra, implode(', ', $extra), 'WARN');
        $uniq = function (string $t, string $col) use ($pdo): bool {
            foreach ($pdo->query("SHOW INDEX FROM `$t`")->fetchAll(PDO::FETCH_ASSOC) as $i) { if ($i['Column_name'] === $col && (int)$i['Non_unique'] === 0) { return true; } }
            return false;
        };
        check('Unique index: users.email', $uniq('users', 'email'));
        check('Unique index: users.reg_number', $uniq('users', 'reg_number'), 'run: ALTER TABLE users ADD UNIQUE KEY uq_users_reg_number (reg_number);');
        check('Unique index: allocations.student_id', $uniq('allocations', 'student_id'));
        check('Unique index: overall_survey_responses.user_id', $uniq('overall_survey_responses', 'user_id'));
        $bad = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE password NOT LIKE '\$2y\$%' AND password NOT LIKE '\$argon2%'")->fetchColumn();
        check('All stored passwords are hashed', $bad === 0, "$bad rows are not hashed");
        $cs = $pdo->query("SELECT DEFAULT_CHARACTER_SET_NAME FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = DATABASE()")->fetchColumn();
        check('Database character set is utf8mb4', stripos((string)$cs, 'utf8mb4') !== false, (string)$cs, 'WARN');
        if ($studentDone) {
            $q = $pdo->prepare('SELECT s.* FROM overall_survey_responses s JOIN users u ON u.id = s.user_id WHERE u.email = ?');
            $q->execute([$stuEmail]); $row = $q->fetch(PDO::FETCH_ASSOC);
            if (!$row) { out('FAIL', 'No survey row saved for the test student'); }
            else {
                $vals = array_filter(explode(',', (string)$row['responses']), fn($v) => $v !== '');
                check('Saved answers: 96 values', count($vals) === 96, count($vals) . ' values');
                check('Survey is marked completed with a submit time', (int)$row['completed'] === 1 && !empty($row['submitted_at']), 'completed=' . $row['completed']);
                $tv = array_filter(explode(',', (string)($row['time_tracking'] ?? '')), fn($v) => $v !== '');
                check('Time per question was saved', count($tv) > 0, 'time_tracking is empty', 'WARN');
            }
        }
        if ($allocated) {
            $q = $pdo->prepare('SELECT COUNT(*) FROM allocations a JOIN users s ON s.id = a.student_id WHERE s.email = ?');
            $q->execute([$stuEmail]);
            check('Allocation row saved', (int)$q->fetchColumn() === 1);
        }
        $q = $pdo->prepare('SELECT COUNT(*) FROM users WHERE email = ?'); $q->execute([$stuEmail]);
        check('Duplicate sign-up did not create a second row', (int)$q->fetchColumn() === 1);
        if (isset($flags['--cleanup'])) {
            $n = $pdo->exec("DELETE FROM users WHERE email LIKE 'smoke.%@example.com'");
            info("Cleanup: removed $n smoke-test accounts (their answers and allocations go with them).");
        }
    } catch (Throwable $e) { out('WARN', 'Database check error: ' . $e->getMessage()); }
}

/* =============================================================
 * 12. Wording, leaks and the app log
 * ============================================================= */
section('12. Wording, error leaks and the app log');
$bad = ['University of Agriculture', 'University Ai University', 'college.edu', 'support@uai.edu', 'root@universalai.in', 'InfinityFree', 'Hawk'];
$hits = [];
foreach ($SEEN as $u => $body) { foreach ($bad as $s) { if (stripos($body, $s) !== false) { $hits[$s][] = basename(parse_url($u, PHP_URL_PATH) ?: $u); } } }
foreach ($hits as $s => $where) { out('FAIL', "Old or unwanted text \"$s\" found on: " . implode(', ', array_unique($where))); }
if (!$hits) { out('PASS', 'No old project names, wrong university names or old e-mail addresses on any page visited'); }
check('Footer says Universal Ai University somewhere', (function () use ($SEEN) { foreach ($SEEN as $b) { if (stripos($b, 'Universal Ai University') !== false) { return true; } } return false; })());
check('No PHP errors, warnings or SQL text on any page', !$LEAKS, implode('; ', array_slice(array_unique($LEAKS), 0, 5)));
if ($appLog && is_file($appLog)) {
    clearstatcache(); $now = filesize($appLog);
    if ($now > $logBefore) {
        $fh = fopen($appLog, 'rb'); fseek($fh, $logBefore); $addedLog = trim((string)stream_get_contents($fh)); fclose($fh);
        $lines = array_slice(array_values(array_filter(explode("\n", $addedLog), fn($l) => $l !== '' && !str_contains($l, 'CSRF validation failed for /signup.php'))), -5);
        if (!$lines) { out('PASS', 'logs/app.log only has the expected CSRF refusal from the token test'); } else
        out('WARN', "logs/app.log grew by " . ($now - $logBefore) . ' bytes during the test. Last lines: ' . implode(' || ', $lines));
    } else { out('PASS', 'logs/app.log has no new errors'); }
} else { info('logs/app.log not found (pass the project path as the 2nd argument to include it)'); }
if ($lockFile && is_file($lockFile)) { @unlink($lockFile); }

/* ---------- summary ---------- */
echo "\n==================== SUMMARY ====================\n";
echo "PASS: {$R['PASS']}   FAIL: {$R['FAIL']}   WARN: {$R['WARN']}\n";
if ($FAILS) { echo "\nFAILED:\n"; foreach ($FAILS as $f) { echo " - $f\n"; } }
if ($WARNS) { echo "\nWARNINGS:\n"; foreach ($WARNS as $f) { echo " - $f\n"; } }
if (!isset($flags['--cleanup'])) {
    echo "\nTest accounts were created (e-mail smoke.*@example.com). Remove them with:\n";
    echo "  mysql -h 127.0.0.1 -P 3307 -u root safe_space -e \"DELETE FROM users WHERE email LIKE 'smoke.%@example.com';\"\n";
}
echo "\nCopy everything above and send it back for review.\n";
exit($R['FAIL'] > 0 ? 1 : 0);
