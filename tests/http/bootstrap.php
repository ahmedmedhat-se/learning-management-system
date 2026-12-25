<?php
declare(strict_types=1);

/**
 * Starts PHP's built-in server for HTTP tests.
 * Called once at the start of the suite. Returns the PID.
 */

$base = dirname(__DIR__, 2);
$docRoot = $base . '/public';
$port = (int) (getenv('LMS_HTTP_PORT') ?: 8899);
$log = $base . '/storage/logs/http-server.log';

if (!is_dir(dirname($log))) {
    mkdir(dirname($log), 0775, true);
}

$descriptors = [
    0 => ['pipe', 'r'],
    1 => ['file', $log, 'a'],
    2 => ['file', $log, 'a'],
];

$cmd = sprintf(
    'php -S 127.0.0.1:%d -t %s',
    $port,
    escapeshellarg($docRoot)
);

$proc = proc_open($cmd, $descriptors, $pipes, $base, null, ['bypass_shell' => true]);

if (!is_resource($proc)) {
    fwrite(STDERR, "Failed to start PHP built-in server\n");
    exit(1);
}

$status = proc_get_status($proc);
$pid = (int) $status['pid'];

// Wait for the server to accept connections
$deadline = microtime(true) + 5.0;
$ready = false;
while (microtime(true) < $deadline) {
    $fp = @fsockopen('127.0.0.1', $port, $errno, $errstr, 0.2);
    if ($fp) {
        fclose($fp);
        $ready = true;
        break;
    }
    usleep(100_000);
}

if (!$ready) {
    proc_terminate($proc);
    fwrite(STDERR, "Server did not become ready on port {$port}\n");
    exit(1);
}

file_put_contents($base . '/storage/logs/http-server.pid', (string) $pid);
echo "PHP built-in server started: http://127.0.0.1:{$port} (pid {$pid})\n";