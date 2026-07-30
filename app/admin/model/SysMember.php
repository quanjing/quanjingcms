<?php

namespace app\admin\model;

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

    protected $disuse = ['deleted'];

    protected $hidden = ['password'];

    public function scopeNotDeleted(Query $query): void
    {
        $query->where('deleted', 0);
    }

    public function searchKeywordAttr(Query $query, string $value): void
    {
        $value = trim($value);
        if ($value === '') {
            return;
        }

        $query->where(function (Query $subQuery) use ($value) {
            $subQuery->whereLike('code', '%' . $value . '%')
                ->whereLike('nickname', '%' . $value . '%', 'OR')
                ->whereLike('phone', '%' . $value . '%', 'OR')
                ->whereLike('email', '%' . $value . '%', 'OR')
                ->whereLike('openid_wx', '%' . $value . '%', 'OR')
                ->whereLike('remark', '%' . $value . '%', 'OR');
        });
    }

    public function searchStatusAttr(Query $query, string|int $value): void
    {
        $value = (string) $value;
        if ($value === '' || !in_array($value, ['0', '1'], true)) {
            return;
        }

        $query->where('status', (int) $value);
    }

    public function searchWechatBoundAttr(Query $query, string|int $value): void
    {
        $value = (string) $value;
        if ($value === '1') {
            $query->where('openid_wx', '<>', '')
                ->whereNotNull('openid_wx');
            return;
        }

        if ($value === '0') {
            $query->where(function (Query $subQuery) {
                $subQuery->whereNull('openid_wx')
                    ->whereOr('openid_wx', '');
            });
        }
    }

    public function searchSourceAttr(Query $query, string $value): void
    {
        $value = trim($value);
        if ($value === '') {
            return;
        }

        $query->where('source', $value);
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
}
