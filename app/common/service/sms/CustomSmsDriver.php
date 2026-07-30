<?php

namespace app\common\service\sms;

use GuzzleHttp\Client;
use RuntimeException;

class CustomSmsDriver implements SmsDriverInterface
{
    public function send(array $message, array $config = []): array
    {
        $customConfig = is_array($config['custom'] ?? null) ? $config['custom'] : [];
        $endpoint = trim((string) ($customConfig['endpoint'] ?? ''));
        if ($endpoint === '') {
            throw new RuntimeException('自定义短信网关地址不能为空');
        }

        $bodyTemplate = (string) ($customConfig['body_template'] ?? '');
        if (trim($bodyTemplate) === '') {
            throw new RuntimeException('自定义短信请求体模板不能为空');
        }

        $headers = $this->parseHeaders((string) ($customConfig['headers'] ?? ''));
        $method = strtoupper(trim((string) ($customConfig['method'] ?? 'POST'))) ?: 'POST';
        $body = $this->renderBody($bodyTemplate, $message);

        $response = (new Client([
            'timeout' => 10,
            'http_errors' => false,
        ]))->request($method, $endpoint, [
            'headers' => $headers,
            'body' => $body,
        ]);

        $statusCode = $response->getStatusCode();
        $rawBody = (string) $response->getBody();
        $decoded = json_decode($rawBody, true);
        $successPath = trim((string) ($customConfig['success_path'] ?? ''));
        $successValue = (string) ($customConfig['success_value'] ?? '');

        if ($statusCode < 200 || $statusCode >= 300) {
            throw new RuntimeException('自定义短信网关请求失败，HTTP 状态码：' . $statusCode);
        }

        if ($successPath !== '') {
            $actual = $this->dotValue($decoded, $successPath);
            if ($successValue === '') {
                if (empty($actual)) {
                    throw new RuntimeException('自定义短信网关返回失败，请检查成功判定字段配置');
                }
            } elseif ((string) $actual !== $successValue) {
                throw new RuntimeException('自定义短信网关返回失败：' . $rawBody);
            }
        }

        $messageId = '';
        $messageIdPath = trim((string) ($customConfig['message_id_path'] ?? ''));
        if ($messageIdPath !== '') {
            $messageId = (string) $this->dotValue($decoded, $messageIdPath);
        }

        return [
            'provider' => 'custom',
            'message_id' => $messageId,
            'status_code' => $statusCode,
            'raw' => [
                'body' => $rawBody,
            ],
        ];
    }

    private function parseHeaders(string $headers): array
    {
        $headers = trim($headers);
        if ($headers === '') {
            return [
                'Content-Type' => 'application/json',
            ];
        }

        $decoded = json_decode($headers, true);
        if (is_array($decoded)) {
            $normalized = [];
            foreach ($decoded as $key => $value) {
                $normalized[(string) $key] = is_scalar($value) ? (string) $value : json_encode($value, JSON_UNESCAPED_UNICODE);
            }

            return $normalized;
        }

        $result = [];
        $lines = preg_split('/\r\n|\r|\n/', $headers) ?: [];
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || !str_contains($line, ':')) {
                continue;
            }

            [$name, $value] = explode(':', $line, 2);
            $result[trim($name)] = trim($value);
        }

        return $result;
    }

    private function renderBody(string $template, array $message): string
    {
        $params = is_array($message['template_params'] ?? null) ? $message['template_params'] : [];
        $replacements = [
            '${mobile}' => (string) ($message['mobile'] ?? ''),
            '${scene}' => (string) ($message['scene'] ?? ''),
            '${sign_name}' => (string) ($message['sign_name'] ?? ''),
            '${template_code}' => (string) ($message['template_code'] ?? ''),
            '${content}' => (string) ($message['content'] ?? ''),
            '${json_params}' => json_encode($params, JSON_UNESCAPED_UNICODE),
        ];

        foreach ($params as $key => $value) {
            if (is_array($value) || is_object($value)) {
                continue;
            }

            $replacements['${' . $key . '}'] = (string) $value;
        }

        return strtr($template, $replacements);
    }

    private function dotValue(mixed $data, string $path): mixed
    {
        if (!is_array($data)) {
            return null;
        }

        $segments = array_values(array_filter(explode('.', $path), static fn (string $item): bool => $item !== ''));
        $current = $data;
        foreach ($segments as $segment) {
            if (!is_array($current) || !array_key_exists($segment, $current)) {
                return null;
            }

            $current = $current[$segment];
        }

        return $current;
    }
}
