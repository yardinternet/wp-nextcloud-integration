<?php

declare(strict_types=1);

namespace Yard\Nextcloud;

use Illuminate\Support\Facades\App;
use Yard\Hook\Action;
use Yard\Hook\Filter;
use Yard\Nextcloud\Traits\Helpers;
use Yard\Nextcloud\Utils\Attachments;
use Yard\Nextcloud\Utils\MediaSynchronizer;
use Yard\Nextcloud\Utils\Webdav;

class Hooks
{
	use Helpers;

	private MediaSynchronizer $synchronizeMedia;

	public function __construct(
		MediaSynchronizer|null $synchronizeMedia = null
	) {
		$this->synchronizeMedia = $synchronizeMedia ?? App::make(MediaSynchronizer::class);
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
	 * Runs when media library (list mode) is opend
	 * Using 'pre_get_posts' instead of 'admin_enqueue_scripts' because the changes made in the hook (by checkExistingWebDavAttachments, uploadWebDavMedia)
	 * will not be directly applied when using 'admin_enqueue_scripts', this because get_post (get attachments) query has already run.
	 */
	#[Action('pre_get_posts')]
	public function syncAttachments(\WP_Query $query): void
	{
		global $pagenow;

		if (is_admin() && $query->is_main_query() && 'upload.php' === $pagenow) {
			$this->synchronizeMedia->sync();
		}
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
