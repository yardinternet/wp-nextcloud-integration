<?php

declare(strict_types=1);

namespace Yard\Nextcloud\Traits;

use Webmozart\Assert\Assert;
use Yard\Logging\Log;
use Yard\Nextcloud\Utils\AttachmentsManager;
use Yard\Nextcloud\Utils\WebdavManager;

trait UploadAttachment
{
	use Helpers;

	public function __construct(
		private WebdavManager $webdavManager,
		private AttachmentsManager $attachmentsManager,
	) {
	}

	private function uploadAttachment(int $attachmentId, bool $keepPostTitle = true): bool
	{
		$attachment = get_post($attachmentId);

		if (null === $attachment) {
			return false;
		}

		$fileData = $this->getFileData($attachmentId);

		if (null === $fileData) {
			return false;
		}

		$uploadPath = $this->webdavManager->upload($fileData['name'], $fileData['data']);

		if (false === $uploadPath) {
			return false;
		}

		$areFilesDeleted = $this->deleteFiles($fileData['paths']);

		if (false === $areFilesDeleted) {
			return false;
		}

		Assert::string($uploadPath);

		// request uploaded file and get Nextcloud information
		$nextcloudAsset = $this->webdavManager->getFileInformation($uploadPath);

		if (null === $nextcloudAsset) {
			return false;
		}

		// Update post
		$this->attachmentsManager->updateVirtualWebDavAttachment($nextcloudAsset, $attachmentId, $keepPostTitle);

		return true;
	}

	/**
	 * Get file paths and data
	 *
	 * @param int $attachmentId attachment ID
	 *
	 * @return array<string, mixed>|null list of files linked to attachment
	 */
	private function getFileData(int $attachmentId): array|null
	{
		$attachmentMeta = get_post_meta($attachmentId, '_wp_attachment_metadata', true);
		$filePath = get_post_meta($attachmentId, '_wp_attached_file', true);

		if (false === $filePath || false === $attachmentMeta) {
			return null;
		}

		$pathInformation = $this->pathInformation($filePath);
		$basePath = wp_get_upload_dir()['basedir'] . '/' . $pathInformation['basedir'];

		$files = [
			$pathInformation['filename'] ?? '',
		];

		$sizes = $attachmentMeta['sizes'] ?? [];

		foreach ($sizes as $value) {
			$files[] = $value['file'];
		}

		// add absolute path
		foreach ($files as $key => $file) {
			$files[$key] = $basePath . '/' . $file;
		}

		try {
			$fileContent = file_get_contents($files[0]);
		} catch (\Exception $e) {
			Log::error($e->getMessage());

			return null;
		}

		if (false === $fileContent) {
			return null;
		}

		return [
			'paths' => $files,
			'name' => $pathInformation['filename'],
			'data' => $fileContent, // first entry is the original file
		];
	}

	/**
	 * @param string[] $files list of file paths
	 *
	 * @return bool if delete files is successful
	 */
	private function deleteFiles(array $files): bool
	{
		foreach ($files as $file) {
			$success = wp_delete_file($file);

			if (false === $success) {
				return false;
			}
		}

		return true;
	}
}
