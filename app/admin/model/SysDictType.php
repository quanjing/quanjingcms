<?php

namespace app\admin\model;

use think\db\Query;
use think\Model;

class SysDictType extends Model
{
    protected $table = 'quanjing_sys_dict_type';

    protected $pk = 'id';

    protected $type = [
        'id' => 'integer',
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
            $subQuery->whereLike('name', '%' . $value . '%')
                ->whereLike('type', '%' . $value . '%', 'OR')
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

    public static function getOptionList(): array
    {
        return self::notDeleted()
            ->field(['id', 'name', 'type', 'status'])
            ->order('id', 'desc')
            ->select()
            ->toArray();
    }
}
