<?php

// AI-Generated: Uses OpenCode (Claude)
// Web installer for hosts without shell access. Runs only while there is no .env
// file, and requires a token that only someone with file access can read.

use App\Models\User;
use Illuminate\Contracts\Console\Kernel;

$root = dirname(__DIR__);
$tokenFile = $root.'/storage/app/install-token.txt';

header('X-Frame-Options: DENY');
header('Cache-Control: no-store');

if (! is_file($tokenFile)) {
    file_put_contents($tokenFile, bin2hex(random_bytes(16)));
}

$fields = [
    'token' => ['Installation token (from storage/app/install-token.txt)', 'text', ''],
    'app_url' => ['Site URL', 'url', (empty($_SERVER['HTTPS']) ? 'http' : 'https').'://'.($_SERVER['HTTP_HOST'] ?? 'localhost').$base],
    'db_host' => ['Database host', 'text', 'localhost'],
    'db_port' => ['Database port', 'number', '3306'],
    'db_database' => ['Database name', 'text', ''],
    'db_username' => ['Database user', 'text', ''],
    'db_password' => ['Database password', 'password', ''],
    'mail_from' => ['Sender email address', 'email', ''],
    'name' => ['Administrator name', 'text', ''],
    'username' => ['Administrator username', 'text', ''],
    'email' => ['Administrator email', 'email', ''],
    'password' => ['Administrator password (min. 8 characters)', 'password', ''],
];
$input = [];
foreach ($fields as $key => [, $type, $default]) {
    $input[$key] = is_string($_POST[$key] ?? null) ? ($type === 'password' ? $_POST[$key] : trim($_POST[$key])) : $default;
}

$error = null;
$done = false;

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    try {
        if (! hash_equals(trim((string) file_get_contents($tokenFile)), $input['token'])) {
            throw new RuntimeException('The installation token does not match.');
        }
        if (strlen($input['password']) < 8 || ! filter_var($input['email'], FILTER_VALIDATE_EMAIL) || ! preg_match('/^[\w-]{1,60}$/', $input['username']) || $input['name'] === '') {
            throw new RuntimeException('Check the administrator details.');
        }

        $values = [
            'APP_KEY' => 'base64:'.base64_encode(random_bytes(32)),
            'APP_URL' => rtrim($input['app_url'], '/'),
            'DB_HOST' => $input['db_host'],
            'DB_PORT' => $input['db_port'],
            'DB_DATABASE' => $input['db_database'],
            'DB_USERNAME' => $input['db_username'],
            'DB_PASSWORD' => $input['db_password'],
            'MAIL_MAILER' => 'sendmail',
            'MAIL_FROM_ADDRESS' => $input['mail_from'],
            'SESSION_SECURE_COOKIE' => str_starts_with($input['app_url'], 'https://') ? 'true' : 'false',
        ];
        $env = file_get_contents($root.'/.env.example');
        foreach ($values as $key => $value) {
            if (preg_match('/[\r\n\']/', $value)) {
                throw new RuntimeException("Line breaks and single quotes are not supported in {$key}.");
            }
            $env = preg_replace_callback("/^{$key}=.*$/m", fn () => "{$key}='{$value}'", $env);
        }

        // Check the database before anything is written.
        new PDO("mysql:host={$input['db_host']};port={$input['db_port']};dbname={$input['db_database']}", $input['db_username'], $input['db_password']);

        if (file_put_contents($root.'/.env', $env) === false) {
            throw new RuntimeException('Cannot write the .env file.');
        }
        @chmod($root.'/.env', 0600);

        try {
            require $root.'/vendor/autoload.php';
            $app = require $root.'/bootstrap/app.php';
            $kernel = $app->make(Kernel::class);
            $kernel->bootstrap();
            $kernel->call('migrate', ['--force' => true]);

            $user = User::firstOrNew(['email' => mb_strtolower($input['email'])]);
            $user->fill(['name' => $input['name'], 'username' => $input['username'], 'password' => $input['password']]);
            $user->is_admin = true;
            $user->email_verified_at = now();
            $user->save();
        } catch (Throwable $e) {
            @unlink($root.'/.env');
            throw $e;
        }

        @unlink($tokenFile);
        $done = true;
    } catch (Throwable $e) {
        $error = $e->getMessage();
    }
}

$h = fn (string $s) => htmlspecialchars($s, ENT_QUOTES);
?>
<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Install ConfHarbor</title>
<style>body{font:16px system-ui,sans-serif;max-width:32rem;margin:2rem auto;padding:0 1rem;color:#002B6B}label{display:block;margin:.8rem 0}input{display:block;width:100%;box-sizing:border-box;padding:.5rem;margin-top:.2rem}button{padding:.6rem 1.2rem;background:#006EE6;color:#fff;border:0;border-radius:.3rem}.error{color:#b00020}</style></head><body>
<h1>Install ConfHarbor</h1>
<?php if ($done) { ?>
<p>Installation complete. <a href="<?= $h(rtrim($input['app_url'], '/')) ?>/cfp/admin">Open the administration</a>.</p>
<p>Review the mail settings in the <code>.env</code> file.</p>
<?php } else { ?>
<?php if ($error) { ?><p class="error"><?= $h($error) ?></p><?php } ?>
<form method="post" autocomplete="off">
<?php foreach ($fields as $key => [$label, $type]) { ?>
<label><?= $h($label) ?><input type="<?= $type ?>" name="<?= $key ?>" value="<?= $type === 'password' ? '' : $h($input[$key]) ?>"<?= $key === 'db_password' ? '' : ' required' ?>></label>
<?php } ?>
<button>Install</button>
</form>
<?php } ?>
</body></html>
