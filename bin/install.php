<?php
$root = dirname(__DIR__);
$host = getenv('DB_HOST') ?: '127.0.0.1';
$port = getenv('DB_PORT') ?: '3307';
$name = getenv('DB_NAME') ?: 'lms_db';
$user = getenv('DB_USER') ?: 'root';
$pass = getenv('DB_PASS') ?: '';
if (!preg_match('/^\w+$/', $name)) exit("Invalid database name\n");
$opt = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES => false];
$server = new PDO("mysql:host=$host;charset=utf8mb4", $user, $pass, $opt);
$server->exec("CREATE DATABASE IF NOT EXISTS `$name` CHARACTER SET utf8mb4");
$dsn = "mysql:host=$host;dbname=$name;port=$port;charset=utf8mb4";
$db = new PDO($dsn, $user, $pass, $opt);
if ($db->query('SHOW TABLES')->fetch()) exit("Database is not empty. Nothing changed.\n");
foreach (array_filter(array_map('trim', explode(';', file_get_contents("$root/database/schema.sql")))) as $sql) $db->exec("$sql ENGINE=InnoDB");
(require "$root/database/seed.php")($db);
file_put_contents("$root/config/local.php", "<?php\nreturn " . var_export(['dsn' => $dsn, 'user' => $user, 'pass' => $pass], true) . ";\n");
echo "Installed.\n";
