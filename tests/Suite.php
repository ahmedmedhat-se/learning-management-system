<?php
declare(strict_types=1);

namespace Tests;

final class Suite
{
    public int $passed = 0;
    public int $failed = 0;
    public array $failures = [];
    private float $startedAt;
    private string $name;

    public function __construct(string $name = '')
    {
        $this->name = $name;
        $this->startedAt = microtime(true);
    }

    public function assertTrue(bool $condition, string $message): void
    {
        if ($condition) {
            $this->passed++;
            echo "  \033[32m✓\033[0m {$message}\n";
        } else {
            $this->failed++;
            $this->failures[] = $message;
            echo "  \033[31m✗\033[0m {$message}\n";
        }
    }

    public function assertSame(mixed $expected, mixed $actual, string $message): void
    {
        $condition = $expected === $actual;
        if (!$condition) {
            $message .= sprintf(
                "\n      expected: %s\n      actual:   %s",
                var_export($expected, true),
                var_export($actual, true)
            );
        }
        $this->assertTrue($condition, $message);
    }

    public function assertNull(mixed $value, string $message): void
    {
        $this->assertTrue($value === null, $message);
    }

    public function assertNotNull(mixed $value, string $message): void
    {
        $this->assertTrue($value !== null, $message);
    }

    public function section(string $name): void
    {
        echo "\n\033[1m{$name}\033[0m\n";
    }

    public function summary(): string
    {
        $elapsed = microtime(true) - $this->startedAt;
        $total = $this->passed + $this->failed;
        $status = $this->failed > 0 ? "\033[31mFAIL\033[0m" : "\033[32mPASS\033[0m";
        $line = sprintf(
            '%s %s · %d/%d passed · %.3fs',
            $status,
            $this->name ?: 'suite',
            $this->passed,
            $total,
            $elapsed
        );
        echo "\n" . str_repeat('─', 60) . "\n{$line}\n";
        if ($this->failures) {
            echo "\n\033[31mFailures:\033[0m\n";
            foreach ($this->failures as $failure) {
                echo "  - {$failure}\n";
            }
        }
        return $line;
    }
}