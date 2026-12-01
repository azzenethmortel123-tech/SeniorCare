<?php

namespace App\Services;

/**
 * Password of a senior's online account: at least 8 characters, with a capital letter,
 * a number and a special character (like ! @ # -). The register pages show the same list
 * and tick each rule while the senior types (osca-password-rules.js).
 */
class SeniorPassword
{
    public const MIN = 8;

    public static function rules(): array
    {
        return [
            'required',
            'string',
            'min:' . self::MIN,
            'max:255',
            'regex:/[A-Z]/',
            'regex:/[0-9]/',
            'regex:/[^A-Za-z0-9]/',
            'confirmed',
        ];
    }

    public static function messages(string $field = 'password'): array
    {
        return [
            $field . '.min' => 'Ang password ay dapat hindi bababa sa ' . self::MIN . ' characters.',
            $field . '.regex' => 'Ang password ay dapat may kahit isang malaking letra (A-Z), isang numero (0-9) at isang espesyal na character (hal. ! @ # -).',
            $field . '.confirmed' => 'Hindi magkatugma ang password at confirm password.',
        ];
    }
}
