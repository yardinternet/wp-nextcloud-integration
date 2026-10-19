<?php

declare(strict_types=1);

namespace Yard\Nextcloud\Http\Controllers;

use Illuminate\Http\Response;
use Yard\Nextcloud\Data\FileData;
use Yard\Nextcloud\Utils\Attachments;
use Yard\Nextcloud\Utils\Webdav;

class AssetController
{
	public function __construct(
		private Attachments $attachments,
		private Webdav $webdav,
	) {
	}

	public function asset(string $attachmentPostId): Response
	{
		if (false === $this->doesAssetExist($attachmentPostId)) {
			return response(null, 404);
		}

		$filePath = $this->webdav->getAbsoluteAssetPathFromFileId($attachmentPostId);

		if ('' === $filePath) {
			return response(null, 404);
		}

		return $this->returnFile($this->webdav->getAsset($filePath, true));
	}

	public function preview(string $attachmentPostId, int $height, int $width): Response
	{
		// if previews are disabled, handle request as normal
		if (! config('wp-nextcloud-integration.attachment.preview.enabled', true)) {
			return $this->asset($attachmentPostId);
		}

		if (false === $this->doesAssetExist($attachmentPostId)) {
			return response(null, 404);
		}

		return $this->returnFile($this->webdav->getPreview($attachmentPostId, $height, $width));
	}

	// checks if attachment exists in WP
	private function doesAssetExist(string $attachmentPostId): bool
	{
		$wpAttachment = $this->attachments->getAttachmentByFileId($attachmentPostId);

		return null !== $wpAttachment;
	}

	private function returnFile(FileData $asset): Response
	{
		if (200 !== $asset->statusCode) {
			return response(null, $asset->statusCode);
		}

		return response($asset->body, $asset->statusCode)->header('Content-Type', $asset->getMimeType());
	}
}
