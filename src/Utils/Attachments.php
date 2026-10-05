<?php

namespace Yard\Nextcloud\Utils;

use Yard\Nextcloud\Data\File;

class Attachments {
	private static Attachments $attachments;

	private int $nextcloudBotUserId;
	private string $nextcloudBotUsername;

	private function __construct()
	{
		$this->nextcloudBotUsername = config('wp-nextcloud-intergration.wordpress.nextcloud_bot_username', 'nextcloud');

		// create bot user, this account 'owns' all images synced using WebDav
		$this->createNextcloudBotUser();
	}

	private function createNextcloudBotUser() {
		$this->nextcloudBotUserId = username_exists($this->nextcloudBotUsername);

		if ($this->nextcloudBotUserId)
			return;

		$this->nextcloudBotUserId = wp_create_user($this->nextcloudBotUsername, wp_generate_password(32));
	}

	public static function getInstance(): Attachments
	{
		return Attachments::$attachments ?? new Attachments();
	}

	public function getAttachments(int $attachmentId): array {
		dd('here');
	}

	/**
	 * @param File $file file to
	 * @return int Attachment ID
	 */
	public function createVirtualWebDavAttachment(File $file): int
	{
		return wp_insert_post([
			'post_author' => $this->nextcloudBotUserId,
			'guid' => route('asset', $file->id),
			'post_mime_type' => $file->mimeType,
			'post_title' => $file->getFileName(),
			'post_name' => $file->id,
			'post_date' => $file->lastModified->format('Y-m-d H:i:s'),
			'post_content' => '',
			'post_type' => 'attachment',
			'post_status' => 'inherit',
		], true);
	}


	public function checkIfAttachmentExists(File $file, int $authorId = -1): bool
	{
		return $this->getNonExistingFile([$file->id], $authorId);
	}

	public function getNonExistingFile(array $fileIds, int $authorId = -1): array {
		if ($authorId < 0)
			$authorId = $this->nextcloudBotUserId;

		$foundFiles = collect(\get_posts([
			'numberposts' => -1,
			'author' => $authorId,
			'post_type' => 'attachment',
			'post_name__in' => $fileIds,
		]))->map(fn(\WP_Post $post) => $post->post_name)->toArray();

		return array_diff($fileIds, $foundFiles);
	}

}
