<?php

return [
    // 可通过 .env 的 LICENSE_PUBLIC_KEY 配置 PEM 格式公钥。
    'public_key' => trim((string) env('LICENSE_PUBLIC_KEY', '')),

    // 也可以通过文件路径配置公钥，优先级高于 public_key。
    'public_key_path' => trim((string) env('LICENSE_PUBLIC_KEY_PATH', 'config/license_public.pem')),

    // 系统设置中保存授权码的配置项编码。
    'config_code' => 'system_license_code',
];
