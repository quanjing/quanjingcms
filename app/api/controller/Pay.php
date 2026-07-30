<?php

namespace app\api\controller;

use app\api\ApiController;
use app\common\service\PayService;
use think\facade\Log;
use think\response\Json;

class Pay extends ApiController
{
    public function index(): Json
    {
        return $this->success([
            'create' => '/api/pay/create',
            'query' => '/api/pay/query',
            'sync' => '/api/pay/sync',
            'close' => '/api/pay/close',
            'refund' => '/api/pay/refund',
            'alipay_notify' => '/api/pay/alipayNotify',
            'wechat_notify' => '/api/pay/wechatNotify',
        ]);
    }

    public function create(): Json
    {
        if (!$this->request->isPost()) {
            return $this->error('请求方式错误', 405);
        }

        try {
            $payload = $this->request->post();
            $payload['source_app'] = 'api';
            $payload['payer_context'] = $this->currentPayer();
            $payload['client_ip'] = (string) $this->request->ip();

            $result = (new PayService())->create($payload);
        } catch (\Throwable $exception) {
            Log::error('api pay create failed: ' . $exception->getMessage(), [
                'trace' => $exception->getTraceAsString(),
            ]);

            return $this->error($this->buildPayErrorMessage($exception), 1);
        }

        return $this->success($result, '创建支付单成功');
    }

    public function query(): Json
    {
        if (!$this->request->isPost()) {
            return $this->error('请求方式错误', 405);
        }

        try {
            $result = (new PayService())->query($this->request->post());
        } catch (\Throwable $exception) {
            Log::error('api pay query failed: ' . $exception->getMessage(), [
                'trace' => $exception->getTraceAsString(),
            ]);

            return $this->error($this->buildPayErrorMessage($exception), 1);
        }

        return $this->success($result, '查询支付单成功');
    }

    public function sync(): Json
    {
        if (!$this->request->isPost()) {
            return $this->error('请求方式错误', 405);
        }

        try {
            $result = (new PayService())->sync($this->request->post());
        } catch (\Throwable $exception) {
            Log::error('api pay sync failed: ' . $exception->getMessage(), [
                'trace' => $exception->getTraceAsString(),
            ]);

            return $this->error($this->buildPayErrorMessage($exception), 1);
        }

        return $this->success($result, '同步支付单成功');
    }

    public function close(): Json
    {
        if (!$this->request->isPost()) {
            return $this->error('请求方式错误', 405);
        }

        try {
            $payload = $this->request->post();
            $payload['source_app'] = 'api';
            $payload['payer_context'] = $this->currentPayer();

            $result = (new PayService())->close($payload);
        } catch (\Throwable $exception) {
            Log::error('api pay close failed: ' . $exception->getMessage(), [
                'trace' => $exception->getTraceAsString(),
            ]);

            return $this->error($this->buildPayErrorMessage($exception), 1);
        }

        return $this->success($result, '关闭支付单成功');
    }

    public function refund(): Json
    {
        if (!$this->request->isPost()) {
            return $this->error('请求方式错误', 405);
        }

        try {
            $payload = $this->request->post();
            $payload['source_app'] = 'api';
            $payload['payer_context'] = $this->currentPayer();

            $result = (new PayService())->refund($payload);
        } catch (\Throwable $exception) {
            Log::error('api pay refund failed: ' . $exception->getMessage(), [
                'trace' => $exception->getTraceAsString(),
            ]);

            return $this->error($this->buildPayErrorMessage($exception), 1);
        }

        return $this->success($result, '发起退款成功');
    }

    public function alipayNotify()
    {
        return $this->handleNotify('alipay');
    }

    public function wechatNotify()
    {
        return $this->handleNotify('wechat');
    }

    private function handleNotify(string $driver)
    {
        $service = new PayService();

        try {
            $service->callback(
                $driver,
                $this->request->getInput(),
                $this->request->header(),
                $this->request->param()
            );
        } catch (\Throwable $exception) {
            Log::error('api pay notify failed: ' . $exception->getMessage(), [
                'driver' => $driver,
                'trace' => $exception->getTraceAsString(),
                'body' => $this->request->getInput(),
                'params' => $this->request->param(),
            ]);

            return response($this->buildPayErrorMessage($exception), 500);
        }

        return $service->successResponse($driver);
    }

    private function buildPayErrorMessage(\Throwable $exception): string
    {
        if (env('APP_DEBUG', false)) {
            return $exception->getMessage();
        }

        return '支付处理失败';
    }

    private function currentPayer(): array
    {
        $admin = function_exists('admin_current_user') ? admin_current_user() : null;
        if (is_array($admin) && !empty($admin)) {
            return [
                'type' => 'admin',
                'id' => (int) ($admin['id'] ?? 0),
                'name' => (string) ($admin['username'] ?? ''),
            ];
        }

        $member = function_exists('member_current_user') ? member_current_user() : null;
        if (is_array($member) && !empty($member)) {
            return [
                'type' => 'member',
                'id' => (int) ($member['id'] ?? 0),
                'name' => (string) (($member['nickname'] ?? '') !== '' ? $member['nickname'] : ($member['phone'] ?? $member['email'] ?? '')),
            ];
        }

        return [
            'type' => 'guest',
            'id' => 0,
            'name' => 'guest',
        ];
    }
}
