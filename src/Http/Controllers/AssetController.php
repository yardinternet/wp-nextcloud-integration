<?php

declare(strict_types=1);

namespace Yard\Nextcloud\Http\Controllers;

use Illuminate\Http\Response;
use Yard\Nextcloud\Data\FileData;
use Yard\Nextcloud\Utils\Webdav;

class AssetController
{
	public function __construct(
		private Webdav $webdav,
	) {
	}

	public function asset(string $attachmentPostId): Response
	{
		$filePath = $this->webdav->getAbsoluteAssetPathFromFileId($attachmentPostId);

		if ('' === $filePath) {
			return response(null, 404);
		}

		return $this->returnFile($this->webdav->getAsset($filePath, true));
	}

	public function preview(int $height, int $width, string $attachmentPostId): Response
	{
		// if previews are disabled, handle request as normal
		if (! config('wp-nextcloud-integration.attachment.preview.enabled', true)) {
			return $this->asset($attachmentPostId);
		}

		return $this->returnFile($this->webdav->getPreview($attachmentPostId, $height, $width));
	}

	private function returnFile(FileData $asset): Response
	{
		if (200 !== $asset->statusCode) {
			return response(null, $asset->statusCode);
		}

		return response($asset->body, $asset->statusCode)->header('Content-Type', $asset->getMimeType());
	}
}
