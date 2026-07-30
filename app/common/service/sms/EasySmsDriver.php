<?php

namespace app\common\service\sms;

use Overtrue\EasySms\EasySms;
use Overtrue\EasySms\Exceptions\NoGatewayAvailableException;
use RuntimeException;

class EasySmsDriver implements SmsDriverInterface
{
    public function __construct(
        private readonly string $gateway
    ) {
    }

    public function send(array $message, array $config = []): array
    {
        $templateCode = trim((string) ($message['template_code'] ?? ''));
        if ($templateCode === '') {
            throw new RuntimeException('当前短信网关必须配置 template_code');
        }

        $easySmsConfig = is_array($config['easy_sms'] ?? null) ? $config['easy_sms'] : [];
        $gateways = is_array($easySmsConfig['gateways'] ?? null) ? $easySmsConfig['gateways'] : [];
        $gatewayConfig = is_array($gateways[$this->gateway] ?? null) ? $gateways[$this->gateway] : [];

        if (empty($gatewayConfig)) {
            throw new RuntimeException(sprintf('短信网关 %s 配置不存在', $this->gateway));
        }

        $payload = [
            'content' => (string) ($message['content'] ?? ''),
            'template' => $templateCode,
            'data' => $this->buildTemplateData($message),
        ];

        try {
            $results = (new EasySms($this->buildEasySmsConfig($easySmsConfig)))->send(
                (string) ($message['mobile'] ?? ''),
                $payload,
                [$this->gateway]
            );
        } catch (NoGatewayAvailableException $exception) {
            throw $this->buildGatewayException($exception);
        } catch (\Throwable $exception) {
            throw new RuntimeException($exception->getMessage(), (int) $exception->getCode(), $exception);
        }

        $gatewayResult = $results[$this->gateway] ?? null;
        if (!is_array($gatewayResult)) {
            throw new RuntimeException(sprintf('短信网关 %s 返回结果无效', $this->gateway));
        }

        $rawResult = is_array($gatewayResult['result'] ?? null) ? $gatewayResult['result'] : [];

        return [
            'provider' => $this->gateway,
            'gateway' => $this->gateway,
            'message_id' => $this->extractMessageId($rawResult),
            'raw' => $results,
        ];
    }

    private function buildEasySmsConfig(array $easySmsConfig): array
    {
        $gateways = is_array($easySmsConfig['gateways'] ?? null) ? $easySmsConfig['gateways'] : [];

        return [
            'timeout' => (float) ($easySmsConfig['timeout'] ?? 10.0),
            'default' => [
                'strategy' => \Overtrue\EasySms\Strategies\OrderStrategy::class,
                'gateways' => [$this->gateway],
            ],
            'gateways' => $gateways,
        ];
    }

    private function buildTemplateData(array $message): array
    {
        $data = is_array($message['template_params'] ?? null) ? $message['template_params'] : [];
        $signName = trim((string) ($message['sign_name'] ?? ''));

        if ($signName !== '' && \in_array($this->gateway, ['aliyun', 'qcloud'], true) && !isset($data['sign_name'])) {
            $data['sign_name'] = $signName;
        }

        if ($this->gateway === 'huawei' && $signName !== '' && !isset($data['from'])) {
            $data['from'] = $signName;
        }

        return $data;
    }

    private function buildGatewayException(NoGatewayAvailableException $exception): RuntimeException
    {
        $lastException = $exception->getLastException();
        if ($lastException instanceof \Throwable) {
            return new RuntimeException($lastException->getMessage(), (int) $lastException->getCode(), $lastException);
        }

        return new RuntimeException(sprintf('短信网关 %s 发送失败', $this->gateway), (int) $exception->getCode(), $exception);
    }

    private function extractMessageId(array $rawResult): string
    {
        $candidates = [
            $rawResult['MessageId'] ?? null,
            $rawResult['request_id'] ?? null,
            $rawResult['RequestId'] ?? null,
            $rawResult['sid'] ?? null,
            $rawResult['job_id'] ?? null,
            $rawResult['smsMsgId'] ?? null,
            $rawResult['code'] ?? null,
        ];

        if (isset($rawResult['Response']['RequestId'])) {
            $candidates[] = $rawResult['Response']['RequestId'];
        }

        if (isset($rawResult['data']['id'])) {
            $candidates[] = $rawResult['data']['id'];
        }

        foreach ($candidates as $candidate) {
            $candidate = trim((string) $candidate);
            if ($candidate !== '') {
                return $candidate;
            }
        }

        return '';
    }
}
