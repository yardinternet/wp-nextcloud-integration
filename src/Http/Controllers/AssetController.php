<?php

declare(strict_types=1);

namespace Yard\Nextcloud\Http\Controllers;

use Illuminate\Http\Response;
use Yard\Nextcloud\Data\FileData;
use Yard\Nextcloud\Utils\Attachments;
use Yard\Nextcloud\Utils\Webdav;

class AssetController
{
	public function asset(string $attachmentPostId): Response
	{
		if ($this->checkAsset($attachmentPostId)) {
			return response(null, 404);
		}

		$filePath = Webdav::getInstance()->getAbsoluteAssetPathFromFileId($attachmentPostId);

		if ('' === $filePath) {
			return response(null, 404);
		}

		return $this->returnFile(Webdav::getInstance()->getAsset($filePath, true));
	}

	public function preview(string $attachmentPostId, int $height, int $width): Response
	{
		// if previews are disabled, handle request as normal
		if (! config('wp-nextcloud-intergration.attachment.preview.enabled', true)) {
			return $this->asset($attachmentPostId);
		}

		if ($this->checkAsset($attachmentPostId)) {
			return response(null, 404);
		}

		return $this->returnFile(Webdav::getInstance()->getPreview($attachmentPostId, $height, $width));
	}

	// checks if attachment exists in WP
	private function checkAsset(string $attachmentPostId): bool
	{
		$wpAttachment = Attachments::getInstance()->getAttachmentByFileId($attachmentPostId);

		return null == $wpAttachment;
	}

	private function returnFile(FileData $asset): Response
	{
		if ($asset->statusCode !== 200) {
			return response(null, $asset->statusCode);
		}

		return response($asset->body, $asset->statusCode)->header('Content-Type', $asset->getMimeType());
	}
}
