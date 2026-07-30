<?php

namespace app\common\service;

use app\common\model\SysPayOrder;
use think\exception\ValidateException;
use think\facade\Log;

class PayOrderDispatchService
{
    public function dispatchPaid(SysPayOrder $payOrder, array $context = []): void
    {
        $businessType = trim((string) $payOrder->business_type);
        if ($businessType === '') {
            return;
        }

        $handler = $this->resolveHandler($businessType);
        if ($handler === null) {
            Log::info('pay order dispatch skipped: handler not found', [
                'order_id' => (int) $payOrder->id,
                'business_type' => $businessType,
            ]);

            return;
        }

        $payload = [
            'order' => $payOrder,
            'business_type' => $businessType,
            'business_id' => trim((string) $payOrder->business_id),
            'context' => $context,
        ];

        if (is_string($handler)) {
            $instance = app()->make($handler);

            if (!method_exists($instance, 'handlePaid')) {
                throw new ValidateException('支付业务分发处理器缺少 handlePaid 方法');
            }

            $instance->handlePaid($payload);

            return;
        }

        if (is_callable($handler)) {
            $handler($payload);

            return;
        }

        throw new ValidateException('支付业务分发处理器无效');
    }

    public function resolveHandler(string $businessType): callable|string|null
    {
        $businessType = strtolower(trim($businessType));
        if ($businessType === '') {
            return null;
        }

        $map = $this->handlerMap();
        if (isset($map[$businessType])) {
            return $map[$businessType];
        }

        $class = '\\app\\common\\service\\pay\\' . str_replace(' ', '', ucwords(str_replace(['-', '_'], ' ', $businessType))) . 'PayHandler';

        return class_exists($class) ? $class : null;
    }

    private function handlerMap(): array
    {
        return [];
    }
}
