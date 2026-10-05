<?php

declare(strict_types=1);

namespace Yard\Nextcloud;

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

		if (config('wp-nextcloud-intergration.attachment_file_path_tmp_placeholder', 'NEXTCLOUD') !== $fileName) {
			return $url;
		}

		$attachment = get_post($attachment_id);

		if (null === $attachment) {
			return $url;
		}

		return route('asset', $attachment?->post_name ?? '');
	}

	// runs when media library is opened
	#[Action('media_upload_tabs')]
	public function uploadWebDavMedia(): void
	{
		$attachment = Attachments::getInstance();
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
