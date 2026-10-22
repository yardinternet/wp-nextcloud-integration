<?php

declare(strict_types=1);

use Yard\Nextcloud\Http\Middleware\AssetChecksMiddleware;
use Yard\Nextcloud\Http\Middleware\CacheFileResponseMiddleware;

Route::middleware([
	AssetChecksMiddleware::class,
	CacheFileResponseMiddleware::class,
])->group(function () {
	Route::get(config('wp-nextcloud-integration.asset_url') . '/{attachmentPostId}', [\Yard\Nextcloud\Http\Controllers\AssetController::class, 'asset'])
		->name('asset');

	Route::get(config('wp-nextcloud-integration.asset_url') . '/preview/{height}/{width}/{attachmentPostId}', [\Yard\Nextcloud\Http\Controllers\AssetController::class, 'preview'])
		->name('preview');
});
