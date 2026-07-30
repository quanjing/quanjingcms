<?php

use think\facade\Route;

Route::get(':path', 'Index/channel')
    ->pattern(['path' => '(?!index(?:/|$))(?!article(?:/|$))(?!channel(?:/|$))(?!comment(?:/|$))(?!site(?:/|$))(?!template(?:/|$))[A-Za-z0-9_\\-\\/]+'])
    ->completeMatch(false);
