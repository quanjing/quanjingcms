<?php

namespace app\common\model;

use think\db\Query;
use think\Model;

class SysUploadFile extends Model
{
    protected $name = 'sys_upload_file';

    protected $pk = 'id';

    protected $type = [
        'id' => 'integer',
        'size' => 'integer',
        'uploader_id' => 'integer',
        'status' => 'integer',
        'deleted' => 'integer',
    ];

    protected $disuse = ['deleted'];

    public function scopeNotDeleted(Query $query): void
    {
        $query->where('deleted', 0);
    }
}
