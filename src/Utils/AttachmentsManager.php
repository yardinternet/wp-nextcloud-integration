<?php

declare(strict_types=1);

namespace Yard\Nextcloud\Utils;

use Illuminate\Container\Attributes\Singleton;
use Webmozart\Assert\Assert;
use Yard\Nextcloud\Data\WebDavFileData;
use Yard\Nextcloud\Enums\AttachmentStatuses;
use Yard\Nextcloud\Enums\FileVisibility;
use Yard\Nextcloud\Traits\Helpers;

#[Singleton]
class AttachmentsManager
{
	use Helpers;

	private int $nextcloudBotUserId;
	private string $nextcloudBotUsername;

	public function __construct()
	{
		$this->nextcloudBotUsername = config('wp-nextcloud-integration.wordpress.nextcloud_bot_username');

		// create bot user, this account 'owns' all images synced using WebDav
		$this->createNextcloudBotUser();
	}

	private function createNextcloudBotUser(): void
	{
		$this->nextcloudBotUserId = username_exists($this->nextcloudBotUsername) ?: -1;

		if (0 <= $this->nextcloudBotUserId) {
			return;
		}

		$createUserRes = wp_create_user($this->nextcloudBotUsername, wp_generate_password(32));
		Assert::integer($createUserRes);
		$this->nextcloudBotUserId = $createUserRes;
	}

	/**
	 * @param WebDavFileData $file file to
	 *
	 * @return int|null Attachment ID or null if failed to make an attechment
	 */
	public function createVirtualWebDavAttachment(WebDavFileData $file): int|null
	{
		return $this->createOrUpdateVirtualWebDavAttachment($file, wp_insert_post(...));
	}

	/**
	 * @param WebDavFileData $file file to
	 * @param int $postId post ID if provided, post will be updated
	 *
	 * @return int|null Attachment ID or null if failed to make an attechment
	 */
	public function updateVirtualWebDavAttachment(WebDavFileData $file, int $postId, bool $keepPostTitle = true): int|null
	{
		return $this->createOrUpdateVirtualWebDavAttachment($file, wp_update_post(...), $postId, $keepPostTitle);
	}

	/**
	 * @param WebDavFileData $file file to
	 * @param int $postId post ID if provided, post will be updated
	 * @param callable $postInsertFunction wp insert function wp_update_post or wp_insert_post
	 *
	 * @return int|null Attachment ID or null if failed to make an attechment
	 */
	private function createOrUpdateVirtualWebDavAttachment(WebDavFileData $file, callable $postInsertFunction, int $postId = 0, bool $excludePostTitle = false): int|null
	{
		$attachmentData = $this->getAttachmentInsertData($file);

		if (false === $excludePostTitle) {
			$attachmentData['post_title'] = $this->getFileRelativeBasePath($file);
		}

		$postId = $postInsertFunction(array_merge($attachmentData, [
			'post_type' => 'attachment',
			'post_status' => 'inherit',
			'ID' => $postId,
		]), true);

		if (false === is_int($postId)) {
			return null;
		}

		// Webdav attachment label
		$metaFieldWebDavLabel = update_post_meta($postId, config('wp-nextcloud-integration.attachment.metakey_webdav_item_label'), config('wp-nextcloud-integration.attachment.metadata_webdav_item_label'));

		$nextcloudFilePath = $this->getAttachedFilePathFromFile($file);
		$metaFieldFileName = $this->setAttachedFileMetadata($postId, $nextcloudFilePath);

		// Add hash to early determine if data has changed
		$metaFieldHashCreateResult = $this->setHashMetadata($postId, $this->getAttachmentHash($file->id, $nextcloudFilePath, get_date_from_gmt($file->lastModified->format('Y-m-d H:i:s')), $file->visibility->value));

		// Nextcloud file ID
		$metaFieldNextcloudFileId = update_post_meta($postId, config('wp-nextcloud-integration.attachment.metakey_nextcloud_file_id'), $file->id);

		// Set status of post
		$metaFieldStatus = $this->setAttachmentStatus($postId, AttachmentStatuses::ACTIVE);

		// Set visibility
		$visibility = $this->setVisibility($postId, $file->visibility);

		$sizes = $this->setVirtualWebDavAttachmentPreviewMeta($file, $postId);

		if (false === $visibility || false === $metaFieldStatus || false === $metaFieldNextcloudFileId || false === $metaFieldFileName || false === $metaFieldHashCreateResult || false === $metaFieldWebDavLabel || false === $sizes) {
			return null;
		}

		return $postId;
	}

	public function setAttachmentStatus(int $postId, AttachmentStatuses $status): int|bool
	{
		return update_post_meta($postId, config('wp-nextcloud-integration.attachment.metakey_attachment_status'), $status->value);
	}

	public function setVisibility(int $postId, FileVisibility $visibility): int|bool
	{
		return update_post_meta($postId, config('wp-nextcloud-integration.attachment.visibility_meta_key_name'), $visibility->value);
	}

	public function setHashMetadata(int $postId, string $hash): int|bool
	{
		return update_post_meta($postId, config('wp-nextcloud-integration.attachment.hash_meta_key_name'), $hash);
	}

	public function setAttachedFileMetadata(int $postId, string $path): int|bool
	{
		// add metadata_webdav_item_label, this to clearly label that the 'attached_file' in question is not a 'real' file on this server
		return update_post_meta($postId, '_wp_attached_file',  $path);
	}

	public function getAttachedFilePathFromFile(WebDavFileData $file): string
	{
		return config('wp-nextcloud-integration.attachment.metadata_webdav_item_label') . '/' . $this->getFileRelativeBasePath($file);
	}

	/**
	 * Sets thumbnail metadata for Attachment.
	 */
	private function setVirtualWebDavAttachmentPreviewMeta(WebDavFileData $file, int $postId): bool
	{
		if (false === function_exists('wp_get_missing_image_subsizes')) {
			require_once ABSPATH . 'wp-admin/includes/image.php';
		}

		$postMeta = get_post_meta($postId, '_wp_attachment_metadata')[0] ?? [];

		// Sometimes the original_image isset by Wordpress, for instance for asset that where uploaded in WP first and then moved to Nextcloud.
		if (true === isset($postMeta['original_image'])) {
			// unset original_image the wp_get_missing_image_subsizes wants to request file if this field is set
			$postMeta['original_image'] = '';

			update_post_meta($postId, '_wp_attachment_metadata', $postMeta);
		}

		$missingMetaSizes = \wp_get_missing_image_subsizes($postId);

		// if array empty the sizes are already set
		if ([] === $missingMetaSizes) {
			return true;
		}

		// get configured sizes, and merge with base attributes
		$sizes = collect($missingMetaSizes)->map(function (array $size) use ($file) {
			$size['file'] = "preview/{$size['height']}/{$size['width']}/{$file->id}";

			return $size;
		});

		$metaFieldFileCreateResult = update_post_meta($postId, '_wp_attachment_metadata', [
			'sizes' => $sizes->toArray(),
		]);

		return false !== $metaFieldFileCreateResult;
	}

	/**
	 * @param WebDavFileData $file the file
	 *
	 * @return array<string, mixed> array data to create WP attachment
	 */
	private function getAttachmentInsertData(WebDavFileData $file): array
	{
		return [
			'post_author' => $this->nextcloudBotUserId,
			'guid' => route('asset', $file->id),
			'post_mime_type' => $file->mimeType,
			'post_name' => $file->id,
			'post_date' => get_date_from_gmt($file->lastModified->format('Y-m-d H:i:s')),
			'post_date_gmt' => $file->lastModified->format('Y-m-d H:i:s'),
		];
	}

	private function getFileRelativeBasePath(WebDavFileData $file): string
	{
		return trailingslashit($file->getParentDir()) . $file->getFileName();
	}

	/**
	 * @param int $nextcloudFileId ID of file in Nextcloud
	 * @param string $nextcloudFilePath path in Nextcloud, must be in same, format, as _wp_attached_file value
	 * @param string $lastModifiedDate make sure this date is in the same format as 'post_date' in the WP post
	 *
	 * @return string the hash
	 */
	public function getAttachmentHash(int $nextcloudFileId, string $nextcloudFilePath = '', string $lastModifiedDate = '', string $visibility = ''): string
	{
		return hash('crc32', json_encode([
			$nextcloudFileId,
			$nextcloudFilePath,
			$lastModifiedDate,
			$visibility,
		]) ?: '');
	}

	// Checks whatever the given hash is the same as the stored hash
	public function isHashValid(\WP_Post $post, string $hash): bool
	{
		return get_post_meta($post->ID, config('wp-nextcloud-integration.attachment.hash_meta_key_name'), true) === $hash;
	}

	/**
	 * @param int $fileId the Nextcloud file ID
	 * @param int $authorId the bot user that owns WebDav files
	 *
	 * @return \WP_Post|null attachment or null when not found
	 */
	public function getAttachmentByFileId(int $fileId, int $authorId = -1): \WP_Post|null
	{
		return $this->getAttachmentsByFileIds([$fileId], $authorId, 1)[0] ?? null;
	}

	/**
	 * @param int[] $fileIds list of Nextcloud file ID's
	 * @param int $authorId ID of WP user
	 * @param int $limit number of attachments to return
	 *
	 * @return \WP_Post[] list of attachments corresponding to the given Nextcloud file ID's
	 */
	public function getAttachmentsByFileIds(array $fileIds, int $authorId = -1, int $limit = -1): array
	{
		if (0 > $authorId) {
			$authorId = $this->nextcloudBotUserId;
		}

		/** @var string[] $fileIdList */
		$fileIdList = array_map(fn ($value) => intval($value), $fileIds);

		return get_posts([
			'numberposts' => $limit,
			'author' => $authorId,
			'post_type' => 'attachment',
			'meta_key' => config('wp-nextcloud-integration.attachment.metakey_nextcloud_file_id'),
			'meta_value' => $fileIdList,
		]);
	}

	/**
	 * @param int[] $fileIds list of Nextcloud file ID's
	 * @param int $authorId ID of WP user
	 *
	 * @return int[] list of File ID's are not in Wordpress but in the provided $fileIds
	 */
	public function getNonExistingFile(array $fileIds, int $authorId = -1): array
	{
		$foundFiles = collect($this->getAttachmentsByFileIds($fileIds, $authorId))->map(fn (\WP_Post $post) => $this->getNextcloudFileId($post->ID))->toArray();

		return array_diff($fileIds, $foundFiles);
	}

	/**
	 * @param int $authorId ID of WP user
	 * @param int $limit number of attachments to return
	 *
	 * @return \WP_Post[] list of attachment
	 */
	public function getAttachments(int $authorId = -1, int $limit = -1): array
	{
		if (0 > $authorId) {
			$authorId = $this->nextcloudBotUserId;
		}

		return get_posts([
			'numberposts' => $limit,
			'author' => $authorId,
			'post_type' => 'attachment',
		]);
	}
}
