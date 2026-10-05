<?php

declare(strict_types=1);

Route::get(config('wp-nextcloud-intergration.asset_url') . '/{attachmentPostId}', [\Yard\Nextcloud\Http\Controllers\AssetController::class, 'index'])->name('asset');
