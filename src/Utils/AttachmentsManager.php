<?php

declare(strict_types=1);

namespace Yard\Nextcloud\Utils;

use Illuminate\Container\Attributes\Singleton;
use Webmozart\Assert\Assert;
use Yard\Nextcloud\Data\WebDavFileData;

#[Singleton]
class AttachmentsManager
{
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
	public function updateVirtualWebDavAttachment(WebDavFileData $file, int $postId): int|null
	{
		return $this->createOrUpdateVirtualWebDavAttachment($file, wp_update_post(...), $postId, true);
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

		if ($excludePostTitle) {
			unset($attachmentData['post_title']);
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

		// add metadata_webdav_item_label, this to clearly label that the 'attached_file' in question is not a 'real' file on this server
		$metaFieldFileName = update_post_meta($postId, '_wp_attached_file',  config('wp-nextcloud-integration.attachment.metadata_webdav_item_label') . '/' . $this->getFileRelativeBasePath($file));

		// Add hash to early determine if data has changed
		$metaFieldHashCreateResult = update_post_meta($postId, config('wp-nextcloud-integration.attachment.hash_meta_key_name'), $this->getAttachmentHash(null, $attachmentData));

		// Nextcloud file ID
		$metaFieldNextcloudFileId = update_post_meta($postId, config('wp-nextcloud-integration.attachment.metakey_nextcloud_file_id'), $file->id);

		// Nextcloud file ID
		$metaFieldNextcloudFileId = add_post_meta($postId, config('wp-nextcloud-integration.attachment.metakey_nextcloud_file_id'), $file->id);

		$this->setVirtualWebDavAttachmentPreviewMeta($file, $postId);

		if (false === $metaFieldFileName || false === $metaFieldHashCreateResult || false === $metaFieldWebDavLabel) {
			return null;
		}

		return $postId;
	}

	/**
	 * Sets thumbnail metadata for Attachment.
	 */
	private function setVirtualWebDavAttachmentPreviewMeta(WebDavFileData $file, int $postId): void
	{
		// using -1 causes preview() to return full size
		$sizeFull = [
			'width' => -1,
			'height' => -1,
		];

		$sizes = (array) config('wp-nextcloud-integration.attachment.preview.sizes');

		if (false === ($sizes['full'] ?? false)) {
			$sizes['full'] = $sizeFull;
		}

		// get configured sizes, and merge with base attributes
		$sizes = collect($sizes)->map(function (array $size) use ($file) {
			/**
			 * Wordpress applies some magic here. The file value from the, main, attachment is used as a base URL for the file value from the thumbnail sizes.
			 * Thus there is also no need to add an additional hook and placeholder (metadata_webdav_item_label) to replace the path.
			 * When adding the path (value of 'file') with the right structure. Corresponding to the custom route ('preview') the thumbnail should be fetched.
			 */
			$size['file'] = "preview/{$size['height']}/{$size['width']}/{$file->id}";

			return $size;
		});

		$metaFieldFileCreateResult = update_post_meta($postId, '_wp_attachment_metadata', [
			'sizes' => $sizes->toArray(),
		]);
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
			'post_title' => $this->getFileRelativeBasePath($file),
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
	 * @param WebDavFileData|null $file the file
	 * @param array<string, mixed> $insertData
	 *
	 * @return string hash of attachment
	 */
	public function getAttachmentHash(WebDavFileData|null $file, array $insertData = []): string
	{
		$data = $insertData;

		if (null !== $file) {
			$data = $this->getAttachmentInsertData($file);
		}

		return hash('crc32', json_encode($data) ?: '');
	}

	// Checks whatever the given hash is the same as the stored hash
	public function isHashValid(\WP_Post $post, string $hash): bool
	{
		return get_post_meta($post->ID, config('wp-nextcloud-integration.attachment.hash_meta_key_name'), true) === $hash;
	}

	/**
	 * @param string $fileId the Nextcloud file ID
	 * @param int $authorId the bot user that owns WebDav files
	 *
	 * @return \WP_Post|null attachment or null when not found
	 */
	public function getAttachmentByFileId(string $fileId, int $authorId = -1): \WP_Post|null
	{
		return $this->getAttachmentsByFileIds([$fileId], $authorId, 1)[0] ?? null;
	}

	/**
	 * @param string[] $fileIds list of Nextcloud file ID's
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

		return get_posts([
			'numberposts' => $limit,
			'author' => $authorId,
			'post_type' => 'attachment',
			'meta_key' => config('wp-nextcloud-integration.attachment.metakey_nextcloud_file_id'),
			'meta_value' => $fileIds,
		]);
	}

	/**
	 * @param string[] $fileIds list of Nextcloud file ID's
	 * @param int $authorId ID of WP user
	 *
	 * @return string[] list of File ID's are not in Wordpress but in the provided $fileIds
	 */
	public function getNonExistingFile(array $fileIds, int $authorId = -1): array
	{
		$foundFiles = collect($this->getAttachmentsByFileIds($fileIds, $authorId))->map(fn (\WP_Post $post) => $post->post_name)->toArray();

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
