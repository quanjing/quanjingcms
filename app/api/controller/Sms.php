<?php

namespace app\api\controller;

use app\api\ApiController;
use app\common\service\SmsService;
use app\common\service\SmsVerifyCodeService;
use think\response\Json;

class Sms extends ApiController
{
    public function index(): Json
    {
        return $this->success([
            'send' => '/api/sms/send',
            'send_code' => '/api/sms/sendCode',
            'verify_code' => '/api/sms/verifyCode',
        ]);
    }

    public function send(): Json
    {
        if (!$this->request->isPost()) {
            return $this->error('请求方式错误', 405);
        }

        $service = new SmsService();
        $mobile = trim((string) $this->request->post('mobile', ''));
        $scene = trim((string) $this->request->post('scene', 'custom'));
        $content = trim((string) $this->request->post('content', ''));
        $templateCode = trim((string) $this->request->post('template_code', ''));
        $signName = trim((string) $this->request->post('sign_name', ''));
        $code = trim((string) $this->request->post('code', ''));
        $params = $this->parseTemplateParams($this->request->post('params', $this->request->post('template_params', [])));

        try {
            if ($code !== '') {
                $result = $service->sendVerifyCode($mobile, $code, $scene);
            } elseif ($content === '' && $templateCode === '' && $scene !== '') {
                $result = $service->sendSceneMessage($mobile, $scene, $params, array_filter([
                    'sign_name' => $signName,
                ], static fn (string $item): bool => $item !== ''));
            } else {
                $result = $service->send([
                    'mobile' => $mobile,
                    'scene' => $scene,
                    'content' => $content,
                    'template_code' => $templateCode,
                    'sign_name' => $signName,
                    'template_params' => $params,
                ]);
            }
        } catch (\Throwable $exception) {
            return $this->error($exception->getMessage(), 1);
        }

        return $this->success($result, $service->successMessage($result));
    }

    public function sendCode(): Json
    {
        if (!$this->request->isPost()) {
            return $this->error('请求方式错误', 405);
        }

        try {
            $result = (new SmsVerifyCodeService())->sendCode(
                trim((string) $this->request->post('mobile', '')),
                trim((string) $this->request->post('scene', 'default')),
                trim((string) $this->request->post('biz_key', '')),
                [
                    'expire' => (int) $this->request->post('expire/d', 600),
                    'interval' => (int) $this->request->post('interval/d', 60),
                    'length' => (int) $this->request->post('length/d', 6),
                ]
            );
        } catch (\Throwable $exception) {
            return $this->error($exception->getMessage(), 1);
        }

        return $this->success($result, !empty($result['mock']) ? '短信验证码已发送（当前为 Mock 模式，请查看日志）' : '短信验证码已发送');
    }

    public function verifyCode(): Json
    {
        if (!$this->request->isPost()) {
            return $this->error('请求方式错误', 405);
        }

        $service = new SmsVerifyCodeService();
        $result = $service->verifyCode(
            trim((string) $this->request->post('mobile', '')),
            trim((string) $this->request->post('scene', 'default')),
            trim((string) $this->request->post('biz_key', '')),
            trim((string) $this->request->post('code', ''))
        );

        if ($result !== true) {
            return $this->error($result, 1);
        }

        return $this->success([
            'verified' => true,
        ], '短信验证码校验通过');
    }

    private function parseTemplateParams(mixed $input): array
    {
        if (is_array($input)) {
            return $input;
        }

        $input = trim((string) $input);
        if ($input === '') {
            return [];
        }

        $decoded = json_decode($input, true);

        return is_array($decoded) ? $decoded : [];
    }
}
