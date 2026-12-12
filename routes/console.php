<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('serve:all {--port=8000 : Cổng lắng nghe (mặc định 8000)}', function () {
    $port = $this->option('port') ?: 8000;
    $this->info("Đang khởi chạy Server lắng nghe trên IP 0.0.0.0:{$port} (Hỗ trợ truy cập mạng LAN & Ngrok đa thiết bị)...");
    $this->call('serve', [
        '--host' => '0.0.0.0',
        '--port' => $port,
    ]);
})->purpose('Khởi chạy server lắng nghe trên tất cả interface (0.0.0.0) cho kết nối đa thiết bị & Ngrok');
