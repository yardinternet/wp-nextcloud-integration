<?php

declare(strict_types=1);

use Yard\Nextcloud\Http\Middleware\CacheFileResponseMiddleware;

Route::get(config('wp-nextcloud-intergration.asset_url') . '/{attachmentPostId}', [\Yard\Nextcloud\Http\Controllers\AssetController::class, 'asset'])->name('asset')->middleware(CacheFileResponseMiddleware::class);
Route::get(config('wp-nextcloud-intergration.asset_url') . '/{attachmentPostId}/preview/{height}/{width}', [\Yard\Nextcloud\Http\Controllers\AssetController::class, 'preview'])->name('preview')->middleware(CacheFileResponseMiddleware::class);
