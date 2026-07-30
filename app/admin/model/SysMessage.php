<?php

namespace app\admin\model;

use think\db\Query;
use think\Model;

class SysMessage extends Model
{
    protected $table = 'quanjing_sys_message';

    protected $pk = 'id';

    protected $type = [
        'id' => 'integer',
        'user_id' => 'integer',
        'sender_id' => 'integer',
        'read_status' => 'integer',
        'status' => 'integer',
        'deleted' => 'integer',
    ];

    protected $disuse = ['deleted'];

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
            $subQuery->whereLike('title', '%' . $value . '%')
                ->whereLike('summary', '%' . $value . '%', 'OR')
                ->whereLike('content', '%' . $value . '%', 'OR')
                ->whereLike('remark', '%' . $value . '%', 'OR')
                ->whereLike('biz_type', '%' . $value . '%', 'OR');
        });
    }

    public function searchUserIdAttr(Query $query, string|int $value): void
    {
        $value = (int) $value;
        if ($value <= 0) {
            return;
        }

        $query->where('user_id', $value);
    }

    public function searchReadStatusAttr(Query $query, string|int $value): void
    {
        $value = (string) $value;
        if ($value === '' || !in_array($value, ['0', '1'], true)) {
            return;
        }

        $query->where('read_status', (int) $value);
    }

    public function searchStatusAttr(Query $query, string|int $value): void
    {
        $value = (string) $value;
        if ($value === '' || !in_array($value, ['0', '1'], true)) {
            return;
        }

        $query->where('status', (int) $value);
    }

    public function member()
    {
        return $this->belongsTo(SysMember::class, 'user_id', 'id');
    }
}
