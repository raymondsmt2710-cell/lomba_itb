<?php
/**
 * Pantau Api — Database Installer
 *
 * One command to get a working database:
 *
 *   php database/install.php              # create + migrate + seed
 *   php database/install.php --fresh      # drop and rebuild from scratch
 *   php database/install.php --schema     # tables only, no demo data
 *   php database/install.php --check      # report status, change nothing
 *
 * Design notes:
 *   · Reads config/database.php, so it targets whatever credentials the app
 *     already uses. No second source of truth.
 *   · Creates the database itself if missing (schema.sql also does this, but
 *     we check first so the error message is useful, not a raw PDO exception).
 *   · Seeding is idempotent: seed.sql is plain INSERT and would fail on a
 *     second run, so we only seed when the tables are empty unless --fresh.
 *   · Exits non-zero on failure so CI / scripts can detect it.
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("This installer runs from the command line only.\n");
}

require_once __DIR__ . '/../config/database.php';

/* ─── Argument parsing ──────────────────────────────────────────────────── */

$args  = array_slice($argv, 1);
$fresh = in_array('--fresh', $args, true);
$noSeed = in_array('--schema', $args, true);
$checkOnly = in_array('--check', $args, true);
$quiet = in_array('--quiet', $args, true);

/* ─── Tiny output helpers ───────────────────────────────────────────────── */

$c = static function (string $text, string $colour) use ($quiet): string {
    if ($quiet) {
        return $text;
    }
    $codes = ['green' => '32', 'red' => '31', 'yellow' => '33', 'dim' => '2', 'bold' => '1', 'cyan' => '36'];
    // Respect NO_COLOR (https://no-color.org) and non-TTY output
    if (getenv('NO_COLOR') !== false || (function_exists('stream_isatty') && !stream_isatty(STDOUT))) {
        return $text;
    }
    return "\033[" . ($codes[$colour] ?? '0') . 'm' . $text . "\033[0m";
};

$say = static function (string $msg) use ($quiet): void {
    if (!$quiet) {
        fwrite(STDOUT, $msg . PHP_EOL);
    }
};
$ok   = static fn(string $m) => $say('  ' . $c('✓', 'green') . ' ' . $m);
$warn = static fn(string $m) => $say('  ' . $c('!', 'yellow') . ' ' . $m);
$fail = static function (string $m) use ($c, $quiet): void {
    if (!$quiet) {
        fwrite(STDERR, '  ' . $c('✗', 'red') . ' ' . $m . PHP_EOL);
    }
};
$step = static fn(string $m) => $say(PHP_EOL . $c($m, 'bold'));

/* ─── Connect (without a database selected first) ───────────────────────── */

$step('Connecting to MySQL');

$port   = DB_PORT;
$host   = DB_HOST;
$socket = DB_SOCKET;

// First connect to the server without dbname, so we can CREATE DATABASE.
$serverDsn = $socket !== ''
    ? sprintf('mysql:unix_socket=%s;charset=%s', $socket, DB_CHARSET)
    : sprintf('mysql:host=%s;port=%s;charset=%s', $host, $port, DB_CHARSET);

$pdoOptions = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $server = new PDO($serverDsn, DB_USER, DB_PASS, $pdoOptions);
    $version = $server->getAttribute(PDO::ATTR_SERVER_VERSION);
    $ok('Connected to MySQL ' . $version);
} catch (PDOException $e) {
    $fail('Cannot connect to MySQL: ' . $e->getMessage());
    $say('');
    $say($c('What to check:', 'bold'));
    $say('  · Is the MySQL service running?');
    $say('    Windows (Laragon): start mysqld, or use the Laragon menu.');
    $say('    Linux:             sudo systemctl start mysql');
    $say('  · Are the credentials right? They live in config/database.php');
    $say('    or the DB_HOST / DB_PORT / DB_USER / DB_PASS environment variables.');
    $say('');
    $say('  Current settings: host=' . $host . ' port=' . $port . ' user=' . DB_USER . ' db=' . DB_NAME);
    exit(1);
}

/* ─── Check / plan ──────────────────────────────────────────────────────── */

$dbExists = (bool)$server->query(
    'SELECT 1 FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = ' . $server->quote(DB_NAME)
)->fetchColumn();
if ($checkOnly) {
    $step('Database status');
    $say('  Host      : ' . $host . ($socket !== '' ? " (socket $socket)" : ":$port"));
    $say('  User      : ' . DB_USER);
    $say('  Database  : ' . DB_NAME . ' — ' . ($dbExists ? $c('exists', 'green') : $c('missing', 'red')));

    if ($dbExists) {
        $tableCount = (int)$server->query(
            'SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = ' . $server->quote(DB_NAME)
        )->fetchColumn();

        $rowCount = 0;
        try {
            $db = new PDO(str_replace('charset=', 'dbname=' . DB_NAME . ';charset=', $serverDsn), DB_USER, DB_PASS, $pdoOptions);
            $rowCount = (int)$db->query('SELECT COUNT(*) FROM fire_reports')->fetchColumn();
        } catch (PDOException $e) {
            $warn('Could not count reports: ' . $e->getMessage());
        }
        $say('  Tables    : ' . $tableCount);
        $say('  Reports   : ' . $rowCount);
    }
    exit(0);
}

/* ─── Create database ───────────────────────────────────────────────────── */

$step('Preparing database “' . DB_NAME . '”');

if ($dbExists && $fresh) {
    $server->exec('DROP DATABASE `' . str_replace('`', '``', DB_NAME) . '`');
    $ok('Dropped existing database (--fresh)');
    $dbExists = false;
}

if (!$dbExists) {
    $server->exec(
        'CREATE DATABASE `' . str_replace('`', '``', DB_NAME) . '`'
        . ' CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci'
    );
    $ok('Created database');
} else {
    $ok('Database already exists — keeping data');
}

/* ─── Load schema ───────────────────────────────────────────────────────── */

$step('Applying schema');

$dbDsn = $socket !== ''
    ? sprintf('mysql:unix_socket=%s;dbname=%s;charset=%s', $socket, DB_NAME, DB_CHARSET)
    : sprintf('mysql:host=%s;port=%s;dbname=%s;charset=%s', $host, $port, DB_NAME, DB_CHARSET);

try {
    $db = new PDO($dbDsn, DB_USER, DB_PASS, $pdoOptions);
} catch (PDOException $e) {
    $fail('Cannot open database: ' . $e->getMessage());
    exit(1);
}

/**
 * Split a .sql file into statements.
 *
 * Naive `explode(';')` breaks on semicolons inside strings, so we walk the
 * file and track quotes. Comments (-- and /* *\/) are stripped, which also
 * makes the files safe to re-run.
 */
$splitSql = static function (string $sql): array {
    $statements = [];
    $buffer = '';
    $len = strlen($sql);
    $inSingle = false;
    $inDouble = false;
    $inLineComment = false;
    $inBlockComment = false;

    for ($i = 0; $i < $len; $i++) {
        $ch = $sql[$i];
        $next = $i + 1 < $len ? $sql[$i + 1] : '';

        if ($inLineComment) {
            if ($ch === "\n") { $inLineComment = false; }
            continue;
        }
        if ($inBlockComment) {
            if ($ch === '*' && $next === '/') { $inBlockComment = false; $i++; }
            continue;
        }
        if (!$inSingle && !$inDouble && $ch === '-' && $next === '-') { $inLineComment = true; $i++; continue; }
        if (!$inSingle && !$inDouble && $ch === '#') { $inLineComment = true; continue; }
        if (!$inSingle && !$inDouble && $ch === '/' && $next === '*') { $inBlockComment = true; $i++; continue; }

        if ($ch === "'" && !$inDouble) {
            // Handle escaped '' inside single quotes
            if ($inSingle && $next === "'") { $buffer .= $ch . $next; $i++; continue; }
            $inSingle = !$inSingle;
        } elseif ($ch === '"' && !$inSingle) {
            $inDouble = !$inDouble;
        }

        if ($ch === ';' && !$inSingle && !$inDouble) {
            $trimmed = trim($buffer);
            if ($trimmed !== '') { $statements[] = $trimmed; }
            $buffer = '';
            continue;
        }
        $buffer .= $ch;
    }

    $trimmed = trim($buffer);
    if ($trimmed !== '') { $statements[] = $trimmed; }
    return $statements;
};

$schemaFile = __DIR__ . '/schema.sql';
if (!is_file($schemaFile)) {
    $fail('schema.sql not found at ' . $schemaFile);
    exit(1);
}

$schemaStatements = $splitSql((string)file_get_contents($schemaFile));
$applied = 0;
foreach ($schemaStatements as $statement) {
    // schema.sql contains CREATE DATABASE / USE; the installer already did both.
    if (preg_match('/^(CREATE\s+DATABASE|USE\s)/i', $statement)) {
        continue;
    }
    $db->exec($statement);
    $applied++;
}
$ok($applied . ' schema ' . ($applied === 1 ? 'statement' : 'statements') . ' applied');

/* ─── Seed demo data ────────────────────────────────────────────────────── */

$tableCount = (int)$db->query(
    'SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE()'
)->fetchColumn();

if ($noSeed) {
    $step('Skipping demo data (--schema)');
} else {
    $step('Loading demonstration data');

    $seedFile = __DIR__ . '/seed.sql';
    if (!is_file($seedFile)) {
        $warn('seed.sql not found — skipping');
    } else {
        $reportCount = (int)$db->query('SELECT COUNT(*) FROM fire_reports')->fetchColumn();
        $coordCount  = (int)$db->query('SELECT COUNT(*) FROM coordinators')->fetchColumn();

        if ($coordCount > 0 && $reportCount > 0) {
            $ok('Data present — nothing to seed (use --fresh to reset)');
        } else {
            $seedStatements = $splitSql((string)file_get_contents($seedFile));
            $db->beginTransaction();
            try {
                foreach ($seedStatements as $statement) {
                    if (preg_match('/^USE\s/i', $statement)) { continue; }
                    $db->exec($statement);
                }
                $db->commit();
                $ok(count($seedStatements) . ' seed statements loaded');
            } catch (PDOException $e) {
                $db->rollBack();
                $fail('Seeding failed: ' . $e->getMessage());
                $say('  The database was left unchanged.');
                exit(1);
            }
        }
    }
}

/* ─── Verify ────────────────────────────────────────────────────────────── */

$step('Verifying');

$expected = ['coordinators', 'community_posts', 'equipment', 'fire_reports', 'dispatched_equipment'];
$missing = [];
foreach ($expected as $table) {
    $found = (int)$db->query(
        'SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '
        . $db->quote($table)
    )->fetchColumn();
    if ($found === 0) { $missing[] = $table; }
}

if ($missing !== []) {
    $fail('Missing tables: ' . implode(', ', $missing));
    exit(1);
}
$ok(count($expected) . ' tables present');

$counts = [];
foreach ($expected as $table) {
    $counts[$table] = (int)$db->query("SELECT COUNT(*) FROM `$table`")->fetchColumn();
}

foreach ($counts as $table => $n) {
    $say('     ' . str_pad($table, 22) . $c((string)$n, 'cyan'));
}

// Sanity check: the demo coordinator must be able to log in.
$hash = $db->query("SELECT password FROM coordinators WHERE username = 'coordinator1'")->fetchColumn();
if ($hash && password_verify('flameguard123', (string)$hash)) {
    $ok('Demo login works (coordinator1 / flameguard123)');
} elseif ($hash) {
    $warn('coordinator1 exists but the demo password does not match');
} else {
    $warn('No demo coordinator account (you started with --schema)');
}

/* ─── Done ──────────────────────────────────────────────────────────────── */

$say('');
$say($c('Database ready.', 'green') . ' Start the app with:  php -S localhost:8080 router.php');
$say('');
exit(0);
