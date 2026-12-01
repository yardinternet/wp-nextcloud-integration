<?php

declare(strict_types=1);

namespace Yard\Nextcloud\Traits;

use Yard\Nextcloud\Enums\FileVisibility;

trait Helpers
{
	private function isPostWebDavAttachment(int $postId): bool
	{
		return get_post_meta($postId, config('wp-nextcloud-integration.attachment.metakey_webdav_item_label'), true) === config('wp-nextcloud-integration.attachment.metadata_webdav_item_label');
	}

	// checks if asset is in private dir
	private function isAssetPrivate(int $postId): bool
	{
		$visibility = $this->getFileVisibility($postId);

		if (FileVisibility::UNDEFINED === $visibility || null === $visibility) {
			$visibility = config('wp-nextcloud-integration.nextcloud.visibility.default_visibility');
		}

		return FileVisibility::PRIVATE === $visibility;
	}

	private function getFileVisibility(int $postId): FileVisibility|null
	{
		$visibilityString = get_post_meta($postId, config('wp-nextcloud-integration.attachment.visibility_meta_key_name'), true);

		return FileVisibility::tryFrom($visibilityString);
	}

	/**
	 * @param int $wpAttachmentId ID of Wordpress attachment
	 *
	 * @return int Nextcloud file ID
	 */
	private function getNextcloudFileId(int $wpAttachmentId): int
	{
		return (int) get_post_meta($wpAttachmentId, config('wp-nextcloud-integration.attachment.metakey_nextcloud_file_id'), true);
	}

	private function pathGetFilename(string $path): string
	{
		return $this->pathInformation($path, false)['filename'];
	}

	/**
	 * @param string $path filepath
	 *
	 * @return array<string, string> path information
	 */
	private function pathInformation(string $path, bool $returnBaseDir = true): array
	{
		$explodedUri = explode('/', untrailingslashit($path));
		$result = [
			'filename' => array_pop($explodedUri),
		];

		if (true === $returnBaseDir) {
			$result['basedir'] = implode('/', $explodedUri);
		}

		return $result;
	}
}
