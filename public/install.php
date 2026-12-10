<?php
/**
 * Instalator pentru găzduire cPanel fără SSH, Composer sau Node.
 *
 * Pornește numai dacă:  1) aplicația nu este instalată (lipsește storage/app/installed.lock) și
 *                       2) proprietarul a creat storage/install.secret (minimum 20 de caractere) din File Manager.
 * După instalarea reușită scrie fișierul de blocare, șterge secretul și răspunde 404 la orice cerere ulterioară.
 * Configurarea (.env) se scrie în rădăcina aplicației, în afara directorului public.
 */
$root = dirname(__DIR__);
$lock = $root.'/storage/app/installed.lock';
$secretFile = $root.'/storage/install.secret';

if (is_file($lock) || is_file($root.'/.env')) {
    http_response_code(404);
    exit('Not found');
}
header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store');
header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; form-action 'self'");
session_name('argento_install');
session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Strict']);
$_SESSION['csrf'] ??= bin2hex(random_bytes(24));
$e = fn ($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');

// ——— verificarea mediului ———
$checks = [];
$checks['PHP 8.2 sau mai nou (găsit: '.PHP_VERSION.')'] = PHP_VERSION_ID >= 80200;
foreach (['pdo_mysql', 'mbstring', 'openssl', 'json', 'fileinfo', 'ctype', 'tokenizer', 'xml', 'dom', 'curl', 'intl', 'zip', 'sodium', 'gd'] as $ext) {
    $checks["Extensia {$ext}"] = extension_loaded($ext);
}
foreach (['storage', 'storage/app', 'storage/framework/cache', 'storage/framework/sessions', 'storage/framework/views', 'storage/logs', 'bootstrap/cache', 'public/media'] as $d) {
    @mkdir($root.'/'.$d, 0775, true);
    $checks["Director cu drept de scriere: {$d}"] = is_writable($root.'/'.$d);
}
$checks['Rădăcina aplicației permite scrierea fișierului .env'] = is_writable($root);
$checks['Dependențele sunt în arhivă (vendor/autoload.php)'] = is_file($root.'/vendor/autoload.php');
$checks['Directorul public este separat de aplicație (.env nu este accesibil din web)'] = ! is_file(__DIR__.'/.env') && ! is_dir(__DIR__.'/vendor');
$memory = ini_get('memory_limit');
$checks["Memorie PHP cel puțin 128M (găsit: {$memory})"] = $memory === '-1' || (int) $memory >= 128 || stripos($memory, 'G') !== false;
$secret = is_file($secretFile) ? trim((string) file_get_contents($secretFile)) : '';
$checks['Secretul de instalare există (storage/install.secret, minimum 20 de caractere)'] = strlen($secret) >= 20;
$envOk = ! in_array(false, $checks, true);

$errors = [];
$done = false;
$in = fn ($k, $d = '') => trim((string) ($_POST[$k] ?? $d));

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $envOk) {
    $_SESSION['tries'] = ($_SESSION['tries'] ?? 0) + 1;
    if (! hash_equals($_SESSION['csrf'], (string) ($_POST['csrf'] ?? ''))) {
        $errors[] = 'Sesiune expirată. Reîncărcați pagina.';
    } elseif ($_SESSION['tries'] > 10) {
        $errors[] = 'Prea multe încercări. Închideți browserul și reveniți.';
    } elseif (! hash_equals($secret, (string) ($_POST['secret'] ?? ''))) {
        usleep(700000);
        $errors[] = 'Secret de instalare greșit.';
    } else {
        $url = rtrim($in('app_url'), '/');
        if (! preg_match('#^https?://[a-z0-9.-]+(:\d+)?$#i', $url)) {
            $errors[] = 'Adresa site-ului trebuie să fie de forma https://domeniu.md';
        }
        if (! filter_var($in('admin_email'), FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'E-mailul administratorului nu este valid.';
        }
        if (strlen((string) ($_POST['admin_password'] ?? '')) < 12) {
            $errors[] = 'Parola administratorului: minimum 12 caractere.';
        }
        foreach (['db_host', 'db_name', 'db_user'] as $k) {
            if (! preg_match('/^[A-Za-z0-9_.\-]+$/', $in($k))) {
                $errors[] = "Valoare nepermisă pentru {$k}.";
            }
        }
        if (! $errors) {
            try {
                $pdo = new PDO("mysql:host={$in('db_host')};port=".(int) $in('db_port', '3306').";dbname={$in('db_name')};charset=utf8mb4", $in('db_user'), (string) ($_POST['db_pass'] ?? ''), [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
                if ((int) $pdo->query('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE()')->fetchColumn() > 0 && empty($_POST['allow_existing'])) {
                    $errors[] = 'Baza de date nu este goală. Folosiți o bază nouă sau bifați explicit continuarea (tabelele existente cu aceleași nume vor bloca migrarea).';
                }
            } catch (Throwable $t) {
                $errors[] = 'Conectarea la baza de date a eșuat: '.$t->getMessage();
            }
        }
        if (! $errors) {
            $q = fn ($v) => '"'.str_replace(['\\', '"', '$', "\n", "\r"], ['\\\\', '\\"', '\\$', '', ''], (string) $v).'"';
            $env = strtr((string) file_get_contents($root.'/.env.example'), ["\r" => '']);
            $set = [
                'APP_KEY' => 'base64:'.base64_encode(random_bytes(32)), 'APP_URL' => $url,
                'DB_HOST' => $in('db_host'), 'DB_PORT' => (string) (int) $in('db_port', '3306'), 'DB_DATABASE' => $in('db_name'), 'DB_USERNAME' => $in('db_user'), 'DB_PASSWORD' => $q($_POST['db_pass'] ?? ''),
                'SESSION_SECURE_COOKIE' => str_starts_with($url, 'https://') ? 'true' : 'false',
            ];
            foreach ($set as $k => $v) {
                $env = preg_replace('/^'.$k.'=.*$/m', $k.'='.str_replace('\\', '\\\\', $v), $env, 1);
            }
            file_put_contents($root.'/.env', $env, LOCK_EX);
            @chmod($root.'/.env', 0600);
            try {
                require $root.'/vendor/autoload.php';
                $app = require $root.'/bootstrap/app.php';
                $kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
                $kernel->bootstrap();
                $steps = [['migrate', ['--force' => true]], ['db:seed', ['--force' => true]],
                    ['argento:make-user', ['email' => $in('admin_email'), 'name' => $in('admin_name', 'Administrator'), 'role' => 'admin', '--password' => (string) $_POST['admin_password']]]];
                foreach ($steps as [$cmd, $args]) {
                    if ($kernel->call($cmd, $args) !== 0) {
                        throw new RuntimeException("Pasul „{$cmd}” a eșuat: ".$kernel->output());
                    }
                }
                file_put_contents($lock, json_encode(['installed_at' => gmdate('c'), 'version' => trim((string) @file_get_contents($root.'/VERSION'))]), LOCK_EX);
                @unlink($secretFile);
                session_destroy();
                $done = true;
            } catch (Throwable $t) {
                @unlink($root.'/.env'); // instalarea se poate relua; tabelele create rămân, de aceea reluarea cere bifa explicită
                $errors[] = 'Instalarea a eșuat: '.$t->getMessage();
            }
        }
    }
}
?><!doctype html><html lang="ro"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>Instalare Argento</title>
<style>body{font:16px/1.5 system-ui,sans-serif;max-width:720px;margin:24px auto;padding:0 16px;color:#111}h1{border-bottom:4px solid #FFD400;padding-bottom:8px}
label{display:block;margin:12px 0 4px;font-weight:600}input[type=text],input[type=password],input[type=email],input[type=number]{width:100%;padding:10px;border:2px solid #111;border-radius:6px;font:inherit;box-sizing:border-box}
button{background:#FFD400;border:2px solid #111;border-radius:6px;padding:12px 20px;font:inherit;font-weight:700;margin-top:18px;cursor:pointer}.ok{color:#166534}.bad{color:#b91c1c;font-weight:700}
.err{background:#fee2e2;border:1px solid #b91c1c;padding:10px;border-radius:6px;margin:10px 0}ul{padding-left:20px}fieldset{border:1px solid #ccc;border-radius:8px;margin:16px 0;padding:8px 16px 16px}</style></head><body>
<h1>Instalare Argento Moldova</h1>
<?php if ($done) { ?>
  <p class="ok"><strong>Instalare încheiată.</strong> Instalatorul s-a închis și nu mai poate fi deschis.</p>
  <ul><li>Intrați în <a href="/admin">/admin</a> cu e-mailul și parola alese; la prima autentificare configurați codul din aplicația de autentificare (2FA).</li>
  <li>În cPanel → Cron Jobs adăugați, la 5 minute: <code>php <?= $e($root) ?>/artisan argento:cron</code></li>
  <li>Site-ul pornește în modul staging (neindexat, e-mailurile nu pleacă).</li></ul>
<?php } else { ?>
  <h2>1. Verificarea mediului</h2><ul><?php foreach ($checks as $label => $ok) { ?><li class="<?= $ok ? 'ok' : 'bad' ?>"><?= $ok ? '✓' : '✗' ?> <?= $e($label) ?></li><?php } ?></ul>
  <?php foreach ($errors as $err) { ?><div class="err"><?= $e($err) ?></div><?php } ?>
  <?php if (! $envOk) { ?><p class="bad">Remediați punctele marcate și reîncărcați pagina.</p><?php } else { ?>
  <form method="post" autocomplete="off"><input type="hidden" name="csrf" value="<?= $e($_SESSION['csrf']) ?>">
    <h2>2. Configurare</h2>
    <label for="secret">Secretul de instalare (conținutul fișierului storage/install.secret)</label><input id="secret" type="password" name="secret" required>
    <label for="app_url">Adresa site-ului</label><input id="app_url" type="text" name="app_url" required value="<?= $e($in('app_url', (($_SERVER['HTTPS'] ?? '') === 'on' ? 'https://' : 'http://').($_SERVER['HTTP_HOST'] ?? ''))) ?>">
    <fieldset><legend>Baza de date MySQL (creată în cPanel)</legend>
      <label for="db_host">Server</label><input id="db_host" type="text" name="db_host" required value="<?= $e($in('db_host', 'localhost')) ?>">
      <label for="db_port">Port</label><input id="db_port" type="number" name="db_port" value="<?= $e($in('db_port', '3306')) ?>">
      <label for="db_name">Nume bază</label><input id="db_name" type="text" name="db_name" required value="<?= $e($in('db_name')) ?>">
      <label for="db_user">Utilizator</label><input id="db_user" type="text" name="db_user" required value="<?= $e($in('db_user')) ?>">
      <label for="db_pass">Parolă</label><input id="db_pass" type="password" name="db_pass">
      <label><input type="checkbox" name="allow_existing" value="1"> Baza conține deja tabele și continui pe răspunderea mea</label></fieldset>
    <fieldset><legend>Administrator</legend>
      <label for="admin_name">Nume</label><input id="admin_name" type="text" name="admin_name" required value="<?= $e($in('admin_name')) ?>">
      <label for="admin_email">E-mail</label><input id="admin_email" type="email" name="admin_email" required value="<?= $e($in('admin_email')) ?>">
      <label for="admin_password">Parolă (minimum 12 caractere)</label><input id="admin_password" type="password" name="admin_password" required minlength="12"></fieldset>
    <button>Instalează</button></form><?php } ?>
<?php } ?>
</body></html>
