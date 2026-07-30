<?php

namespace app\common\service;

use app\common\model\SysPayOrder;
use think\exception\ValidateException;
use think\facade\Log;
use Yansongda\Pay\Pay;
use Yansongda\Supports\Collection;

class PayService
{
    public const DRIVER_ALIPAY = 'alipay';
    public const DRIVER_WECHAT = 'wechat';

    private const ALIPAY_METHODS = ['web', 'h5', 'app', 'scan', 'mini'];
    private const WECHAT_METHODS = ['mp', 'mini', 'h5', 'app', 'scan'];

    public function create(array $payload): array
    {
        $driver = $this->normalizeDriver((string) ($payload['driver'] ?? sys_config('pay_driver', self::DRIVER_WECHAT)));
        $method = $this->normalizeMethod($driver, (string) ($payload['method'] ?? ''));
        $order = $this->normalizeOrderPayload($driver, $method, $payload);
        $payOrder = $this->upsertPendingOrder($driver, $method, $payload, $order);

        try {
            $result = $this->provider($driver)->{$method}($order);
        } catch (\Throwable $exception) {
            $this->markGatewayError($payOrder, $exception->getMessage());
            throw $exception;
        }

        $gatewayResult = $this->normalizeGatewayResult($result);
        $payOrder = $this->syncOrderAfterCreate($payOrder, $gatewayResult);

        return [
            'driver' => $driver,
            'method' => $method,
            'gateway' => $driver,
            'order' => $this->serializeOrder($payOrder),
            'payload' => $gatewayResult,
            'raw' => $this->normalizeRawResult($result),
        ];
    }

    public function query(array $payload): array
    {
        $payOrder = $this->findOrderByPayload($payload);
        $driver = $this->normalizeDriver((string) ($payload['driver'] ?? $payOrder?->driver ?? sys_config('pay_driver', self::DRIVER_WECHAT)));
        $result = $this->provider($driver)->query($this->normalizeTradeQuery($driver, $payload));
        $gatewayResult = $this->normalizeGatewayResult($result);
        $payOrder = $this->syncOrderByTradeData($driver, $gatewayResult, $payOrder);

        return [
            'driver' => $driver,
            'order' => $payOrder ? $this->serializeOrder($payOrder) : null,
            'result' => $gatewayResult,
            'raw' => $this->normalizeRawResult($result),
        ];
    }

    public function refund(array $payload): array
    {
        $payOrder = $this->findOrderByPayload($payload);
        $driver = $this->normalizeDriver((string) ($payload['driver'] ?? $payOrder?->driver ?? sys_config('pay_driver', self::DRIVER_WECHAT)));
        $refundRequest = $this->normalizeRefundPayload($driver, $payload);
        $result = $this->provider($driver)->refund($refundRequest);
        $gatewayResult = $this->normalizeGatewayResult($result);
        $payOrder = $this->syncOrderAfterRefund($driver, $refundRequest, $gatewayResult, $payOrder);

        return [
            'driver' => $driver,
            'order' => $payOrder ? $this->serializeOrder($payOrder) : null,
            'result' => $gatewayResult,
            'raw' => $this->normalizeRawResult($result),
        ];
    }

    public function sync(array $payload): array
    {
        return $this->query($payload);
    }

    public function close(array $payload): array
    {
        $payOrder = $this->findOrderByPayload($payload);
        $driver = $this->normalizeDriver((string) ($payload['driver'] ?? $payOrder?->driver ?? sys_config('pay_driver', self::DRIVER_WECHAT)));
        $request = $this->normalizeTradeQuery($driver, $payload);
        $result = $this->provider($driver)->close($request);
        $gatewayResult = $this->normalizeGatewayResult($result);
        $payOrder = $this->syncOrderAfterClose($gatewayResult, $payOrder);

        return [
            'driver' => $driver,
            'order' => $payOrder ? $this->serializeOrder($payOrder) : null,
            'result' => $gatewayResult,
            'raw' => $this->normalizeRawResult($result),
        ];
    }

    public function callback(string $driver, string $rawBody = '', array $headers = [], array $params = []): array
    {
        $driver = $this->normalizeDriver($driver);
        $provider = $this->provider($driver);

        $result = $driver === self::DRIVER_WECHAT
            ? $provider->callback(['body' => $rawBody, 'headers' => $headers], $params)
            : $provider->callback($params);

        $gatewayResult = $this->normalizeGatewayResult($result);
        $payOrder = $this->syncOrderByTradeData($driver, $gatewayResult, null, true);

        return [
            'driver' => $driver,
            'order' => $payOrder ? $this->serializeOrder($payOrder) : null,
            'result' => $gatewayResult,
            'raw' => $this->normalizeRawResult($result),
        ];
    }

    public function successResponse(string $driver): \Psr\Http\Message\ResponseInterface
    {
        return $this->provider($this->normalizeDriver($driver))->success();
    }

    private function provider(string $driver): mixed
    {
        Pay::config($this->payConfig($driver));

        return match ($driver) {
            self::DRIVER_ALIPAY => Pay::alipay(),
            self::DRIVER_WECHAT => Pay::wechat(),
            default => throw new ValidateException('不支持的支付驱动'),
        };
    }

    private function payConfig(string $driver): array
    {
        $logEnabled = (int) sys_config('pay_log_enabled', 0) === 1;
        $common = [
            'logger' => [
                'enable' => $logEnabled,
                'file' => app()->getRootPath() . 'runtime/log/' . $driver . '-pay.log',
                'level' => strtolower(trim((string) sys_config('pay_log_level', 'info'))) ?: 'info',
                'type' => 'single',
            ],
            'http' => [
                'timeout' => max(1, (int) sys_config('pay_http_timeout', 5)),
                'connect_timeout' => max(1, (int) sys_config('pay_http_connect_timeout', 5)),
            ],
        ];

        return match ($driver) {
            self::DRIVER_ALIPAY => $common + [
                'alipay' => [
                    'default' => array_filter([
                        'app_id' => trim((string) sys_config('pay_alipay_app_id', '')),
                        'app_secret_cert' => trim((string) sys_config('pay_alipay_app_secret_cert', '')),
                        'app_public_cert_path' => trim((string) sys_config('pay_alipay_app_public_cert_path', '')),
                        'alipay_public_cert_path' => trim((string) sys_config('pay_alipay_public_cert_path', '')),
                        'alipay_root_cert_path' => trim((string) sys_config('pay_alipay_root_cert_path', '')),
                        'return_url' => trim((string) sys_config('pay_alipay_return_url', '')),
                        'notify_url' => trim((string) sys_config('pay_alipay_notify_url', '')),
                        'app_auth_token' => trim((string) sys_config('pay_alipay_app_auth_token', '')),
                        'service_provider_id' => trim((string) sys_config('pay_alipay_service_provider_id', '')),
                        'mode' => $this->normalizeMode((string) sys_config('pay_alipay_mode', 'normal')),
                    ], static fn ($value) => $value !== ''),
                ],
            ],
            self::DRIVER_WECHAT => $common + [
                'wechat' => [
                    'default' => array_filter([
                        'mch_id' => trim((string) sys_config('pay_wechat_mch_id', '')),
                        'mch_secret_key_v2' => trim((string) sys_config('pay_wechat_mch_secret_key_v2', '')),
                        'mch_secret_key' => trim((string) sys_config('pay_wechat_mch_secret_key', '')),
                        'mch_secret_cert' => trim((string) sys_config('pay_wechat_mch_secret_cert', '')),
                        'mch_public_cert_path' => trim((string) sys_config('pay_wechat_mch_public_cert_path', '')),
                        'notify_url' => trim((string) sys_config('pay_wechat_notify_url', '')),
                        'app_id' => trim((string) sys_config('pay_wechat_app_id', '')),
                        'mp_app_id' => trim((string) sys_config('pay_wechat_mp_app_id', '')),
                        'mini_app_id' => trim((string) sys_config('pay_wechat_mini_app_id', '')),
                        'sub_app_id' => trim((string) sys_config('pay_wechat_sub_app_id', '')),
                        'sub_mp_app_id' => trim((string) sys_config('pay_wechat_sub_mp_app_id', '')),
                        'sub_mini_app_id' => trim((string) sys_config('pay_wechat_sub_mini_app_id', '')),
                        'sub_mch_id' => trim((string) sys_config('pay_wechat_sub_mch_id', '')),
                        'mode' => $this->normalizeMode((string) sys_config('pay_wechat_mode', 'normal')),
                    ], static fn ($value) => $value !== ''),
                    + [
                        'wechat_public_cert_path' => $this->parseJsonMap((string) sys_config('pay_wechat_public_cert_path', '')),
                    ],
                ],
            ],
            default => throw new ValidateException('不支持的支付驱动'),
        };
    }

    private function normalizeDriver(string $driver): string
    {
        $driver = strtolower(trim($driver));

        return match ($driver) {
            'wechat', 'wx', 'wechatpay' => self::DRIVER_WECHAT,
            'alipay', 'ali' => self::DRIVER_ALIPAY,
            default => throw new ValidateException('不支持的支付驱动'),
        };
    }

    private function normalizeMethod(string $driver, string $method): string
    {
        $method = strtolower(trim($method));

        if ($method === '') {
            return $driver === self::DRIVER_ALIPAY ? 'web' : 'h5';
        }

        $allowed = $driver === self::DRIVER_ALIPAY ? self::ALIPAY_METHODS : self::WECHAT_METHODS;
        if (!in_array($method, $allowed, true)) {
            throw new ValidateException('不支持的支付方式');
        }

        return $method;
    }

    private function normalizeOrderPayload(string $driver, string $method, array $payload): array
    {
        $outTradeNo = trim((string) ($payload['out_trade_no'] ?? ''));
        if ($outTradeNo === '') {
            throw new ValidateException('商户订单号不能为空');
        }

        $description = trim((string) ($payload['description'] ?? $payload['subject'] ?? ''));
        if ($description === '') {
            throw new ValidateException('支付标题不能为空');
        }

        $amount = $this->normalizeAmount($payload['amount'] ?? $payload['total_amount'] ?? $payload['total'] ?? null);

        if ($driver === self::DRIVER_ALIPAY) {
            $order = [
                'out_trade_no' => $outTradeNo,
                'total_amount' => $this->formatDecimal($amount),
                'subject' => $description,
            ];

            if (!empty($payload['return_url'])) {
                $order['_return_url'] = trim((string) $payload['return_url']);
            }

            if ($method === 'h5' && !empty($payload['quit_url'])) {
                $order['quit_url'] = trim((string) $payload['quit_url']);
            }

            return $order;
        }

        $order = [
            'out_trade_no' => $outTradeNo,
            'description' => $description,
            'amount' => [
                'total' => $this->amountToFen($amount),
            ],
        ];

        if (in_array($method, ['mp', 'mini'], true)) {
            $openid = trim((string) ($payload['openid'] ?? ($payload['payer']['openid'] ?? '')));
            if ($openid === '') {
                throw new ValidateException('openid 不能为空');
            }

            $order['payer'] = ['openid' => $openid];
        }

        if (!empty($payload['attach'])) {
            $order['attach'] = trim((string) $payload['attach']);
        }

        return $order;
    }

    private function normalizeTradeQuery(string $driver, array $payload): array
    {
        $outTradeNo = trim((string) ($payload['out_trade_no'] ?? ''));
        $tradeNo = trim((string) ($payload['trade_no'] ?? ''));

        if ($outTradeNo === '' && $tradeNo === '') {
            throw new ValidateException('查询订单号不能为空');
        }

        if ($driver === self::DRIVER_ALIPAY) {
            return array_filter([
                'out_trade_no' => $outTradeNo,
                'trade_no' => $tradeNo,
            ], static fn (string $value): bool => $value !== '');
        }

        return $outTradeNo !== ''
            ? ['out_trade_no' => $outTradeNo]
            : ['transaction_id' => $tradeNo];
    }

    private function normalizeRefundPayload(string $driver, array $payload): array
    {
        $outTradeNo = trim((string) ($payload['out_trade_no'] ?? ''));
        $tradeNo = trim((string) ($payload['trade_no'] ?? ''));
        if ($outTradeNo === '' && $tradeNo === '') {
            throw new ValidateException('退款订单号不能为空');
        }

        $refundNo = trim((string) ($payload['out_refund_no'] ?? ''));
        if ($refundNo === '') {
            $refundNo = 'refund_' . date('YmdHis') . '_' . substr(md5($outTradeNo . microtime(true)), 0, 8);
        }

        $refundAmount = $this->normalizeAmount($payload['refund_amount'] ?? $payload['amount'] ?? null);

        if ($driver === self::DRIVER_ALIPAY) {
            return array_filter([
                'out_trade_no' => $outTradeNo,
                'trade_no' => $tradeNo,
                'out_request_no' => $refundNo,
                'refund_amount' => $this->formatDecimal($refundAmount),
                'refund_reason' => trim((string) ($payload['reason'] ?? '')),
            ], static fn ($value): bool => $value !== '');
        }

        $totalAmount = $this->normalizeAmount($payload['total_amount'] ?? $payload['total'] ?? $payload['refund_amount'] ?? null);

        return array_filter([
            'out_trade_no' => $outTradeNo,
            'transaction_id' => $tradeNo,
            'out_refund_no' => $refundNo,
            'reason' => trim((string) ($payload['reason'] ?? '')),
            'amount' => [
                'refund' => $this->amountToFen($refundAmount),
                'total' => $this->amountToFen($totalAmount),
                'currency' => 'CNY',
            ],
        ], static fn ($value): bool => $value !== '');
    }

    private function upsertPendingOrder(string $driver, string $method, array $payload, array $order): SysPayOrder
    {
        $payOrder = SysPayOrder::notDeleted()->where('out_trade_no', (string) $order['out_trade_no'])->find();
        if (!$payOrder) {
            $payOrder = new SysPayOrder();
        }

        $payer = $this->normalizePayerContext($payload['payer_context'] ?? []);
        $amountFen = $driver === self::DRIVER_ALIPAY
            ? $this->amountToFen((float) ($order['total_amount'] ?? 0))
            : (int) (($order['amount']['total'] ?? 0));
        $subject = (string) ($order['subject'] ?? $order['description'] ?? '');
        $now = date('Y-m-d H:i:s');
        $creator = $payer['name'] !== '' ? $payer['name'] : 'system';

        $data = [
            'driver' => $driver,
            'method' => $method,
            'out_trade_no' => (string) $order['out_trade_no'],
            'subject' => $subject,
            'description' => $subject,
            'amount_fen' => $amountFen,
            'refund_amount_fen' => (int) ($payOrder->refund_amount_fen ?? 0),
            'currency' => 'CNY',
            'status' => SysPayOrder::STATUS_PENDING,
            'status_text' => 'pending',
            'payer_type' => $payer['type'],
            'payer_id' => $payer['id'],
            'payer_name' => $payer['name'],
            'openid' => (string) ($order['payer']['openid'] ?? ''),
            'source_app' => trim((string) ($payload['source_app'] ?? 'api')),
            'client_ip' => trim((string) ($payload['client_ip'] ?? '')),
            'attach' => trim((string) ($payload['attach'] ?? '')),
            'business_type' => trim((string) ($payload['business_type'] ?? '')),
            'business_id' => trim((string) ($payload['business_id'] ?? '')),
            'channel_request' => $this->jsonEncode($order),
            'extra' => $this->jsonEncode([
                'return_url' => (string) ($payload['return_url'] ?? ''),
                'quit_url' => (string) ($payload['quit_url'] ?? ''),
            ]),
            'updater' => $creator,
            'update_time' => $now,
            'deleted' => 0,
        ];

        if (!$payOrder->exists) {
            $data['creator'] = $creator;
            $data['create_time'] = $now;
        }

        $payOrder->save($data);

        return $payOrder;
    }

    private function syncOrderAfterCreate(SysPayOrder $payOrder, array $gatewayResult): SysPayOrder
    {
        $tradeNo = $this->extractTradeNo($gatewayResult);
        $updates = [
            'trade_no' => $tradeNo !== '' ? $tradeNo : (string) $payOrder->trade_no,
            'channel_response' => $this->jsonEncode($gatewayResult),
            'updater' => 'system',
            'update_time' => date('Y-m-d H:i:s'),
        ];

        $payOrder->save($updates);

        return $payOrder->refresh();
    }

    private function syncOrderByTradeData(string $driver, array $gatewayResult, ?SysPayOrder $payOrder = null, bool $fromNotify = false): ?SysPayOrder
    {
        $previousStatus = $payOrder ? (int) $payOrder->status : null;
        $trade = $this->extractTradeData($driver, $gatewayResult);
        if ($trade['out_trade_no'] === '' && $trade['trade_no'] === '') {
            return $payOrder;
        }

        $payOrder ??= $this->findOrderByTradeKeys($trade['out_trade_no'], $trade['trade_no']);
        if (!$payOrder) {
            $payOrder = new SysPayOrder();
            $payOrder->save([
                'driver' => $driver,
                'method' => '',
                'out_trade_no' => $trade['out_trade_no'] !== '' ? $trade['out_trade_no'] : ('callback_' . date('YmdHis')),
                'trade_no' => $trade['trade_no'],
                'subject' => '',
                'description' => '',
                'amount_fen' => $trade['amount_fen'],
                'refund_amount_fen' => $trade['refund_amount_fen'],
                'currency' => 'CNY',
                'status' => $trade['status'],
                'status_text' => $trade['status_text'],
                'openid' => $trade['openid'],
                'source_app' => 'notify',
                'paid_time' => $trade['paid_time'],
                'refund_time' => $trade['refund_time'],
                'notify_time' => $fromNotify ? date('Y-m-d H:i:s') : null,
                'channel_response' => $this->jsonEncode($gatewayResult),
                'creator' => 'system',
                'updater' => 'system',
                'create_time' => date('Y-m-d H:i:s'),
                'update_time' => date('Y-m-d H:i:s'),
                'deleted' => 0,
            ]);

            $this->dispatchOrderState($payOrder, null, $fromNotify);

            return $payOrder;
        }

        $updates = [
            'trade_no' => $trade['trade_no'] !== '' ? $trade['trade_no'] : (string) $payOrder->trade_no,
            'amount_fen' => $trade['amount_fen'] > 0 ? $trade['amount_fen'] : (int) $payOrder->amount_fen,
            'refund_amount_fen' => $trade['refund_amount_fen'] > 0 ? $trade['refund_amount_fen'] : (int) $payOrder->refund_amount_fen,
            'status' => $trade['status'],
            'status_text' => $trade['status_text'],
            'openid' => $trade['openid'] !== '' ? $trade['openid'] : (string) $payOrder->openid,
            'paid_time' => $trade['paid_time'] !== '' ? $trade['paid_time'] : $payOrder->paid_time,
            'refund_time' => $trade['refund_time'] !== '' ? $trade['refund_time'] : $payOrder->refund_time,
            'channel_response' => $this->jsonEncode($gatewayResult),
            'updater' => 'system',
            'update_time' => date('Y-m-d H:i:s'),
        ];

        if ($fromNotify) {
            $updates['notify_time'] = date('Y-m-d H:i:s');
            $updates['notify_payload'] = $this->jsonEncode($gatewayResult);
        }

        $payOrder->save($updates);

        $payOrder = $payOrder->refresh();
        $this->dispatchOrderState($payOrder, $previousStatus, $fromNotify);

        return $payOrder;
    }

    private function syncOrderAfterRefund(string $driver, array $refundRequest, array $gatewayResult, ?SysPayOrder $payOrder): ?SysPayOrder
    {
        $payOrder ??= $this->findOrderByTradeKeys((string) ($refundRequest['out_trade_no'] ?? ''), (string) ($refundRequest['transaction_id'] ?? $refundRequest['trade_no'] ?? ''));
        if (!$payOrder) {
            return null;
        }

        $refundAmountFen = $driver === self::DRIVER_ALIPAY
            ? $this->amountToFen((float) ($gatewayResult['refund_fee'] ?? $refundRequest['refund_amount'] ?? 0))
            : (int) (($gatewayResult['amount']['refund'] ?? $refundRequest['amount']['refund'] ?? 0));

        $totalRefundFen = max((int) $payOrder->refund_amount_fen, 0) + max($refundAmountFen, 0);
        $isFullyRefunded = $totalRefundFen >= (int) $payOrder->amount_fen && (int) $payOrder->amount_fen > 0;

        $payOrder->save([
            'out_refund_no' => (string) ($refundRequest['out_refund_no'] ?? $refundRequest['out_request_no'] ?? ''),
            'refund_amount_fen' => $totalRefundFen,
            'status' => $isFullyRefunded ? SysPayOrder::STATUS_REFUNDED : (int) $payOrder->status,
            'status_text' => $isFullyRefunded ? 'refunded' : (string) $payOrder->status_text,
            'refund_time' => date('Y-m-d H:i:s'),
            'channel_response' => $this->jsonEncode($gatewayResult),
            'updater' => 'system',
            'update_time' => date('Y-m-d H:i:s'),
        ]);

        return $payOrder->refresh();
    }

    private function syncOrderAfterClose(array $gatewayResult, ?SysPayOrder $payOrder): ?SysPayOrder
    {
        if (!$payOrder) {
            return null;
        }

        $previousStatus = (int) $payOrder->status;
        $payOrder->save([
            'status' => SysPayOrder::STATUS_CLOSED,
            'status_text' => 'closed',
            'channel_response' => $this->jsonEncode($gatewayResult),
            'updater' => 'system',
            'update_time' => date('Y-m-d H:i:s'),
        ]);

        $payOrder = $payOrder->refresh();
        $this->dispatchOrderState($payOrder, $previousStatus, false);

        return $payOrder;
    }

    private function findOrderByPayload(array $payload): ?SysPayOrder
    {
        $outTradeNo = trim((string) ($payload['out_trade_no'] ?? ''));
        $tradeNo = trim((string) ($payload['trade_no'] ?? ''));

        return $this->findOrderByTradeKeys($outTradeNo, $tradeNo);
    }

    private function findOrderByTradeKeys(string $outTradeNo, string $tradeNo): ?SysPayOrder
    {
        if ($outTradeNo !== '') {
            $order = SysPayOrder::notDeleted()->where('out_trade_no', $outTradeNo)->find();
            if ($order) {
                return $order;
            }
        }

        if ($tradeNo !== '') {
            return SysPayOrder::notDeleted()->where('trade_no', $tradeNo)->find();
        }

        return null;
    }

    private function markGatewayError(SysPayOrder $payOrder, string $message): void
    {
        $payOrder->save([
            'status' => SysPayOrder::STATUS_FAILED,
            'status_text' => 'failed',
            'last_error' => mb_substr($message, 0, 500),
            'updater' => 'system',
            'update_time' => date('Y-m-d H:i:s'),
        ]);
    }

    private function extractTradeData(string $driver, array $gatewayResult): array
    {
        if ($driver === self::DRIVER_WECHAT) {
            $trade = is_array($gatewayResult['resource'] ?? null) ? $gatewayResult['resource'] : $gatewayResult;
            $state = strtoupper(trim((string) ($trade['trade_state'] ?? '')));

            return [
                'out_trade_no' => trim((string) ($trade['out_trade_no'] ?? '')),
                'trade_no' => trim((string) ($trade['transaction_id'] ?? '')),
                'amount_fen' => max(0, (int) ($trade['amount']['total'] ?? 0)),
                'refund_amount_fen' => max(0, (int) ($trade['amount']['refund'] ?? 0)),
                'openid' => trim((string) ($trade['payer']['openid'] ?? '')),
                'paid_time' => $this->normalizeDateTime((string) ($trade['success_time'] ?? '')),
                'refund_time' => $state === 'REFUND' ? date('Y-m-d H:i:s') : '',
                'status' => $this->mapWechatStatus($state),
                'status_text' => $this->mapWechatStatusText($state),
            ];
        }

        $tradeStatus = strtoupper(trim((string) ($gatewayResult['trade_status'] ?? '')));
        $refundFee = $gatewayResult['refund_fee'] ?? $gatewayResult['send_back_fee'] ?? null;

        return [
            'out_trade_no' => trim((string) ($gatewayResult['out_trade_no'] ?? '')),
            'trade_no' => trim((string) ($gatewayResult['trade_no'] ?? '')),
            'amount_fen' => $this->amountToFen((float) ($gatewayResult['total_amount'] ?? 0)),
            'refund_amount_fen' => $refundFee !== null ? $this->amountToFen((float) $refundFee) : 0,
            'openid' => '',
            'paid_time' => $this->normalizeDateTime((string) ($gatewayResult['gmt_payment'] ?? $gatewayResult['send_pay_date'] ?? '')),
            'refund_time' => $this->normalizeDateTime((string) ($gatewayResult['gmt_refund_pay'] ?? '')),
            'status' => $this->mapAlipayStatus($tradeStatus),
            'status_text' => $this->mapAlipayStatusText($tradeStatus),
        ];
    }

    private function extractTradeNo(array $gatewayResult): string
    {
        if (!empty($gatewayResult['trade_no'])) {
            return trim((string) $gatewayResult['trade_no']);
        }

        if (!empty($gatewayResult['transaction_id'])) {
            return trim((string) $gatewayResult['transaction_id']);
        }

        if (!empty($gatewayResult['resource']['transaction_id'])) {
            return trim((string) $gatewayResult['resource']['transaction_id']);
        }

        return '';
    }

    private function normalizeGatewayResult(mixed $result): array
    {
        if ($result instanceof Collection) {
            return $result->toArray();
        }

        if ($result instanceof \Psr\Http\Message\ResponseInterface) {
            return [
                'status' => $result->getStatusCode(),
                'headers' => $result->getHeaders(),
                'body' => (string) $result->getBody(),
            ];
        }

        if (is_array($result)) {
            return $result;
        }

        if (is_object($result) && method_exists($result, 'toArray')) {
            return $result->toArray();
        }

        return ['value' => $result];
    }

    private function normalizeRawResult(mixed $result): mixed
    {
        if ($result instanceof Collection) {
            return $result->toArray();
        }

        if ($result instanceof \Psr\Http\Message\ResponseInterface) {
            return (string) $result->getBody();
        }

        if (is_array($result)) {
            return $result;
        }

        if (is_object($result) && method_exists($result, 'toArray')) {
            return $result->toArray();
        }

        return $result;
    }

    private function normalizeAmount(mixed $amount): float
    {
        if (is_array($amount)) {
            $amount = $amount['total'] ?? $amount['value'] ?? null;
        }

        $amount = (float) $amount;
        if ($amount <= 0) {
            throw new ValidateException('支付金额必须大于 0');
        }

        return round($amount, 2);
    }

    private function amountToFen(float $amount): int
    {
        return (int) round($amount * 100);
    }

    private function formatDecimal(float $amount): string
    {
        return number_format($amount, 2, '.', '');
    }

    private function normalizeMode(string $mode): int
    {
        return match (strtolower(trim($mode))) {
            'sandbox' => Pay::MODE_SANDBOX,
            'service' => Pay::MODE_SERVICE,
            default => Pay::MODE_NORMAL,
        };
    }

    private function normalizeDateTime(string $value): string
    {
        $value = trim($value);
        if ($value === '') {
            return '';
        }

        $timestamp = strtotime($value);

        return $timestamp ? date('Y-m-d H:i:s', $timestamp) : '';
    }

    private function normalizePayerContext(array $payer): array
    {
        return [
            'type' => trim((string) ($payer['type'] ?? 'guest')) ?: 'guest',
            'id' => max(0, (int) ($payer['id'] ?? 0)),
            'name' => trim((string) ($payer['name'] ?? '')),
        ];
    }

    private function serializeOrder(SysPayOrder $payOrder): array
    {
        return [
            'id' => (int) $payOrder->id,
            'driver' => (string) $payOrder->driver,
            'method' => (string) $payOrder->method,
            'out_trade_no' => (string) $payOrder->out_trade_no,
            'trade_no' => (string) $payOrder->trade_no,
            'out_refund_no' => (string) $payOrder->out_refund_no,
            'subject' => (string) $payOrder->subject,
            'amount' => $this->formatDecimal(((int) $payOrder->amount_fen) / 100),
            'refund_amount' => $this->formatDecimal(((int) $payOrder->refund_amount_fen) / 100),
            'currency' => (string) $payOrder->currency,
            'status_code' => (int) $payOrder->status,
            'status' => (string) $payOrder->status_text,
            'payer_type' => (string) $payOrder->payer_type,
            'payer_id' => (int) $payOrder->payer_id,
            'payer_name' => (string) $payOrder->payer_name,
            'openid' => (string) $payOrder->openid,
            'source_app' => (string) $payOrder->source_app,
            'business_type' => (string) $payOrder->business_type,
            'business_id' => (string) $payOrder->business_id,
            'paid_time' => (string) $payOrder->paid_time,
            'refund_time' => (string) $payOrder->refund_time,
            'notify_time' => (string) $payOrder->notify_time,
            'create_time' => (string) $payOrder->create_time,
            'update_time' => (string) $payOrder->update_time,
        ];
    }

    private function dispatchOrderState(SysPayOrder $payOrder, ?int $previousStatus, bool $fromNotify): void
    {
        if ((int) $payOrder->status !== SysPayOrder::STATUS_PAID) {
            return;
        }

        if ($previousStatus === SysPayOrder::STATUS_PAID) {
            return;
        }

        try {
            (new PayOrderDispatchService())->dispatchPaid($payOrder, [
                'from_notify' => $fromNotify,
                'previous_status' => $previousStatus,
            ]);
        } catch (\Throwable $exception) {
            Log::error('pay order dispatch failed: ' . $exception->getMessage(), [
                'order_id' => (int) $payOrder->id,
                'out_trade_no' => (string) $payOrder->out_trade_no,
                'business_type' => (string) $payOrder->business_type,
                'trace' => $exception->getTraceAsString(),
            ]);
        }
    }

    private function mapWechatStatus(string $state): int
    {
        return match ($state) {
            'SUCCESS' => SysPayOrder::STATUS_PAID,
            'REFUND' => SysPayOrder::STATUS_REFUNDED,
            'CLOSED', 'REVOKED' => SysPayOrder::STATUS_CLOSED,
            'PAYERROR' => SysPayOrder::STATUS_FAILED,
            default => SysPayOrder::STATUS_PENDING,
        };
    }

    private function mapWechatStatusText(string $state): string
    {
        return match ($state) {
            'SUCCESS' => 'paid',
            'REFUND' => 'refunded',
            'CLOSED', 'REVOKED' => 'closed',
            'PAYERROR' => 'failed',
            default => 'pending',
        };
    }

    private function mapAlipayStatus(string $state): int
    {
        return match ($state) {
            'TRADE_SUCCESS', 'TRADE_FINISHED' => SysPayOrder::STATUS_PAID,
            'TRADE_CLOSED' => SysPayOrder::STATUS_CLOSED,
            default => SysPayOrder::STATUS_PENDING,
        };
    }

    private function mapAlipayStatusText(string $state): string
    {
        return match ($state) {
            'TRADE_SUCCESS', 'TRADE_FINISHED' => 'paid',
            'TRADE_CLOSED' => 'closed',
            default => 'pending',
        };
    }

    private function parseJsonMap(string $input): array
    {
        $input = trim($input);
        if ($input === '') {
            return [];
        }

        $decoded = json_decode($input, true);
        if (!is_array($decoded)) {
            Log::warning('pay config json map invalid', ['input' => $input]);

            return [];
        }

        $result = [];
        foreach ($decoded as $key => $value) {
            $serial = trim((string) $key);
            $path = trim((string) $value);

            if ($serial === '' || $path === '') {
                continue;
            }

            $result[$serial] = $path;
        }

        return $result;
    }

    private function jsonEncode(mixed $value): string
    {
        $json = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        return is_string($json) ? $json : '';
    }
}
