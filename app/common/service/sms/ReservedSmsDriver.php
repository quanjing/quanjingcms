<?php

namespace app\common\service\sms;

use RuntimeException;

class ReservedSmsDriver implements SmsDriverInterface
{
    public function __construct(
        private readonly string $driver
    ) {
    }

    public function send(array $message, array $config = []): array
    {
        throw new RuntimeException(sprintf(
            '短信驱动 %s 已预留，但尚未接入具体签名实现，请先切换到 mock/custom 驱动或继续补充该供应商适配器',
            $this->driver
        ));
    }
}
