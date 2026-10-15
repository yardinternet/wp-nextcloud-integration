<?php

declare(strict_types=1);

namespace Yard\Nextcloud\Http\Controllers;

use Illuminate\Http\Response;
use Yard\Nextcloud\Utils\Attachments;
use Yard\Nextcloud\Utils\Webdav;

class AssetController
{
	public function index(string $attachmentPostId): Response
	{
		$wpAttachment = Attachments::getInstance()->getAttachmentByFileId($attachmentPostId);

		// Check if attachment exists in WP.
		if (null == $wpAttachment) {
			return response(null, 404);
		}

		$filePath = Webdav::getInstance()->getAbsoluteAssetPathFromFileId($attachmentPostId);

		if ('' === $filePath) {
			return response(null, 404);
		}

		$asset = Webdav::getInstance()->getAsset($filePath, true);

		if ($asset->statusCode !== 200) {
			return response(null, $asset->statusCode);
		}

		return response($asset->body, $asset->statusCode)->header('Content-Type', $asset->getMimeType());
	}
}
