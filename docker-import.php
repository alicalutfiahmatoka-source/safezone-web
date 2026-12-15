<?php
// One-time import of safezone_db.sql when the database has no tables yet.
$h = getenv('DB_HOST') ?: 'localhost';
$pdo = null;
for ($i = 0; $i < 20 && !$pdo; $i++) {
    try {
        $pdo = new PDO(
            "mysql:host={$h};port=" . (getenv('DB_PORT') ?: '3306') . ";dbname=" . (getenv('DB_NAME') ?: 'safezone_db') . ";charset=utf8mb4",
            getenv('DB_USER') ?: 'root', getenv('DB_PASSWORD') ?: '',
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );
    } catch (PDOException $e) { fwrite(STDERR, "import: waiting for database\n"); sleep(3); }
}
if (!$pdo) { fwrite(STDERR, "import: database unreachable, skipping\n"); exit(0); }
if ($pdo->query("SHOW TABLES LIKE 'users'")->fetch()) { echo "import: tables exist, skipping\n"; exit(0); }
try {
    $pdo->exec(file_get_contents(__DIR__ . '/safezone_db.sql'));
    echo "import: safezone_db.sql imported\n";
} catch (Throwable $e) { fwrite(STDERR, "import failed: " . $e->getMessage() . "\n"); }
