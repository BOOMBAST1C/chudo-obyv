<?php

use Illuminate\Support\Facades\Route;

// Vue SPA: только одна Blade-обёртка для подключения Vite, все экраны — в Vue.
Route::get('/', fn () => view('app'));
Route::get('/{path}', fn () => view('app'))->where('path', '^(?!api/).*$');
