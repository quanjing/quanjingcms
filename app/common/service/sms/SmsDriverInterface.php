<?php

namespace app\common\service\sms;

interface SmsDriverInterface
{
    public function send(array $message, array $config = []): array;
}
