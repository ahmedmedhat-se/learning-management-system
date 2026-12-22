<?php
declare(strict_types=1);

namespace App\Core;

final class Validator
{
    private array $errors = [];
    private array $data;

    public function __construct(array $data)
    {
        $this->data = $data;
    }

    public function required(string $field, string $message = 'This field is required.'): self
    {
        if (!isset($this->data[$field]) || trim((string) $this->data[$field]) === '') {
            $this->errors[$field][] = $message;
        }
        return $this;
    }

    public function email(string $field, string $message = 'Invalid email address.'): self
    {
        if (isset($this->data[$field]) && !filter_var($this->data[$field], FILTER_VALIDATE_EMAIL)) {
            $this->errors[$field][] = $message;
        }
        return $this;
    }

    public function min(string $field, int $length, string $message = ''): self
    {
        if (isset($this->data[$field]) && mb_strlen((string) $this->data[$field]) < $length) {
            $this->errors[$field][] = $message ?: "Minimum {$length} characters.";
        }
        return $this;
    }

    public function max(string $field, int $length, string $message = ''): self
    {
        if (isset($this->data[$field]) && mb_strlen((string) $this->data[$field]) > $length) {
            $this->errors[$field][] = $message ?: "Maximum {$length} characters.";
        }
        return $this;
    }

    public function integer(string $field, string $message = 'Must be an integer.'): self
    {
        if (isset($this->data[$field]) && filter_var($this->data[$field], FILTER_VALIDATE_INT) === false) {
            $this->errors[$field][] = $message;
        }
        return $this;
    }

    public function fails(): bool
    {
        return !empty($this->errors);
    }

    public function errors(): array
    {
        return $this->errors;
    }
}