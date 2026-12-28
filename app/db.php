<?php
declare(strict_types=1);

const ROOT = __DIR__.'/..';
// Naikkan setiap kali migrate() berubah.
const SCHEMA_VERSION = 2;
function db(): PDO {
    static $pdo;
    if ($pdo) return $pdo;
    // DB_PATH disediakan hosting CodeIn (/data/app.db), di luar folder kode agar data aman saat deploy.
    $file = getenv('DB_PATH') ?: ROOT.'/var/kampus.sqlite';
    $dsn = getenv('DB_DSN') ?: 'sqlite:'.$file;
    if (getenv('APP_ENV') === 'production' && !getenv('DB_DSN') && !getenv('DB_PATH')) {
        throw new RuntimeException('Tentukan DB_DSN atau DB_PATH untuk produksi.');
    }
    if (!getenv('DB_DSN') && !is_dir(dirname($file))) @mkdir(dirname($file),0700,true);
    $pdo = new PDO($dsn, getenv('DB_USER') ?: null, getenv('DB_PASSWORD') ?: null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false
    ]);
    if (str_starts_with($dsn, 'sqlite:')) {
        $pdo->exec('PRAGMA foreign_keys=ON');
        $pdo->exec('PRAGMA busy_timeout=5000');
        if (!getenv('DB_DSN') && $pdo->query('PRAGMA user_version')->fetchColumn()<SCHEMA_VERSION) prepareSqlite($pdo,$file);
    }
    return $pdo;
}
// Membuat atau memperbarui tabel. Kunci berkas mencegah dua worker menyiapkannya bersamaan.
function prepareSqlite(PDO $pdo, string $file): void {
    $lock = fopen($file.'.lock','c');
    if (!$lock || !flock($lock,LOCK_EX)) throw new RuntimeException('Database tidak bisa disiapkan.');
    try {
        if ($pdo->query('PRAGMA user_version')->fetchColumn()<SCHEMA_VERSION) {
            migrate();
            $pdo->exec('PRAGMA user_version='.SCHEMA_VERSION);
        }
    } finally {
        flock($lock,LOCK_UN);
        fclose($lock);
    }
}
function mysqlDriver(): bool { return db()->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql'; }
function run(string $sql, array $args=[]): PDOStatement {
    $q = db()->prepare($sql);
    $q->execute($args);
    return $q;
}
function one(string $sql, array $args=[]): ?array { return run($sql,$args)->fetch() ?: null; }
function rows(string $sql, array $args=[]): array { return run($sql,$args)->fetchAll(); }
function atomic(callable $work): mixed {
    db()->beginTransaction();
    try {
        $value = $work();
        db()->commit();
        return $value;
    } catch (Throwable $e) {
        if (db()->inTransaction()) db()->rollBack();
        throw $e;
    }
}

const CATEGORIES = [
    'desain'=>'Desain', 'video'=>'Video', 'akademik'=>'Akademik', 'teknologi'=>'IT & Servis',
    'foto'=>'Fotografi', 'lainnya'=>'Lainnya'
];

function migrate(): void {
    $mysql = mysqlDriver();
    if (!$mysql) db()->exec('PRAGMA journal_mode=WAL');
    $id = $mysql ? 'INT PRIMARY KEY AUTO_INCREMENT' : 'INTEGER PRIMARY KEY AUTOINCREMENT';
    $suffix = $mysql ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci' : '';
    $tables = [
        "users (id $id, name VARCHAR(70) NOT NULL, email VARCHAR(190) NOT NULL UNIQUE,
            password_hash VARCHAR(255) NOT NULL, major VARCHAR(90) NOT NULL, batch_year INT NOT NULL,
            whatsapp VARCHAR(18) NOT NULL, bio VARCHAR(500) NOT NULL DEFAULT '', avatar VARCHAR(120),
            role VARCHAR(10) NOT NULL DEFAULT 'talent', demo INT NOT NULL DEFAULT 0, created_at INT NOT NULL,
            blocked INT NOT NULL DEFAULT 0)",
        "categories (id $id, name VARCHAR(40) NOT NULL UNIQUE, slug VARCHAR(60) NOT NULL UNIQUE)",
        "services (id $id, user_id INT NOT NULL, category_id INT NOT NULL,
            title VARCHAR(100) NOT NULL, description TEXT NOT NULL, price_start INT NOT NULL, price_max INT,
            price_unit VARCHAR(30) NOT NULL, turnaround_time VARCHAR(45) NOT NULL,
            images TEXT NOT NULL, portfolio_url VARCHAR(500) NOT NULL DEFAULT '',
            is_available INT NOT NULL DEFAULT 1, status VARCHAR(12) NOT NULL DEFAULT 'pending',
            created_at INT NOT NULL, version INT NOT NULL DEFAULT 1,
            FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY(category_id) REFERENCES categories(id))",
        "media (id VARCHAR(40) PRIMARY KEY, original MEDIUMBLOB NOT NULL, preview MEDIUMBLOB NOT NULL)",
        "service_media (media_id VARCHAR(40) PRIMARY KEY, service_id INT NOT NULL,
            FOREIGN KEY(media_id) REFERENCES media(id) ON DELETE CASCADE,
            FOREIGN KEY(service_id) REFERENCES services(id) ON DELETE CASCADE)",
        "reports (id $id, service_id INT NOT NULL, reason VARCHAR(500) NOT NULL, created_at INT NOT NULL,
            resolved INT NOT NULL DEFAULT 0, FOREIGN KEY(service_id) REFERENCES services(id) ON DELETE CASCADE)",
        "limits_log (bucket VARCHAR(64) PRIMARY KEY, hits INT NOT NULL, expires INT NOT NULL)",
    ];
    foreach ($tables as $table) db()->exec("CREATE TABLE IF NOT EXISTS ".$table.$suffix);
    $columns = $mysql ? array_column(rows('SHOW COLUMNS FROM users'),'Field') : array_column(rows('PRAGMA table_info(users)'),'name');
    if (!in_array('blocked',$columns,true)) db()->exec('ALTER TABLE users ADD COLUMN blocked INT NOT NULL DEFAULT 0');
    foreach (['public_latest'=> 'status,id','public_price'=>'status,price_start,id',
            'category_list'=>'category_id,status,id','my_services'=>'user_id,id'] as $key=>$fields) {
        if ($mysql && one("SHOW INDEX FROM services WHERE Key_name='$key'")) continue;
        db()->exec('CREATE INDEX '.($mysql?'':'IF NOT EXISTS ')."$key ON services ($fields)");
    }
    if (!one('SELECT id FROM categories LIMIT 1')) {
        atomic(function(){
            foreach (CATEGORIES as $slug=>$name) run('INSERT INTO categories (slug,name) VALUES (?,?)',[$slug,$name]);
        });
    }
}

const SERVICE_SELECT = 'SELECT s.*, c.name AS category, c.slug, u.name, u.avatar, u.major,
    u.batch_year, u.bio, u.whatsapp, u.demo, u.blocked AS owner_blocked FROM services s
    JOIN categories c ON c.id=s.category_id JOIN users u ON u.id=s.user_id ';
function service(int $id): ?array { return one(SERVICE_SELECT.'WHERE s.id=?',[$id]); }
function photos(array $s): array { return json_decode($s['images']??'[]',true,flags:JSON_THROW_ON_ERROR); }
function mediaPath(string $name, bool $small=false): string {
    if (str_starts_with($name,'demo-')) return '/assets/'.$name.'.webp';
    return '/media/'.$name.($small?'/kecil':'');
}
function eraseMedia(array $names): void {
    foreach ($names as $name) if ($name && !str_starts_with($name,'demo-')) run('DELETE FROM media WHERE id=?',[$name]);
}
