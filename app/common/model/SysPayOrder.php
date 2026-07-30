<?php

namespace app\common\model;

use think\db\Query;
use think\Model;

class SysPayOrder extends Model
{
    protected $name = 'sys_pay_order';

    protected $pk = 'id';

    protected $type = [
        'id' => 'integer',
        'amount_fen' => 'integer',
        'refund_amount_fen' => 'integer',
        'payer_id' => 'integer',
        'status' => 'integer',
        'deleted' => 'integer',
    ];

    protected $disuse = ['deleted'];

    public const STATUS_PENDING = 0;
    public const STATUS_PAID = 1;
    public const STATUS_REFUNDED = 2;
    public const STATUS_CLOSED = 3;
    public const STATUS_FAILED = 4;

    public function scopeNotDeleted(Query $query): void
    {
        $query->where('deleted', 0);
    }
}
