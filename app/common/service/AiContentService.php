<?php

namespace app\common\service;

use RuntimeException;

class AiContentService
{
    private const ACTION_GENERATE = 'generate';
    private const ACTION_CONTINUE = 'continue';
    private const ACTION_POLISH = 'polish';
    private const ACTION_SUMMARY = 'summary';
    private const ACTION_SEO = 'seo';

    private const SUPPORTED_ACTIONS = [
        self::ACTION_GENERATE,
        self::ACTION_CONTINUE,
        self::ACTION_POLISH,
        self::ACTION_SUMMARY,
        self::ACTION_SEO,
    ];

    public function assist(array $payload): array
    {
        $action = strtolower(trim((string) ($payload['action'] ?? '')));
        if (!in_array($action, self::SUPPORTED_ACTIONS, true)) {
            throw new RuntimeException('不支持的 AI 操作类型');
        }

        $config = $this->loadConfig();
        if (!$config['enabled']) {
            throw new RuntimeException('AI 功能未启用，请先配置 AI_ENABLED 或后台配置项');
        }

        if ($config['api_key'] === '') {
            throw new RuntimeException('缺少 AI_API_KEY 配置');
        }

        if ($config['model'] === '') {
            throw new RuntimeException('缺少 AI_MODEL 配置');
        }

        $response = $this->requestChatCompletions(
            $config,
            $this->buildMessages($action, $payload),
            $this->resolveMaxTokens($config, $action)
        );

        $content = $this->extractAssistantContent($response);
        if ($content === '') {
            throw new RuntimeException('AI 未返回有效内容');
        }

        $result = $this->parseResult($action, $content);
        $result['action'] = $action;
        $result['usage'] = is_array($response['usage'] ?? null) ? $response['usage'] : [];

        return $result;
    }

    private function loadConfig(): array
    {
        $enabledValue = $this->readConfigValue('ai_enabled', 'AI_ENABLED', '1');
        $enabled = !in_array(strtolower(trim($enabledValue)), ['0', 'false', 'off', 'no'], true);

        return [
            'enabled' => $enabled,
            'api_key' => trim($this->readConfigValue('ai_api_key', 'AI_API_KEY', '')),
            'base_url' => rtrim(trim($this->readConfigValue('ai_base_url', 'AI_BASE_URL', 'https://api.openai.com/v1')), '/'),
            'model' => trim($this->readConfigValue('ai_model', 'AI_MODEL', 'gpt-4.1-mini')),
            'temperature' => (float) $this->readConfigValue('ai_temperature', 'AI_TEMPERATURE', '0.7'),
            'max_tokens' => max(256, (int) $this->readConfigValue('ai_max_tokens', 'AI_MAX_TOKENS', '4000')),
            'timeout' => max(30, (int) $this->readConfigValue('ai_timeout', 'AI_TIMEOUT', '120')),
            'ssl_verify' => $this->resolveBoolConfig($this->readConfigValue('ai_ssl_verify', 'AI_SSL_VERIFY', '1'), true),
            'ca_cert' => $this->normalizeCaCertPath($this->readConfigValue('ai_ca_cert', 'AI_CA_CERT', '')),
        ];
    }

    private function readConfigValue(string $code, string $envKey, string $default = ''): string
    {
        $configValue = sys_config($code, null);
        if ($configValue !== null) {
            $configValue = trim((string) $configValue);
            if ($configValue !== '') {
                return $configValue;
            }
        }

        return trim((string) env($envKey, $default));
    }

    private function resolveBoolConfig(string $value, bool $default = true): bool
    {
        $value = strtolower(trim($value));
        if ($value === '') {
            return $default;
        }

        return !in_array($value, ['0', 'false', 'off', 'no'], true);
    }

    private function normalizeCaCertPath(string $value): string
    {
        $value = trim($value);
        if ($value === '') {
            return '';
        }

        $value = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $value);

        return is_file($value) ? $value : '';
    }

    private function buildMessages(string $action, array $payload): array
    {
        $systemPrompt = implode("\n", [
            '你是一个资深中文 CMS 内容编辑助手。',
            '你的任务是帮助运营人员生成、续写、润色正文，以及生成摘要和 SEO 文案。',
            '必须严格返回 JSON 字符串，不要使用 Markdown 代码块，不要输出 JSON 之外的解释。',
            '如果需要返回 HTML，只返回适合富文本编辑器直接使用的 HTML 片段，不要包含 html、body 标签。',
        ]);

        $userPrompt = match ($action) {
            self::ACTION_GENERATE => $this->buildGeneratePrompt($payload),
            self::ACTION_CONTINUE => $this->buildContinuePrompt($payload),
            self::ACTION_POLISH => $this->buildPolishPrompt($payload),
            self::ACTION_SUMMARY => $this->buildSummaryPrompt($payload),
            self::ACTION_SEO => $this->buildSeoPrompt($payload),
            default => throw new RuntimeException('不支持的 AI 操作类型'),
        };

        return [
            ['role' => 'system', 'content' => $systemPrompt],
            ['role' => 'user', 'content' => $userPrompt],
        ];
    }

    private function buildGeneratePrompt(array $payload): string
    {
        return implode("\n\n", [
            '请根据以下信息生成一篇适合企业 CMS 发布的中文文章正文。',
            '返回 JSON 格式：{"content_html":"...","summary":"..."}',
            '要求：',
            '1. content_html 为完整正文 HTML 片段，结构清晰，可包含 h2、p、ul、li、strong。',
            '2. summary 为 80-140 字的摘要纯文本。',
            '3. 不要输出占位解释，不要输出 Markdown。',
            $this->buildContextBlock($payload),
        ]);
    }

    private function buildContinuePrompt(array $payload): string
    {
        return implode("\n\n", [
            '请基于已有正文继续写作，保持语气、结构和主题一致。',
            '返回 JSON 格式：{"content_html":"..."}',
            '要求：',
            '1. content_html 只返回新增的续写内容，不要重复已有段落。',
            '2. 使用 HTML 片段返回。',
            $this->buildContextBlock($payload),
        ]);
    }

    private function buildPolishPrompt(array $payload): string
    {
        return implode("\n\n", [
            '请润色已有正文，提升表达、逻辑和可读性，同时保留原有事实与核心观点。',
            '返回 JSON 格式：{"content_html":"...","summary":"..."}',
            '要求：',
            '1. content_html 返回润色后的完整正文 HTML。',
            '2. summary 可选，如有必要返回更新后的摘要纯文本。',
            $this->buildContextBlock($payload),
        ]);
    }

    private function buildSummaryPrompt(array $payload): string
    {
        return implode("\n\n", [
            '请根据标题和正文生成摘要。',
            '返回 JSON 格式：{"summary":"..."}',
            '要求：',
            '1. 摘要为 80-140 字纯文本。',
            '2. 不使用项目符号，不带前缀说明。',
            $this->buildContextBlock($payload),
        ]);
    }

    private function buildSeoPrompt(array $payload): string
    {
        return implode("\n\n", [
            '请根据标题、摘要和正文生成 SEO 文案。',
            '返回 JSON 格式：{"seo_title":"...","seo_keywords":"...","seo_description":"..."}',
            '要求：',
            '1. seo_title 适合作为页面标题，尽量控制在 32 个汉字以内。',
            '2. seo_keywords 使用英文逗号分隔。',
            '3. seo_description 为 70-120 字纯文本。',
            $this->buildContextBlock($payload),
        ]);
    }

    private function buildContextBlock(array $payload): string
    {
        $sections = [
            '标题' => trim((string) ($payload['title'] ?? '')),
            '副标题' => trim((string) ($payload['sub_title'] ?? '')),
            '摘要' => trim((string) ($payload['summary'] ?? '')),
            '正文 HTML' => trim((string) ($payload['content'] ?? '')),
            'SEO 标题' => trim((string) ($payload['seo_title'] ?? '')),
            'SEO 关键词' => trim((string) ($payload['seo_keywords'] ?? '')),
            'SEO 描述' => trim((string) ($payload['seo_description'] ?? '')),
            '补充要求' => trim((string) ($payload['prompt'] ?? '')),
        ];

        $blocks = [];
        foreach ($sections as $label => $value) {
            if ($value === '') {
                continue;
            }

            $blocks[] = $label . "：\n" . $value;
        }

        if (empty($blocks)) {
            $blocks[] = '没有额外上下文，请按通用企业内容写作规范输出。';
        }

        return implode("\n\n", $blocks);
    }

    private function resolveMaxTokens(array $config, string $action): int
    {
        $base = (int) ($config['max_tokens'] ?? 4000);

        return match ($action) {
            self::ACTION_SUMMARY => min($base, 800),
            self::ACTION_SEO => min($base, 1000),
            default => $base,
        };
    }

    private function requestChatCompletions(array $config, array $messages, int $maxTokens): array
    {
        if (!function_exists('curl_init')) {
            throw new RuntimeException('当前 PHP 环境未启用 cURL，无法调用 AI 接口');
        }

        $url = $config['base_url'] . '/chat/completions';
        $payload = [
            'model' => $config['model'],
            'messages' => $messages,
            'temperature' => $config['temperature'],
            'max_tokens' => $maxTokens,
        ];

        $ch = curl_init($url);
        if ($ch === false) {
            throw new RuntimeException('AI 请求初始化失败');
        }

        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => (int) $config['timeout'],
            CURLOPT_CONNECTTIMEOUT => 15,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'Accept: application/json',
                'Authorization: Bearer ' . $config['api_key'],
            ],
            CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ]);

        if (!empty($config['ssl_verify'])) {
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);

            if (!empty($config['ca_cert'])) {
                curl_setopt($ch, CURLOPT_CAINFO, $config['ca_cert']);
            }
        } else {
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
        }

        $raw = curl_exec($ch);
        $errno = curl_errno($ch);
        $error = curl_error($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($errno !== 0) {
            if ($errno === 60) {
                throw new RuntimeException('AI 请求失败：SSL 证书校验失败，请配置 AI_CA_CERT 或 ai_ca_cert 指向有效的 cacert.pem');
            }

            throw new RuntimeException('AI 请求失败：' . $error);
        }

        if (!is_string($raw) || trim($raw) === '') {
            throw new RuntimeException('AI 接口未返回内容');
        }

        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            throw new RuntimeException('AI 接口返回了无法解析的数据');
        }

        if ($httpCode >= 400 || !empty($decoded['error'])) {
            $message = trim((string) ($decoded['error']['message'] ?? $decoded['message'] ?? 'AI 接口请求失败'));
            throw new RuntimeException($message !== '' ? $message : 'AI 接口请求失败');
        }

        return $decoded;
    }

    private function extractAssistantContent(array $response): string
    {
        $content = $response['choices'][0]['message']['content'] ?? '';

        if (is_string($content)) {
            return trim($content);
        }

        if (!is_array($content)) {
            return '';
        }

        $parts = [];
        foreach ($content as $item) {
            if (is_string($item)) {
                $parts[] = $item;
                continue;
            }

            if (!is_array($item)) {
                continue;
            }

            $text = $item['text'] ?? ($item['content'] ?? '');
            if (is_string($text) && trim($text) !== '') {
                $parts[] = $text;
            }
        }

        return trim(implode("\n", $parts));
    }

    private function parseResult(string $action, string $content): array
    {
        $json = $this->extractJson($content);

        return match ($action) {
            self::ACTION_GENERATE,
            self::ACTION_CONTINUE,
            self::ACTION_POLISH => [
                'content_html' => $this->normalizeHtml((string) ($json['content_html'] ?? $json['html'] ?? $content)),
                'summary' => trim((string) ($json['summary'] ?? '')),
            ],
            self::ACTION_SUMMARY => [
                'summary' => trim((string) ($json['summary'] ?? $content)),
            ],
            self::ACTION_SEO => [
                'seo_title' => trim((string) ($json['seo_title'] ?? '')),
                'seo_keywords' => $this->normalizeKeywords($json['seo_keywords'] ?? ''),
                'seo_description' => trim((string) ($json['seo_description'] ?? '')),
            ],
            default => [],
        };
    }

    private function extractJson(string $content): array
    {
        $clean = trim($this->stripCodeFence($content));
        if ($clean === '') {
            return [];
        }

        $decoded = json_decode($clean, true);
        if (is_array($decoded)) {
            return $decoded;
        }

        $start = strpos($clean, '{');
        $end = strrpos($clean, '}');
        if ($start === false || $end === false || $end <= $start) {
            return [];
        }

        $decoded = json_decode(substr($clean, $start, $end - $start + 1), true);

        return is_array($decoded) ? $decoded : [];
    }

    private function stripCodeFence(string $content): string
    {
        $content = preg_replace('/^```(?:json|html|text)?\s*/i', '', trim($content)) ?: trim($content);
        $content = preg_replace('/\s*```$/', '', $content) ?: $content;

        return trim($content);
    }

    private function normalizeHtml(string $content): string
    {
        $content = trim($this->stripCodeFence($content));
        if ($content === '') {
            return '';
        }

        $content = preg_replace('#</?(?:html|body)[^>]*>#i', '', $content) ?: $content;
        $content = trim($content);

        if ($this->looksLikeHtml($content)) {
            return $content;
        }

        return $this->plainTextToHtml($content);
    }

    private function looksLikeHtml(string $content): bool
    {
        return preg_match('/<\s*[a-z][^>]*>/i', $content) === 1;
    }

    private function plainTextToHtml(string $content): string
    {
        $content = trim($content);
        if ($content === '') {
            return '';
        }

        $paragraphs = preg_split("/\r\n|\r|\n{2,}/", $content) ?: [];
        $html = [];

        foreach ($paragraphs as $paragraph) {
            $paragraph = trim($paragraph);
            if ($paragraph === '') {
                continue;
            }

            $safe = nl2br(htmlspecialchars($paragraph, ENT_QUOTES, 'UTF-8'));
            $html[] = '<p>' . $safe . '</p>';
        }

        return implode("\n", $html);
    }

    private function normalizeKeywords(mixed $keywords): string
    {
        if (is_array($keywords)) {
            $keywords = implode(',', array_map(static fn ($item) => trim((string) $item), $keywords));
        }

        $keywords = trim((string) $keywords);
        $keywords = str_replace(['，', '、', ';', '；', '|'], ',', $keywords);
        $items = array_values(array_filter(array_map(static function ($item) {
            return trim((string) $item);
        }, explode(',', $keywords))));

        return implode(',', array_values(array_unique($items)));
    }
}
