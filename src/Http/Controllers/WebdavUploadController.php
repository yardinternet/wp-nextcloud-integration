<?php

declare(strict_types=1);

namespace Yard\Nextcloud\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Webmozart\Assert\Assert;
use Yard\Logging\Log;
use Yard\Nextcloud\Enums\NonceActionLabels;
use Yard\Nextcloud\Traits\Helpers;
use Yard\Nextcloud\Utils\AttachmentsManager;
use Yard\Nextcloud\Utils\WebdavManager;

class WebdavUploadController
{
	use Helpers;

	public function __construct(
		private WebdavManager $webdavManager,
		private AttachmentsManager $attachmentsManager,
	) {
	}

	/**
	 * Uploads existing asset to Nextcloud
	 *
	 * @param int $attachmentId WordPress attachment ID
	 */
	public function upload(Request $request, int $attachmentId): RedirectResponse|Response
	{
		$nonce = $request->query->getString('_wpnonce');

		// If Nonce was mode made between 0-12 hours ago do not allow request
		if (false === current_user_can('upload_files') || 1 !== wp_verify_nonce($nonce, NonceActionLabels::UPLOAD_TO_NEXTCLOUD->value)) {
			return response(null, 403);
		}

		$attachment = get_post($attachmentId);

		if (null === $attachment) {
			return response(null, 404);
		}

		$fileData = $this->getFiles($attachmentId);

		if (null === $fileData) {
			return response(__('Something went wrong retrieving information about the file', 'wp-nextcloud-integration'), 500);
		}

		$uploadPath = $this->webdavManager->upload($fileData['name'], $fileData['data']);

		if (false === $uploadPath) {
			return response(__('Something went wrong uploading the file to WebDav', 'wp-nextcloud-integration'), 500);
		}

		$areFilesDeleted = $this->deleteFiles($fileData['paths']);

		if (false === $areFilesDeleted) {
			return response(__('Something went wrong deleting old local files', 'wp-nextcloud-integration'), 500);
		}

		Assert::string($uploadPath);

		// request uploaded file and get Nextcloud information
		$nextcloudAsset = $this->webdavManager->getFileInformation($uploadPath);

		if (null === $nextcloudAsset) {
			return response(__('Something went wrong getting information about the file', 'wp-nextcloud-integration'), 500);
		}

		// Update post
		$this->attachmentsManager->updateVirtualWebDavAttachment($nextcloudAsset, $attachmentId);

		return response()->redirectTo(wp_get_referer() ?: get_admin_url(null, 'upload.php'));
	}

	/**
	 * Get file paths and data
	 *
	 * @param int $attachmentId attachment ID
	 *
	 * @return array<string, mixed>|null list of files linked to attachment
	 */
	private function getFiles(int $attachmentId): array|null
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
