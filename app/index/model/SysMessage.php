<?php

namespace app\index\model;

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
}
