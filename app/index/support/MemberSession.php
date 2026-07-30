<?php

namespace app\index\support;

class MemberSession
{
    public const SESSION_COOKIE = 'MEMBERSESSID';
    public const REMEMBER_COOKIE = 'member_remember_session';
    public const STORAGE_EXPIRE = 2592000;
    public const REMEMBER_EXPIRE = 2592000;

    public static function isRememberEnabled(mixed $value): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        $value = strtolower(trim((string) $value));

        return $value !== '' && !in_array($value, ['0', 'false', 'off', 'no'], true);
    }

    public static function rememberCookieOptions(): array
    {
        return [
            'expire' => self::REMEMBER_EXPIRE,
        ];
    }

}
