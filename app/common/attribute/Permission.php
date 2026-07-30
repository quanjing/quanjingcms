<?php

namespace app\common\attribute;

use Attribute;

#[Attribute(Attribute::TARGET_METHOD | Attribute::IS_REPEATABLE)]
class Permission
{
    public array $codes;

    public function __construct(
        string|array $code,
        public string $mode = 'all',
        public bool $allowSuperAdmin = true,
        public string $message = '无操作权限'
    ) {
        $this->codes = array_values(array_unique(array_filter(array_map(
            static fn ($item) => trim((string) $item),
            (array) $code
        ))));

        $this->mode = strtolower($this->mode) === 'any' ? 'any' : 'all';
    }
}
