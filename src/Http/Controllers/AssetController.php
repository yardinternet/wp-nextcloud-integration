<?php

namespace Yard\Nextcloud\Http\Controllers;

use Yard\Nextcloud\Utils\Webdav;

class AssetController {
	public function index(string $attachmentPostId) {

		dd($wpAssetId);

		$asset = Webdav::getInstance()->getAsset('wordpress/Yard-3.jpg');
		return response($asset->body, $asset->statusCode)->header('Content-Type', $asset->getMimeType());
	}
}
