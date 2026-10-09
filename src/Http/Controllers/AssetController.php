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

		// check if attachment exists in WP
		if (null == $wpAttachment) {
			return response(null, 404);
		}

		$filePath = Webdav::getInstance()->getAbsoluteAssetPathFromFileId($attachmentPostId);

		if ('' === $filePath) {
			return response(null, 404);
		}

		$asset = Webdav::getInstance()->getAsset($filePath, true);

		return response($asset->body, $asset->statusCode)->header('Content-Type', $asset->getMimeType());
	}
}
