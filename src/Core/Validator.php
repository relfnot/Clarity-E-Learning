<?php

declare(strict_types=1);

namespace App\Core;

final class Validator
{
    /**
     * @param array<string, mixed> $data
     * @param array<string, string|array<int, string>> $rules
     * @return array<string, mixed>
     */
    public static function validate(array $data, array $rules): array
    {
        $errors = [];
        $validated = [];

        foreach ($rules as $field => $fieldRules) {
            $ruleList = is_array($fieldRules) ? $fieldRules : explode('|', $fieldRules);
            $value = $data[$field] ?? null;
            $isNullable = in_array('nullable', $ruleList, true);

            if (is_string($value) && !str_contains(strtolower($field), 'password')) {
                $value = trim($value);
            }

            $isEmpty = $value === null || $value === '' || $value === [];
            if ($isNullable && $isEmpty) {
                $validated[$field] = null;
                continue;
            }

            foreach ($ruleList as $rule) {
                if ($rule === 'nullable') {
                    continue;
                }

                if ($rule === 'required') {
                    if ($isEmpty) {
                        $errors[$field][] = "Field {$field} wajib diisi.";
                    }
                    continue;
                }

                if ($isEmpty) {
                    continue;
                }

                if ($rule === 'string') {
                    if (!is_string($value)) {
                        $errors[$field][] = "Field {$field} harus berupa teks.";
                    }
                } elseif ($rule === 'email') {
                    if (!is_string($value) || filter_var($value, FILTER_VALIDATE_EMAIL) === false) {
                        $errors[$field][] = "Field {$field} harus berupa alamat email yang valid.";
                    }
                } elseif ($rule === 'integer') {
                    $validInt = is_int($value) || (is_string($value) && preg_match('/^-?\d+$/', $value) === 1);
                    if (!$validInt) {
                        $errors[$field][] = "Field {$field} harus berupa bilangan bulat.";
                    } else {
                        $value = (int) $value;
                    }
                } elseif ($rule === 'numeric') {
                    if (!is_int($value) && !is_float($value) && !(is_string($value) && is_numeric($value))) {
                        $errors[$field][] = "Field {$field} harus berupa angka.";
                    } else {
                        $value = (float) $value;
                    }
                } elseif ($rule === 'boolean') {
                    $validBool = is_bool($value)
                        || in_array($value, [0, 1, '0', '1', 'true', 'false'], true);
                    if (!$validBool) {
                        $errors[$field][] = "Field {$field} harus berupa boolean.";
                    } else {
                        $value = filter_var($value, FILTER_VALIDATE_BOOLEAN);
                    }
                } elseif ($rule === 'date') {
                    if (!is_string($value) || !self::isValidDate($value)) {
                        $errors[$field][] = "Field {$field} harus berupa tanggal valid (YYYY-MM-DD).";
                    }
                } elseif ($rule === 'time') {
                    if (!is_string($value) || preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d(?::[0-5]\d)?$/', $value) !== 1) {
                        $errors[$field][] = "Field {$field} harus berupa jam valid (HH:MM).";
                    }
                } elseif ($rule === 'url') {
                    $scheme = is_string($value) ? strtolower((string) parse_url($value, PHP_URL_SCHEME)) : '';
                    if (!is_string($value) || filter_var($value, FILTER_VALIDATE_URL) === false || !in_array($scheme, ['http', 'https'], true)) {
                        $errors[$field][] = "Field {$field} harus berupa URL http/https yang valid.";
                    }
                } elseif (str_starts_with($rule, 'min:')) {
                    $min = (int) substr($rule, 4);
                    if (is_string($value) && mb_strlen($value) < $min) {
                        $errors[$field][] = "Field {$field} minimal {$min} karakter.";
                    }
                } elseif (str_starts_with($rule, 'max:')) {
                    $max = (int) substr($rule, 4);
                    if (is_string($value) && mb_strlen($value) > $max) {
                        $errors[$field][] = "Field {$field} maksimal {$max} karakter.";
                    }
                } elseif (str_starts_with($rule, 'min_val:')) {
                    $minVal = (float) substr($rule, 8);
                    if (is_numeric($value) && (float) $value < $minVal) {
                        $errors[$field][] = "Field {$field} minimal {$minVal}.";
                    }
                } elseif (str_starts_with($rule, 'max_val:')) {
                    $maxVal = (float) substr($rule, 8);
                    if (is_numeric($value) && (float) $value > $maxVal) {
                        $errors[$field][] = "Field {$field} maksimal {$maxVal}.";
                    }
                } elseif (str_starts_with($rule, 'in:')) {
                    $allowed = explode(',', substr($rule, 3));
                    if (!in_array((string) $value, $allowed, true)) {
                        $errors[$field][] = "Field {$field} harus salah satu dari: " . implode(', ', $allowed) . '.';
                    }
                }
            }

            if (!isset($errors[$field])) {
                $validated[$field] = $value;
            }
        }

        if ($errors !== []) {
            throw new HttpException(
                'VALIDATION_ERROR',
                'Validasi input gagal. Periksa kembali data yang Anda kirim.',
                422,
                $errors
            );
        }

        return $validated;
    }

    private static function isValidDate(string $value): bool
    {
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $m) !== 1) {
            return false;
        }
        return checkdate((int) $m[2], (int) $m[3], (int) $m[1]);
    }
}
