<?php

namespace app\common\service;

use RuntimeException;

class SmtpMailService
{
    private string $host;
    private int $port;
    private string $encryption;
    private string $username;
    private string $password;
    private string $fromName;
    private string $fromEmail;
    private string $replyTo;
    private int $timeout = 15;

    /** @var resource|null */
    private $socket = null;

    public function __construct()
    {
        $this->host = trim((string) sys_config('smtp_host', ''));
        $this->port = (int) sys_config('smtp_port', 25);
        $this->encryption = strtolower(trim((string) sys_config('smtp_encryption', 'none')));
        $this->username = trim((string) sys_config('smtp_username', ''));
        $this->password = (string) sys_config('smtp_password', '');
        $this->fromName = trim((string) sys_config('smtp_from_name', ''));
        $this->fromEmail = trim((string) sys_config('smtp_from_email', ''));
        $this->replyTo = trim((string) sys_config('smtp_reply_to', ''));
    }

    public function send(string $toEmail, string $subject, string $htmlContent, string $textContent = ''): void
    {
        $toEmail = trim($toEmail);
        if (!filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('收件邮箱格式不正确');
        }

        $this->validateConfig();
        $textContent = trim($textContent) === '' ? strip_tags($htmlContent) : $textContent;
        $boundary = '=_QJCMS_' . md5(uniqid((string) mt_rand(), true));
        $message = $this->buildMessage($toEmail, $subject, $htmlContent, $textContent, $boundary);

        $this->connect();

        try {
            $this->expect([220]);
            $this->command('EHLO localhost', [250]);

            if ($this->encryption === 'tls') {
                $this->command('STARTTLS', [220]);
                if (!stream_socket_enable_crypto($this->socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                    throw new RuntimeException('SMTP TLS 握手失败');
                }

                $this->command('EHLO localhost', [250]);
            }

            $this->command('AUTH LOGIN', [334]);
            $this->command(base64_encode($this->username), [334]);
            $this->command(base64_encode($this->password), [235]);
            $this->command('MAIL FROM:<' . $this->fromEmail . '>', [250]);
            $this->command('RCPT TO:<' . $toEmail . '>', [250, 251]);
            $this->command('DATA', [354]);
            $this->write($message . "\r\n.");
            $this->expect([250]);
            $this->command('QUIT', [221]);
        } finally {
            $this->disconnect();
        }
    }

    private function validateConfig(): void
    {
        if ($this->host === '') {
            throw new RuntimeException('SMTP 服务器未配置');
        }

        if ($this->port <= 0) {
            throw new RuntimeException('SMTP 端口配置错误');
        }

        if ($this->username === '') {
            throw new RuntimeException('SMTP 账号未配置');
        }

        if ($this->password === '') {
            throw new RuntimeException('SMTP 密码未配置');
        }

        if (!filter_var($this->fromEmail, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('发件人邮箱未配置或格式不正确');
        }

        if (!in_array($this->encryption, ['none', 'ssl', 'tls'], true)) {
            throw new RuntimeException('SMTP 加密方式配置错误');
        }
    }

    private function connect(): void
    {
        $scheme = $this->encryption === 'ssl' ? 'ssl://' : '';
        $remote = $scheme . $this->host . ':' . $this->port;
        $socket = @stream_socket_client($remote, $errno, $errstr, $this->timeout, STREAM_CLIENT_CONNECT);
        if (!is_resource($socket)) {
            throw new RuntimeException('SMTP 连接失败：' . $errstr . '(' . $errno . ')');
        }

        stream_set_timeout($socket, $this->timeout);
        $this->socket = $socket;
    }

    private function disconnect(): void
    {
        if (is_resource($this->socket)) {
            fclose($this->socket);
        }

        $this->socket = null;
    }

    private function command(string $command, array $expectCodes): void
    {
        $this->write($command);
        $this->expect($expectCodes);
    }

    private function write(string $command): void
    {
        if (!is_resource($this->socket)) {
            throw new RuntimeException('SMTP 连接不可用');
        }

        fwrite($this->socket, $command . "\r\n");
    }

    private function expect(array $expectCodes): string
    {
        if (!is_resource($this->socket)) {
            throw new RuntimeException('SMTP 连接不可用');
        }

        $response = '';
        while (($line = fgets($this->socket, 515)) !== false) {
            $response .= $line;
            if (strlen($line) < 4 || $line[3] !== '-') {
                break;
            }
        }

        if ($response === '') {
            throw new RuntimeException('SMTP 服务端无响应');
        }

        $code = (int) substr($response, 0, 3);
        if (!in_array($code, $expectCodes, true)) {
            throw new RuntimeException('SMTP 响应异常：' . trim($response));
        }

        return $response;
    }

    private function buildMessage(string $toEmail, string $subject, string $htmlContent, string $textContent, string $boundary): string
    {
        $fromName = $this->fromName === '' ? $this->fromEmail : $this->fromName;
        $replyTo = filter_var($this->replyTo, FILTER_VALIDATE_EMAIL) ? $this->replyTo : $this->fromEmail;

        $headers = [
            'Date: ' . date('r'),
            'From: ' . $this->formatAddress($fromName, $this->fromEmail),
            'To: ' . $this->formatAddress('', $toEmail),
            'Reply-To: ' . $this->formatAddress('', $replyTo),
            'Subject: ' . $this->encodeHeader($subject),
            'MIME-Version: 1.0',
            'Content-Type: multipart/alternative; boundary="' . $boundary . '"',
        ];

        $body = [
            '--' . $boundary,
            'Content-Type: text/plain; charset=UTF-8',
            'Content-Transfer-Encoding: base64',
            '',
            chunk_split(base64_encode($textContent)),
            '--' . $boundary,
            'Content-Type: text/html; charset=UTF-8',
            'Content-Transfer-Encoding: base64',
            '',
            chunk_split(base64_encode($htmlContent)),
            '--' . $boundary . '--',
        ];

        return implode("\r\n", array_merge($headers, [''], $body));
    }

    private function formatAddress(string $name, string $email): string
    {
        $name = trim($name);
        if ($name === '') {
            return '<' . $email . '>';
        }

        return $this->encodeHeader($name) . ' <' . $email . '>';
    }

    private function encodeHeader(string $value): string
    {
        return '=?UTF-8?B?' . base64_encode($value) . '?=';
    }
}
