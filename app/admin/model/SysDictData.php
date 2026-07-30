<?php

namespace app\admin\model;

use think\db\Query;
use think\Model;

class SysDictData extends Model
{
    protected $table = 'quanjing_sys_dict_data';

    protected $pk = 'id';

    protected $type = [
        'id' => 'integer',
        'sort' => 'integer',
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
            $subQuery->whereLike('label', '%' . $value . '%')
                ->whereLike('value', '%' . $value . '%', 'OR')
                ->whereLike('dict_type', '%' . $value . '%', 'OR')
                ->whereLike('remark', '%' . $value . '%', 'OR');
        });
    }

    public function searchDictTypeAttr(Query $query, string $value): void
    {
        $value = trim($value);
        if ($value === '') {
            return;
        }

        $query->where('dict_type', $value);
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
