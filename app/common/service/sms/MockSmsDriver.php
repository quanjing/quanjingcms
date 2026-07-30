<?php

namespace app\common\service\sms;

use think\facade\Log;

class MockSmsDriver implements SmsDriverInterface
{
    public function send(array $message, array $config = []): array
    {
        Log::info('mock sms send', [
            'message' => $message,
            'config' => $config,
        ]);

        return [
            'provider' => 'mock',
            'message_id' => uniqid('mock_sms_', true),
            'raw' => [
                'message' => $message,
            ],
        ];
    }
}
