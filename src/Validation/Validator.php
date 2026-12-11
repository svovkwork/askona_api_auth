<?php

declare(strict_types=1);

namespace App\Validation;

use App\Http\Exception\ValidationException;

/**
 * Базовый валидатор (Template Method): наследник описывает правила в rules(),
 * а сбор ошибок и выброс исключения — общие.
 */
abstract class Validator
{
    /** @var array<string, string> */
    private array $errors = [];

    /**
     * @param array<string, mixed> $input
     *
     * @return array<string, mixed> очищенные данные
     *
     * @throws ValidationException
     */
    final public function validate(array $input): array
    {
        $this->errors = [];
        $data = $this->rules($input);

        foreach (array_diff(array_keys($input), array_keys($data), ['form_token']) as $field) {
            $this->error((string) $field, 'Лишнее поле');
        }
        if ($this->errors !== []) {
            throw new ValidationException($this->errors);
        }

        return $data;
    }

    /**
     * @param array<string, mixed> $input
     *
     * @return array<string, mixed>
     */
    abstract protected function rules(array $input): array;

    protected function error(string $field, string $message): void
    {
        // Показываем первую ошибку поля — её достаточно, чтобы исправить ввод.
        $this->errors[$field] ??= $message;
    }

    /** @param array<string, mixed> $input */
    protected function string(array $input, string $field, bool $required = true, bool $trim = true): ?string
    {
        $value = $input[$field] ?? null;

        if ($value !== null && !is_string($value)) {
            $this->error($field, 'Ожидается строка');

            return null;
        }

        if ($value !== null && !mb_check_encoding($value, 'UTF-8')) {
            $this->error($field, 'Некорректная кодировка');

            return null;
        }

        if ($value !== null && $trim) {
            $value = trim($value);
        }

        if ($value === null || $value === '') {
            if ($required) {
                $this->error($field, 'Обязательное поле');
            }

            return null;
        }

        return $value;
    }

    /** @param array<string, mixed> $input */
    protected function email(array $input, string $field): ?string
    {
        $value = $this->string($input, $field);
        if ($value === null) {
            return null;
        }

        $value = mb_strtolower($value);
        if (mb_strlen($value) > 255 || filter_var($value, FILTER_VALIDATE_EMAIL) === false) {
            $this->error($field, 'Некорректный email');

            return null;
        }

        return $value;
    }

    /** @param array<string, mixed> $input */
    protected function name(array $input, string $field): ?string
    {
        $value = $this->string($input, $field);
        if ($value === null) {
            return null;
        }

        $length = mb_strlen($value);
        if ($length < 2 || $length > 100) {
            $this->error($field, 'Имя должно быть от 2 до 100 символов');

            return null;
        }

        if (preg_match("/^\\p{L}[\\p{L}\\p{M} .'-]*$/u", $value) !== 1) {
            $this->error($field, 'Имя может содержать только буквы, пробелы, дефис, точку и апостроф');

            return null;
        }

        return $value;
    }

    /**
     * Политика сложности пароля — одна для регистрации и смены пароля.
     *
     * @param array<string, mixed> $input
     */
    protected function password(array $input, string $field): ?string
    {
        $value = $this->string($input, $field, trim: false);
        if ($value === null) {
            return null;
        }

        if (!defined('PASSWORD_ARGON2ID') && (strlen($value) > 72 || str_contains($value, "\0"))) {
            $this->error($field, 'Допустимо до 72 байт без нулевого байта');
            return null;
        }
        if (mb_strlen($value) > 128) {
            $this->error($field, 'Пароль не должен быть длиннее 128 символов');

            return null;
        }

        $missing = [];
        if (mb_strlen($value) < 8) {
            $missing[] = 'не менее 8 символов';
        }
        if (preg_match('/\p{Lu}/u', $value) !== 1) {
            $missing[] = 'заглавную букву';
        }
        if (preg_match('/\p{Ll}/u', $value) !== 1) {
            $missing[] = 'строчную букву';
        }
        if (preg_match('/\p{Nd}/u', $value) !== 1) {
            $missing[] = 'цифру';
        }
        if (preg_match('/[^\p{L}\p{N}]/u', $value) !== 1) {
            $missing[] = 'спецсимвол';
        }

        if ($missing !== []) {
            $this->error($field, 'Пароль должен содержать: ' . implode(', ', $missing));

            return null;
        }

        return $value;
    }
}
