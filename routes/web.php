<?php

declare(strict_types=1);

use Yard\Nextcloud\Http\Middleware\CacheFileResponseMiddleware;

Route::get(config('wp-nextcloud-intergration.asset_url') . '/{attachmentPostId}', [\Yard\Nextcloud\Http\Controllers\AssetController::class, 'index'])->name('asset')->middleware(CacheFileResponseMiddleware::class);
