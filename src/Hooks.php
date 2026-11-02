<?php

declare(strict_types=1);

namespace Yard\Nextcloud;

use Illuminate\Support\Facades\App;
use Yard\Hook\Action;
use Yard\Hook\Filter;
use Yard\Nextcloud\Enums\MetaLabel;
use Yard\Nextcloud\Traits\Helpers;
use Yard\Nextcloud\Utils\MediaSynchronizer;
use Yard\Nextcloud\Utils\WebdavManager;

class Hooks
{
	use Helpers;

	private MediaSynchronizer $mediaSynchronizer;
	private WebdavManager $webdavManager;

	public function __construct(
		MediaSynchronizer|null $mediaSynchronizer = null,
		WebdavManager|null $webdavManager = null,
	) {
		$this->mediaSynchronizer = $mediaSynchronizer ?? App::make(MediaSynchronizer::class);
		$this->webdavManager = $webdavManager ?? App::make(WebdavManager::class);
	}

	/**
	 * Intercept upload
	 *
	 * @param array<string, mixed> $file
	 *
	 * @return array<string, mixed> $file
	 */
	#[Filter('wp_handle_upload_prefilter')]
	public function interceptUpload(array $file): array
	{
		if (config('wp-nextcloud-integration.nextcloud.upload.enabled', false) === false) {
			return $file;
		}

		$fileData = file_get_contents($file['tmp_name']);

		if (false === $fileData) {
			$file['error'] = __('WebDav upload: something went wrong retrieving the uploaded file', 'wp-nextcloud-integration');

			return $file;
		}

		// store file
		$result = $this->webdavManager->upload($file['name'], $fileData);

		if (false === $result) {
			$file['error'] = __('WebDav upload of file failed', 'wp-nextcloud-integration');
		}

		// set manual upload label

		$explodedName = explode('.', $file['name']);
		$extension = array_pop($explodedName);

		$file['name'] = MetaLabel::MANUAL_UPLOAD->value . '.' . $extension;

		return $file;
	}

	#[Action('add_attachment')]
	public function deleteUploadedAttachment(int $post_id): void
	{
		if (config('wp-nextcloud-integration.nextcloud.upload.enabled', false) === false) {
			return;
		}

		$attachment = get_post($post_id);

		if (null === $attachment || $attachment->post_title !== MetaLabel::MANUAL_UPLOAD->value) {
			return;
		}

		// Delete attachment created by WordPress,
		// when sync between Nextcloud and WordPress runs the attachment
		// for this uploaded file will be created.
		wp_delete_attachment($post_id);
	}

	/**
	 * Every attachment has a meta field (metakey_webdav_item_label) that contains a label.
	 * If it has the Nextcloud (metadata_webdav_item_label) label the URL should be replaced
	 * for the facade route (see web.php)
	 */
	#[Filter('wp_get_attachment_url')]
	public function setViewingUrl(string $url, int $attachment_id): string
	{
		$label = get_post_meta($attachment_id, config('wp-nextcloud-integration.attachment.metakey_webdav_item_label'), true);

		if (config('wp-nextcloud-integration.attachment.metadata_webdav_item_label') !== $label) {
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
			$this->mediaSynchronizer->sync();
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

		$oldPost = get_post($post_id);

		if (($oldPost->post_title ?? '') !== $data['post_title']) {
			\wp_trigger_error('editAttachment', __('It is not allowed to edit the Post Title of Nextcloud files from within Wordpress, please login to Nextcloud and edit the desired file there.', 'wp-nextcloud-integration'));
		}
	}

	#[Action('delete_attachment')]
	public function deleteAttachment(int $post_id, \WP_Post $post): void
	{
		// If not WebDav attachment, do normal delete
		// If it is a WebDav attachment but 'allow_deleting' is false, do normal delete (it will be re-added on the next sync)
		// If post_name = SYNC_DELETE it was deleted during sync (checkExistingWebDavAttachments())
		if (false === $this->isPostWebDavAttachment($post_id) || false === config('wp-nextcloud-integration.nextcloud.allow_deleting', false) || strtoupper($post->post_name) === MetaLabel::SYNC_DELETE->value) {
			return;
		}

		// Delete file from Nextcloud
		$succes = $this->webdavManager->delete($post->post_name);

		if (false === $succes) {
			\wp_trigger_error('deleteAttachment', __('Something went wrong deleting the WebDav file', 'wp-nextcloud-integration'));
		}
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

		if (config('wp-nextcloud-integration.nextcloud.allow_deleting', false) === false) {
			unset($actions['delete']);
		}

		unset($actions['edit']);

		return $actions;
	}
}
