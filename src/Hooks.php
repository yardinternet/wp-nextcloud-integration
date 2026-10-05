<?php

declare(strict_types=1);

namespace Yard\Nextcloud;

use Illuminate\Support\Collection;
use Yard\Hook\Action;
use Yard\Hook\Filter;
use Yard\Nextcloud\Data\File;
use Yard\Nextcloud\Traits\Helpers;
use Yard\Nextcloud\Utils\Attachments;
use Yard\Nextcloud\Utils\Webdav;

class Hooks
{
	use Helpers;

	/**
	 * Every attachment has a '_wp_attached_file' meta field. The value is relative.
	 * This is why the Attachments class sets it to a placeholder value (see config: attachment_file_path_tmp_placeholder).
	 *
	 * This value must be replaced by the proper URL (the asset endpoint)
	 */
	#[Filter('wp_get_attachment_url')]
	public function setViewingUrl(string $url, int $attachment_id): string
	{
		$explodedUrl = explode('/', $url);
		$fileName = end($explodedUrl);

		if (config('wp-nextcloud-intergration.attachment.file_path_tmp_placeholder', 'NEXTCLOUD') !== $fileName) {
			return $url;
		}

		$attachment = get_post($attachment_id);

		if (null === $attachment) {
			return $url;
		}

		return route('asset', $attachment?->post_name ?? '');
	}

	/**
	 * Runs when media library or post is opened
	 * Using 'pre_get_posts' instead of 'admin_enqueue_scripts' because the changes made in the hook (by checkExistingWebDavAttachments, uploadWebDavMedia)
	 * will not be directly applied when using 'admin_enqueue_scripts', this because get_post (get attachments) query has already run.
	 */
	#[Action('pre_get_posts')]
	public function adminEnqueueScripts(\WP_Query $query): void
	{
		global $pagenow;

		if ( is_admin() && $query->is_main_query() && ('upload.php' === $pagenow | 'post.php' === $pagenow) ) {
			$attachment = Attachments::getInstance();
			$this->checkExistingWebDavAttachments($attachment);
			$this->uploadWebDavMedia($attachment);
		}
	}

	private function uploadWebDavMedia(Attachments $attachment): void
	{
		$files = collect(Webdav::getInstance()->getDirectoryContent('wordpress')->files);

		// check witch files exist
		$nonExistingFileIds = collect($attachment->getNonExistingFile($files->map(fn (File $file) => $file->id)->toArray()));

		if ($nonExistingFileIds->isEmpty()) {
			return;
		}

		// get File objects corresponding to id
		$nonExistingFiles = $files->filter(fn (File $file) => $nonExistingFileIds->search($file->id));

		// create non-existing files
		$nonExistingFiles->each(fn (File $file) => $attachment->createVirtualWebDavAttachment($file));
	}


	// Check if attachment is out of sync with Nextcloud. If yes, it deletes it.
	private function checkExistingWebDavAttachments(Attachments $attachment)
	{
		$files = collect(Webdav::getInstance()->getDirectoryContent('wordpress')->files);
		$attachmentPosts = $attachment->getAttachments();

		foreach ($attachmentPosts as $attachmentPost) {
			$file = $files->first(fn (File $file) => $file->id === $attachmentPost->post_name);

			$hash = $attachment->getAttachmentHash($file);

			if ($attachment->isHashValid($attachmentPost, $hash))
				continue;

			// Delete invalid Attachment
			wp_delete_post($attachmentPost->ID, true);
		}
	}

	#[Action('delete_attachment')]
	public function deleteAttachment(int $attachment_id, \WP_Post $attachment): void {
		if (false === $this->isPostWebDavAttachment($attachment_id))
			return;

		\wp_trigger_error('deleteAttachment', __('It is not allowed to delete Nextcloud files from within Wordpress, please login to Nextcloud and delete the desired file there.', 'wp-nextcloud-intergration'));
	}

	#[Action('pre_post_update')]
	public function editAttachment(int $post_id, array $data): void {
		if (false === $this->isPostWebDavAttachment($post_id))
			return;

		\wp_trigger_error('deleteAttachment', __('It is not allowed to edit Nextcloud files from within Wordpress, please login to Nextcloud and edit the desired file there.', 'wp-nextcloud-intergration'));
	}

	// Deleting and editing WebDav files is not allowed, so delete that option
	#[Filter('media_row_actions')]
	public function mediaRowOption(array $actions, \WP_Post $post, bool $detached): array {
		if (false === $this->isPostWebDavAttachment($post->ID))
			return $actions;

		unset($actions['edit']);
		unset($actions['delete']);

		return $actions;
	}
}
