<?php

namespace Yard\Nextcloud\Http\Controllers;

use Yard\Nextcloud\Utils\Webdav;

class AssetController {
	public function index(string $attachmentPostId) {
		$filePath = Webdav::getInstance()->getAbsoluteAssetPathFromFileId($attachmentPostId);
		$asset = Webdav::getInstance()->getAsset($filePath, true);

		return response($asset->body, $asset->statusCode)->header('Content-Type', $asset->getMimeType());
	}
}
