<?php

namespace App;

final class AturanPassword
{
    public const MIN = 8;

    public const MAX_BYTE = 72;

    public static function baru(): array
    {
        return ['string', 'min:'.self::MIN, self::batasByte(...)];
    }

    public static function saatIni(): array
    {
        return ['bail', 'required', 'string', self::batasByte(...), 'current_password:web'];
    }

    public static function bisaDiperiksa(string $value): bool
    {
        return strlen($value) <= self::MAX_BYTE && ! str_contains($value, "\0");
    }

    private static function batasByte(string $attribute, string $value, \Closure $fail): void
    {
        if (! self::bisaDiperiksa($value)) {
            $fail('Password maksimal '.self::MAX_BYTE.' byte dan tidak boleh memuat karakter null.');
        }
    }
}
