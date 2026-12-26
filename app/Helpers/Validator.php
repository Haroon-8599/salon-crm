<?php
declare(strict_types=1);

namespace App\Helpers;

class Validator
{
    private array $errors = [];

    public function validate(array $data, array $rules): array
    {
        $this->errors = [];
        $clean = [];

        foreach ($rules as $field => $ruleStr) {
            $ruleList = is_array($ruleStr) ? $ruleStr : explode('|', $ruleStr);
            $val = $data[$field] ?? null;
            if (is_string($val)) {
                $val = trim($val);
            }

            $isRequired = in_array('required', $ruleList, true);
            $isEmpty = ($val === null || $val === '');

            if ($isEmpty && !$isRequired) {
                $clean[$field] = null;
                continue;
            }

            foreach ($ruleList as $rule) {
                if ($rule === 'required' && $isEmpty) {
                    $this->errors[$field][] = ucfirst(str_replace('_', ' ', $field)) . ' is required.';
                    break;
                }
                if ($rule === 'email' && !filter_var($val, FILTER_VALIDATE_EMAIL)) {
                    $this->errors[$field][] = 'Please enter a valid email address.';
                }
                if ($rule === 'phone') {
                    $digits = normalize_phone((string) $val);
                    if (strlen($digits) < 7 || strlen($digits) > 15) {
                        $this->errors[$field][] = 'Please enter a valid phone number.';
                    }
                }
                if ($rule === 'numeric' && !is_numeric($val)) {
                    $this->errors[$field][] = ucfirst(str_replace('_', ' ', $field)) . ' must be a number.';
                }
                if ($rule === 'int' && filter_var($val, FILTER_VALIDATE_INT) === false) {
                    $this->errors[$field][] = ucfirst(str_replace('_', ' ', $field)) . ' must be an integer.';
                }
                if (str_starts_with($rule, 'min:')) {
                    $min = (float) substr($rule, 4);
                    if (is_numeric($val) && (float) $val < $min) {
                        $this->errors[$field][] = ucfirst(str_replace('_', ' ', $field)) . " must be at least {$min}.";
                    } elseif (is_string($val) && !is_numeric($val) && mb_strlen($val) < (int) $min) {
                        $this->errors[$field][] = ucfirst(str_replace('_', ' ', $field)) . " must be at least {$min} characters.";
                    }
                }
                if (str_starts_with($rule, 'max:')) {
                    $max = (float) substr($rule, 4);
                    if (is_numeric($val) && (float) $val > $max) {
                        $this->errors[$field][] = ucfirst(str_replace('_', ' ', $field)) . " may not exceed {$max}.";
                    } elseif (is_string($val) && !is_numeric($val) && mb_strlen($val) > (int) $max) {
                        $this->errors[$field][] = ucfirst(str_replace('_', ' ', $field)) . " may not exceed {$max} characters.";
                    }
                }
                if (str_starts_with($rule, 'in:')) {
                    $allowed = explode(',', substr($rule, 3));
                    if (!in_array((string) $val, $allowed, true)) {
                        $this->errors[$field][] = 'Invalid selection for ' . str_replace('_', ' ', $field) . '.';
                    }
                }
                if ($rule === 'date') {
                    $d = \DateTime::createFromFormat('Y-m-d', (string) $val);
                    if (!$d || $d->format('Y-m-d') !== (string) $val) {
                        $this->errors[$field][] = 'Invalid date format (YYYY-MM-DD expected).';
                    }
                }
                if ($rule === 'color' && !preg_match('/^#[0-9A-Fa-f]{6}$/', (string) $val)) {
                    $this->errors[$field][] = 'Invalid hex color code.';
                }
            }

            $clean[$field] = $val;
        }

        return $clean;
    }

    public function fails(): bool
    {
        return !empty($this->errors);
    }

    public function errors(): array
    {
        return $this->errors;
    }

    public function firstError(): string
    {
        foreach ($this->errors as $msgs) {
            if (!empty($msgs)) {
                return $msgs[0];
            }
        }
        return 'Validation failed.';
    }
}
