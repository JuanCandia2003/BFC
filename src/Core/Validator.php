<?php

declare(strict_types=1);

namespace Src\Core;

class Validator
{
    /** @var array<string, string> */
    private array $errors = [];

    public function required(string $field, mixed $value, ?string $label = null): self
    {
        $name = $label ?? $field;
        if ($value === null || (is_string($value) && trim($value) === '') || (is_array($value) && count($value) === 0)) {
            $this->errors[$field] = sprintf('El campo %s es obligatorio.', $name);
        }

        return $this;
    }

    public function email(string $field, mixed $value, ?string $label = null): self
    {
        $name = $label ?? $field;
        if ($value !== null && $value !== '' && !filter_var((string) $value, FILTER_VALIDATE_EMAIL)) {
            $this->errors[$field] = sprintf('El campo %s debe ser un correo electrónico válido.', $name);
        }

        return $this;
    }

    public function minLength(string $field, mixed $value, int $min, ?string $label = null): self
    {
        $name = $label ?? $field;
        if (is_string($value) && mb_strlen(trim($value), 'UTF-8') < $min) {
            $this->errors[$field] = sprintf('El campo %s debe tener al menos %d caracteres.', $name, $min);
        }

        return $this;
    }

    public function maxLength(string $field, mixed $value, int $max, ?string $label = null): self
    {
        $name = $label ?? $field;
        if (is_string($value) && mb_strlen(trim($value), 'UTF-8') > $max) {
            $this->errors[$field] = sprintf('El campo %s no debe exceder %d caracteres.', $name, $max);
        }

        return $this;
    }

    public function positiveInt(string $field, mixed $value, ?string $label = null): self
    {
        $name = $label ?? $field;
        if (!is_numeric($value) || (int) $value <= 0 || (string) (int) $value !== trim((string) $value)) {
            $this->errors[$field] = sprintf('El campo %s debe ser un número entero positivo.', $name);
        }

        return $this;
    }

    /**
     * @param array<int, string|int> $allowed
     */
    public function inArray(string $field, mixed $value, array $allowed, ?string $label = null): self
    {
        $name = $label ?? $field;
        if (!in_array($value, $allowed, true)) {
            $this->errors[$field] = sprintf('El valor seleccionado para %s no es válido.', $name);
        }

        return $this;
    }

    public function phone(string $field, mixed $value, ?string $label = null): self
    {
        $name = $label ?? $field;
        if ($value !== null && trim((string) $value) !== '') {
            if (!preg_match('/^[0-9+\-\s()]{6,25}$/', trim((string) $value))) {
                $this->errors[$field] = sprintf('El campo %s no tiene un formato de teléfono válido.', $name);
            }
        }

        return $this;
    }

    public function fails(): bool
    {
        return count($this->errors) > 0;
    }

    public function passes(): bool
    {
        return count($this->errors) === 0;
    }

    /**
     * @return array<string, string>
     */
    public function errors(): array
    {
        return $this->errors;
    }

    public function firstError(): ?string
    {
        return count($this->errors) > 0 ? reset($this->errors) : null;
    }

    public static function cleanString(mixed $value): string
    {
        return trim((string) ($value ?? ''));
    }
}
