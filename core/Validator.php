<?php

/**
 * Validator
 *
 * Small static helper used by every "create/edit" form handler to sanitise
 * input and collect readable validation error messages. Centralising this
 * avoids duplicating ad-hoc filter_var()/trim() calls across pages and
 * keeps user-supplied data from reaching SQL or HTML unsanitised.
 */
class Validator
{
    /** @var string[] */
    private array $errors = [];

    public function required(array $data, string $field, string $label): self
    {
        if (!isset($data[$field]) || trim((string) $data[$field]) === '') {
            $this->errors[] = "$label is required.";
        }
        return $this;
    }

    public function email(array $data, string $field, string $label): self
    {
        if (!empty($data[$field]) && !filter_var($data[$field], FILTER_VALIDATE_EMAIL)) {
            $this->errors[] = "$label must be a valid email address.";
        }
        return $this;
    }

    public function minLength(array $data, string $field, int $length, string $label): self
    {
        if (!empty($data[$field]) && strlen((string) $data[$field]) < $length) {
            $this->errors[] = "$label must be at least $length characters.";
        }
        return $this;
    }

    public function numeric(array $data, string $field, string $label): self
    {
        if (isset($data[$field]) && $data[$field] !== '' && !is_numeric($data[$field])) {
            $this->errors[] = "$label must be a number.";
        }
        return $this;
    }

    public function inList(array $data, string $field, array $allowed, string $label): self
    {
        if (!empty($data[$field]) && !in_array($data[$field], $allowed, true)) {
            $this->errors[] = "$label has an invalid value.";
        }
        return $this;
    }

    public function date(array $data, string $field, string $label): self
    {
        if (!empty($data[$field])) {
            $d = DateTime::createFromFormat('Y-m-d', $data[$field]);
            if (!$d || $d->format('Y-m-d') !== $data[$field]) {
                $this->errors[] = "$label must be a valid date (YYYY-MM-DD).";
            }
        }
        return $this;
    }

    public function passes(): bool
    {
        return empty($this->errors);
    }

    public function errors(): array
    {
        return $this->errors;
    }

    /** Trim + strip tags on every string value of an array (input sanitisation). */
    public static function sanitize(array $data): array
    {
        $clean = [];
        foreach ($data as $key => $value) {
            $clean[$key] = is_string($value) ? trim(strip_tags($value)) : $value;
        }
        return $clean;
    }

    /** Escape a value for safe HTML output (XSS protection). */
    public static function e(?string $value): string
    {
        return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
    }
}
