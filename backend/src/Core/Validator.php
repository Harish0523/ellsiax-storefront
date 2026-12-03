<?php
declare(strict_types=1);

namespace App\Core;

final class Validator
{
    private array $errors = [];

    public function required(string $field, mixed $value, string $label): self
    {
        if ($value === null || trim((string) $value) === '') {
            $this->errors[$field] = "{$label} is required.";
        }
        return $this;
    }

    public function email(string $field, mixed $value, string $label = 'Email'): self
    {
        $val = trim((string) ($value ?? ''));
        if ($val !== '' && filter_var($val, FILTER_VALIDATE_EMAIL) === false) {
            $this->errors[$field] = "{$label} must be a valid email address.";
        }
        return $this;
    }

    public function minLen(string $field, mixed $value, int $min, string $label): self
    {
        $val = trim((string) ($value ?? ''));
        if ($val !== '' && mb_strlen($val) < $min) {
            $this->errors[$field] = "{$label} must be at least {$min} characters.";
        }
        return $this;
    }

    public function positiveInt(string $field, mixed $value, string $label): self
    {
        if (!is_numeric($value) || (int) $value < 1) {
            $this->errors[$field] = "{$label} must be a positive integer.";
        }
        return $this;
    }

    public function nonNegativeDecimal(string $field, mixed $value, string $label): self
    {
        if (!is_numeric($value) || (float) $value < 0) {
            $this->errors[$field] = "{$label} must be a non-negative number.";
        }
        return $this;
    }

    public function addError(string $field, string $message): self
    {
        $this->errors[$field] = $message;
        return $this;
    }

    public function fails(): bool
    {
        return $this->errors !== [];
    }

    public function errors(): array
    {
        return $this->errors;
    }
}
