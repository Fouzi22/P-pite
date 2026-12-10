<?php
declare(strict_types=1);

namespace Pepite;

/** Small validator: errors are translation keys stored per field. */
final class Validator
{
    private array $errors = [];

    public function __construct(private array $input)
    {
    }

    public function value(string $field): string
    {
        $v = $this->input[$field] ?? '';
        return is_string($v) ? trim($v) : '';
    }

    private function add(string $field, string $key, array $vars = []): void
    {
        if (!isset($this->errors[$field])) {
            $this->errors[$field] = ['key' => $key, 'vars' => $vars];
        }
    }

    public function required(string ...$fields): self
    {
        foreach ($fields as $f) {
            if ($this->value($f) === '') {
                $this->add($f, 'val.required');
            }
        }
        return $this;
    }

    public function email(string $field): self
    {
        $v = $this->value($field);
        if ($v !== '' && (filter_var($v, FILTER_VALIDATE_EMAIL) === false || mb_strlen($v) > 190)) {
            $this->add($field, 'val.email');
        }
        return $this;
    }

    public function between(string $field, int $min, int $max): self
    {
        $len = mb_strlen($this->value($field));
        if ($len > 0 && $len < $min) {
            $this->add($field, 'val.min', ['n' => $min]);
        } elseif ($len > $max) {
            $this->add($field, 'val.max', ['n' => $max]);
        }
        return $this;
    }

    public function password(string $field): self
    {
        $v = (string) ($this->input[$field] ?? '');
        if ($v === '') {
            $this->add($field, 'val.required');
        } elseif (mb_strlen($v) < 10) {
            $this->add($field, 'val.password_min', ['n' => 10]);
        } elseif (mb_strlen($v) > 200) {
            $this->add($field, 'val.max', ['n' => 200]);
        }
        return $this;
    }

    public function same(string $field, string $other): self
    {
        if ((string) ($this->input[$field] ?? '') !== (string) ($this->input[$other] ?? '')) {
            $this->add($field, 'val.same');
        }
        return $this;
    }

    public function in(string $field, array $allowed): self
    {
        if (!in_array($this->value($field), $allowed, true)) {
            $this->add($field, 'val.choice');
        }
        return $this;
    }

    public function accepted(string $field): self
    {
        if (empty($this->input[$field])) {
            $this->add($field, 'val.accepted');
        }
        return $this;
    }

    public function custom(string $field, bool $ok, string $key, array $vars = []): self
    {
        if (!$ok) {
            $this->add($field, $key, $vars);
        }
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
