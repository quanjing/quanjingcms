<?php

namespace app\admin\model;

use think\db\Query;
use think\Model;

class SysNotice extends Model
{
    protected $table = 'quanjing_sys_notice';

    protected $pk = 'id';

    protected $type = [
        'id' => 'integer',
        'type' => 'integer',
        'status' => 'integer',
        'sort' => 'integer',
        'is_top' => 'integer',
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
                ->whereLike('remark', '%' . $value . '%', 'OR');
        });
    }

    public function searchTypeAttr(Query $query, string|int $value): void
    {
        $value = (string) $value;
        if ($value === '' || !in_array($value, ['1', '2'], true)) {
            return;
        }

        $query->where('type', (int) $value);
    }

    public function searchStatusAttr(Query $query, string|int $value): void
    {
        $value = (string) $value;
        if ($value === '' || !in_array($value, ['0', '1'], true)) {
            return;
        }

        $query->where('status', (int) $value);
    }
}
