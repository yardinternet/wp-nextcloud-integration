<?php

declare(strict_types=1);

namespace Yard\Nextcloud;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\App;
use Yard\Hook\Action;
use Yard\Hook\Filter;
use Yard\Nextcloud\Data\Directory;
use Yard\Nextcloud\Data\WebDavFileData;
use Yard\Nextcloud\Traits\Helpers;
use Yard\Nextcloud\Utils\Attachments;
use Yard\Nextcloud\Utils\Webdav;

class Hooks
{
	use Helpers;

	private Attachments $attachments;
	private Webdav $webdav;

	public function __construct(
		Attachments|null $attachments = null,
		Webdav|null $webdav = null,
	) {
		$this->attachments = $attachments ?? App::make(Attachments::class);
		$this->webdav = $webdav ?? App::make(Webdav::class);
	}

	/**
	 * Every attachment has a '_wp_attached_file' meta field. The value is relative.
	 * This is why the Attachments class sets it to a placeholder value.
	 *
	 * This value must be replaced by the proper URL (the asset endpoint)
	 */
	#[Filter('wp_get_attachment_url')]
	public function setViewingUrl(string $url, int $attachment_id): string
	{
		$explodedUrl = explode('/', $url);
		$fileName = end($explodedUrl);

		if (config('wp-nextcloud-integration.attachment.file_path_tmp_placeholder', 'NEXTCLOUD') !== $fileName) {
			return $url;
		}

		$attachment = get_post($attachment_id);

		if (null === $attachment) {
			return $url;
		}

		return route('asset', $attachment->post_name);
	}

	/**
	 * Runs when media library or post is opened
	 * Using 'pre_get_posts' instead of 'admin_enqueue_scripts' because the changes made in the hook (by checkExistingWebDavAttachments, uploadWebDavMedia)
	 * will not be directly applied when using 'admin_enqueue_scripts', this because get_post (get attachments) query has already run.
	 */
	#[Action('pre_get_posts')]
	public function syncAttachments(\WP_Query $query): void
	{
		global $pagenow;

		if (is_admin() && $query->is_main_query() && ('upload.php' === $pagenow || 'post.php' === $pagenow)) {
			$this->checkExistingWebDavAttachments();
			$this->uploadWebDavMedia();
		}
	}

	private function uploadWebDavMedia(): void
	{
		$files = $this->getFiles();
		// check which files exist
		$nonExistingFileIds = collect($this->attachments->getNonExistingFile($files->map(fn (WebDavFileData $file) => $file->id)->toArray()));

		if ($nonExistingFileIds->isEmpty()) {
			return;
		}

		// get File objects corresponding to id
		$nonExistingFiles = $files->filter(fn (WebDavFileData $file) => $nonExistingFileIds->contains($file->id));

		// create non-existing files
		$nonExistingFiles->each(fn (WebDavFileData $file) => $this->attachments->createVirtualWebDavAttachment($file));
	}

	// Check if attachment is out of sync with Nextcloud. If yes, it deletes it.
	private function checkExistingWebDavAttachments(): void
	{
		$files = $this->getFiles(); // get all files
		$attachmentPosts = $this->attachments->getAttachments(); // get all attachments

		foreach ($attachmentPosts as $attachmentPost) {
			$file = $files->first(fn (WebDavFileData $file) => $file->id === $attachmentPost->post_name);

			$hash = $this->attachments->getAttachmentHash($file);

			if ($this->attachments->isHashValid($attachmentPost, $hash)) {
				continue;
			}

			// Delete invalid Attachment
			wp_delete_post($attachmentPost->ID, true);
		}
	}

	/**
	 * @return Collection<int, WebDavFileData> files
	 */
	private function getFiles(): Collection
	{
		$directories = $this->webdav->getDirectoryContent(config('wp-nextcloud-integration.nextcloud.dataDir', 'wordpress'));
		$files = collect([]);

		$directories?->each(function (Directory $directory) use (&$files) {
			$files = $files->merge($directory->files);
		});

		return $files;
	}

	/**
	 * @param array<string, mixed> $data
	 */
	#[Action('pre_post_update')]
	public function editAttachment(int $post_id, array $data): void
	{
		if (false === $this->isPostWebDavAttachment($post_id)) {
			return;
		}

		\wp_trigger_error('editAttachment', __('It is not allowed to edit Nextcloud files from within Wordpress, please login to Nextcloud and edit the desired file there.', 'wp-nextcloud-integration'));
	}

	/**
	 * Deleting and editing WebDav files is not allowed, so delete that option
	 *
	 * @param array<string, string> $actions
	 *
	 * @return array<string, string>
	 */
	#[Filter('media_row_actions')]
	public function mediaRowOption(array $actions, \WP_Post $post, bool $detached): array
	{
		if (false === $this->isPostWebDavAttachment($post->ID)) {
			return $actions;
		}

		unset($actions['edit']);
		unset($actions['delete']);

		return $actions;
	}
}
