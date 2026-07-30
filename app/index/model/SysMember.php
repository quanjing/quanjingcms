<?php

namespace app\index\model;

use think\db\Query;
use think\Model;

class SysMember extends Model
{
    protected $table = 'quanjing_sys_member';

    protected $pk = 'id';

    protected $type = [
        'id' => 'integer',
        'sex' => 'integer',
        'status' => 'integer',
        'deleted' => 'integer',
    ];

    protected $hidden = ['password'];

    public function scopeNotDeleted(Query $query): void
    {
        $query->where('deleted', 0);
    }

    public static function generateCode(): string
    {
        for ($i = 0; $i < 1000; $i++) {
            $code = 'M' . self::randomCodeBody();
            if (!self::where('code', $code)->find()) {
                return $code;
            }
        }

        throw new \RuntimeException('会员编号生成失败，请重试');
    }

    private static function randomCodeBody(): string
    {
        return str_pad(strtoupper(base_convert((string) random_int(0, 2176782335), 10, 36)), 6, '0', STR_PAD_LEFT);
    }

    public static function hashPassword(string $password): string
    {
        return password_hash($password, PASSWORD_BCRYPT);
    }

    public static function verifyPassword(string $plainPassword, ?string $storedPassword): bool
    {
        $plainPassword = (string) $plainPassword;
        $storedPassword = trim((string) $storedPassword);
        if ($plainPassword === '' || $storedPassword === '') {
            return false;
        }

        $info = password_get_info($storedPassword);
        if (!empty($info['algo'])) {
            return password_verify($plainPassword, $storedPassword);
        }

        if (hash_equals($storedPassword, $plainPassword)) {
            return true;
        }

        $lowerStoredPassword = strtolower($storedPassword);
        if (preg_match('/^[a-f0-9]{32}$/', $lowerStoredPassword)) {
            return hash_equals($lowerStoredPassword, md5($plainPassword));
        }

        if (preg_match('/^[a-f0-9]{40}$/', $lowerStoredPassword)) {
            return hash_equals($lowerStoredPassword, sha1($plainPassword));
        }

        return false;
    }

    public static function shouldUpgradePasswordHash(?string $storedPassword): bool
    {
        $storedPassword = trim((string) $storedPassword);
        if ($storedPassword === '') {
            return false;
        }

        $info = password_get_info($storedPassword);
        if (empty($info['algo'])) {
            return true;
        }

        return password_needs_rehash($storedPassword, PASSWORD_BCRYPT);
    }
}
