<?php
declare(strict_types=1);

$base = dirname(__DIR__, 2);
$pidFile = $base . '/storage/logs/http-server.pid';

if (!is_file($pidFile)) {
    echo "No running server.\n";
    exit(0);
}

$pid = (int) trim((string) file_get_contents($pidFile));

if ($pid > 0) {
    if (function_exists('posix_kill') && defined('SIGTERM')) {
        posix_kill($pid, SIGTERM);
        echo "Server stopped (pid {$pid})\n";
    } else {
        exec("taskkill /PID {$pid} /F > NUL 2>&1");
        echo "Server stopped (pid {$pid}, Windows fallback)\n";
    }
}

@unlink($pidFile);