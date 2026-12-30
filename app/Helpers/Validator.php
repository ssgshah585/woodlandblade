<?php
declare(strict_types=1);

namespace App\Helpers;

class Validator
{
    public static function validate(array $data, array $rules): array
    {
        $errors = [];
        foreach ($rules as $field => $ruleString) {
            $ruleList = is_array($ruleString) ? $ruleString : explode('|', $ruleString);
            $val = $data[$field] ?? null;
            $strVal = is_string($val) ? trim($val) : $val;

            foreach ($ruleList as $rule) {
                if ($rule === 'required') {
                    if ($strVal === null || $strVal === '' || (is_array($strVal) && count($strVal) === 0)) {
                        $errors[$field][] = ucfirst(str_replace('_', ' ', $field)) . ' is required.';
                        break;
                    }
                } elseif ($rule === 'email' && $strVal !== null && $strVal !== '') {
                    if (!filter_var($strVal, FILTER_VALIDATE_EMAIL)) {
                        $errors[$field][] = 'Please enter a valid email address.';
                    }
                } elseif ($rule === 'numeric' && $strVal !== null && $strVal !== '') {
                    if (!is_numeric($strVal)) {
                        $errors[$field][] = ucfirst(str_replace('_', ' ', $field)) . ' must be a number.';
                    }
                } elseif (str_starts_with($rule, 'min:') && $strVal !== null && $strVal !== '') {
                    $min = (int) substr($rule, 4);
                    if (is_string($strVal) && mb_strlen($strVal) < $min) {
                        $errors[$field][] = ucfirst(str_replace('_', ' ', $field)) . " must be at least {$min} characters.";
                    }
                } elseif (str_starts_with($rule, 'max:') && $strVal !== null && $strVal !== '') {
                    $max = (int) substr($rule, 4);
                    if (is_string($strVal) && mb_strlen($strVal) > $max) {
                        $errors[$field][] = ucfirst(str_replace('_', ' ', $field)) . " may not exceed {$max} characters.";
                    }
                } elseif (str_starts_with($rule, 'min_val:') && $strVal !== null && $strVal !== '') {
                    $min = (float) substr($rule, 8);
                    if ((float) $strVal < $min) {
                        $errors[$field][] = ucfirst(str_replace('_', ' ', $field)) . " must be at least {$min}.";
                    }
                }
            }
        }
        return $errors;
    }

    public static function firstErrors(array $errors): array
    {
        $flat = [];
        foreach ($errors as $k => $msgs) {
            $flat[$k] = $msgs[0] ?? 'Invalid input.';
        }
        return $flat;
    }
}

