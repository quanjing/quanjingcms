<?php

use app\news\model\NewsChannel;
use think\facade\Route;

Route::get(':path', '\app\news\controller\Index@channel')
    ->pattern(['path' => '[A-Za-z0-9_\-\/\.]+'])
    ->match(static function ($route, $request): bool {
        $path = trim((string) $request->pathinfo(), '/');
        if ($path === '') {
            return false;
        }

        $firstSegment = explode('/', $path, 2)[0] ?? '';
        if ($firstSegment !== '' && is_dir(app()->getAppPath() . $firstSegment)) {
            return false;
        }

        $normalizedPath = '/' . trim((string) (preg_replace('/\.html$/i', '', $path) ?? $path), '/');

        return NewsChannel::notDeleted()
            ->where('status', 0)
            ->where('is_show', 1)
            ->where('path', $normalizedPath)
            ->count() > 0;
    });
