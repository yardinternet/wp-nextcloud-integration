<?php

declare(strict_types=1);

use Yard\Nextcloud\Http\Middleware\AssetChecksMiddleware;
use Yard\Nextcloud\Http\Middleware\CacheFileResponseMiddleware;

Route::middleware([
	AssetChecksMiddleware::class,
	CacheFileResponseMiddleware::class,
])->group(function () {
	Route::get(trailingslashit(config('wp-nextcloud-integration.api_base_url')) . trailingslashit(config('wp-nextcloud-integration.asset_url')) . '{nextcloudFileId}', [\Yard\Nextcloud\Http\Controllers\AssetController::class, 'asset'])
		->name('asset');

	Route::get(trailingslashit(config('wp-nextcloud-integration.api_base_url')) . trailingslashit(config('wp-nextcloud-integration.asset_url')) . '/preview/{height}/{width}/{nextcloudFileId}', [\Yard\Nextcloud\Http\Controllers\AssetController::class, 'preview'])
		->name('preview');
});

Route::get(trailingslashit(config('wp-nextcloud-integration.api_base_url')) . 'upload-attachment/{attachmentId}', [\Yard\Nextcloud\Http\Controllers\WebdavUploadController::class, 'upload'])
	->name('upload_to_nextcloud');
