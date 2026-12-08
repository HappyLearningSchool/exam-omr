<?php

namespace App\Modules\InstitutionalAccess;

final class InstitutionalEmail
{
    public static function normalize(string $email): string
    {
        return strtolower(trim($email));
    }

    public static function allows(string $email): bool
    {
        return str_ends_with($email, '@happylearningschool.net')
            && filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }
}
