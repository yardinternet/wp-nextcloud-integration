<?php

declare(strict_types=1);

namespace Yard\Nextcloud;

use Illuminate\Support\Facades\App;
use Webmozart\Assert\Assert;
use Yard\Hook\Action;
use Yard\Hook\Filter;
use Yard\Nextcloud\Enums\AttachmentFormLabels;
use Yard\Nextcloud\Enums\AttachmentStatuses;
use Yard\Nextcloud\Enums\MetaLabels;
use Yard\Nextcloud\Enums\NonceActionLabels;
use Yard\Nextcloud\Traits\Helpers;
use Yard\Nextcloud\Utils\AttachmentsManager;
use Yard\Nextcloud\Utils\MediaSynchronizer;
use Yard\Nextcloud\Utils\WebdavManager;

class Hooks
{
	use Helpers;

	private MediaSynchronizer $mediaSynchronizer;
	private WebdavManager $webdavManager;
	private AttachmentsManager $attachmentsManager;

	public function __construct(
		MediaSynchronizer|null $mediaSynchronizer = null,
		WebdavManager|null $webdavManager = null,
		AttachmentsManager|null $attachmentsManager = null,
	) {
		$this->mediaSynchronizer = $mediaSynchronizer ?? App::make(MediaSynchronizer::class);
		$this->webdavManager = $webdavManager ?? App::make(WebdavManager::class);
		$this->attachmentsManager = $attachmentsManager ?? App::make(AttachmentsManager::class);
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
		if (config('wp-nextcloud-integration.nextcloud.upload.enabled') === false) {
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

		// set manual upload label (tmp)
		$explodedName = explode('.', $file['name']);
		$extension = array_pop($explodedName);
		$file['name'] = MetaLabels::MANUAL_UPLOAD->value . '.' . $extension;

		return $file;
	}

	#[Action('add_attachment')]
	public function deleteUploadedAttachment(int $post_id): void
	{
		if (config('wp-nextcloud-integration.nextcloud.upload.enabled') === false) {
			return;
		}

		$attachment = get_post($post_id);

		if (null === $attachment || $attachment->post_title !== MetaLabels::MANUAL_UPLOAD->value) {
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
		if (! $this->isPostWebDavAttachment($attachment_id)) {
			return $url;
		}

		$attachmentNextcloudFileId = get_post_meta($attachment_id, config('wp-nextcloud-integration.attachment.metakey_nextcloud_file_id'), true);

		if ('' === $attachmentNextcloudFileId) {
			return $url;
		}

		return route('asset', $attachmentNextcloudFileId);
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

	#[Action('delete_attachment')]
	public function deleteAttachment(int $post_id, \WP_Post $post): void
	{
		$status = get_post_meta($post_id, config('wp-nextcloud-integration.attachment.metakey_attachment_status'), true);

		// If not WebDav attachment, do normal delete
		// If it is a WebDav attachment but 'allow_deleting' is false, do normal delete (it will be re-added on the next sync)
		// If attachment status is DELETED it was deleted during sync (checkExistingWebDavAttachments())
		if (false === $this->isPostWebDavAttachment($post_id) || false === config('wp-nextcloud-integration.nextcloud.allow_deleting') || $status === AttachmentStatuses::DELETED->value) {
			return;
		}

		$attachmentNextcloudFileId = get_post_meta($post_id, config('wp-nextcloud-integration.attachment.metakey_nextcloud_file_id'), true);

		// Delete file from Nextcloud
		$succes = $this->webdavManager->delete($attachmentNextcloudFileId);

		if (false === $succes) {
			throw new \RuntimeException(__('Something went wrong deleting the WebDav file', 'wp-nextcloud-integration'));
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

		if (config('wp-nextcloud-integration.nextcloud.allow_deleting') === false) {
			unset($actions['delete']);
		}

		unset($actions['edit']);

		return $actions;
	}

	/**
	 * @param array<string, array<string, mixed>> $form_fields form fields
	 * @param \WP_Post|null $post WP post
	 *
	 * @return array<string, array<string, mixed>> new $form_fields value
	 */
	#[Filter('attachment_fields_to_edit')]
	public function addPrivateAssetCheckbox(array $form_fields, \WP_Post|null $post): array
	{
		if (null === $post || false === $this->isPostWebDavAttachment($post->ID)) {
			return $form_fields;
		}

		$isAssetPrivate = $this->isAssetPrivate($post->ID);

		$selectName = AttachmentFormLabels::SELECT_KEY->value;
		$inputId = "attachments-{$post->ID}-{$selectName}";
		$inputName = "attachments[{$post->ID}][{$selectName}]";

		$labelPublic = __('Publiek bestand', 'wp-nextcloud-integration');
		$publicValue = AttachmentFormLabels::PUBLIC_ASSET_LABEL->value;

		$labelPrivate = __('Privé bestand', 'wp-nextcloud-integration');
		$privateValue = AttachmentFormLabels::PRIVATE_ASSET_LABEL->value;

		$html = "<select id='{$inputId}' name='{$inputName}'><option " . ($isAssetPrivate ? '' : 'selected') .
			" value='{$publicValue}'>{$labelPublic}</option> <option " . ($isAssetPrivate ? 'selected' : '') .
			" value='{$privateValue}'>{$labelPrivate}</option></select>";

		$form_fields['webdav_private_asset'] = [
			'label' => 'Nextcloud',
			'input' => 'html',
			'html' => $html,
		];

		return $form_fields;
	}

	/**
	 * @param array<string, mixed> $post WP post data
	 * @param array<string, string> $attachment form fields in the attachment
	 *
	 * @return array<string, mixed> WP post
	 */
	#[Filter('attachment_fields_to_save')]
	public function checkForChangeToPrivateLabel(array $post, array $attachment): array
	{
		if (false === $this->isPostWebDavAttachment($post['ID']) || false === isset($attachment[AttachmentFormLabels::SELECT_KEY->value])) {
			return $post;
		}

		$fileMoved = null;
		$isPrivate = $this->isAssetPrivate($post['ID']);

		$nextcloudFileId = $this->getNextcloudFileId($post['ID']);

		switch ($attachment[AttachmentFormLabels::SELECT_KEY->value]) {
			case AttachmentFormLabels::PUBLIC_ASSET_LABEL->value:
				if (true === $isPrivate) {
					$fileMoved = $this->webdavManager->move($nextcloudFileId, config('wp-nextcloud-integration.nextcloud.visibility.public_central_directory'));
				}

				break;
			case AttachmentFormLabels::PRIVATE_ASSET_LABEL->value:
				if (false === $isPrivate) {
					$fileMoved = $this->webdavManager->move($nextcloudFileId, config('wp-nextcloud-integration.nextcloud.visibility.private_central_directory'));
				}

				break;
			default:
				return $post;
		}

		// no file moved
		if (null === $fileMoved) {
			return $post;
		}

		if (false === $fileMoved) {
			throw new \RuntimeException(__('Something went wrong moving the WebDav file', 'wp-nextcloud-integration'));
		}

		// update file path in metadata
		$nextcloudFilePath = config('wp-nextcloud-integration.attachment.metadata_webdav_item_label') . $fileMoved; // $fileMoved starts with /
		$this->attachmentsManager->setAttachedFileMetadata($post['ID'], $nextcloudFilePath);

		// update hash
		$date = get_the_date('Y-m-d H:i:s', $post['ID']);
		Assert::string($date);
		$this->attachmentsManager->setHashMetadata($post['ID'], $this->attachmentsManager->getAttachmentHash($nextcloudFileId, $nextcloudFilePath, $date));

		return $post;
	}

	#[Action('attachment_submitbox_misc_actions', 20)]
	public function addUploadToNextcloudButton(\WP_Post $post): void
	{
		if (true === $this->isPostWebDavAttachment($post->ID)) {
			return;
		}

		$buttonText = __('Upload naar Nextcloud', 'wp-nextcloud-integration');
		$uploadToNextcloudHref = wp_nonce_url(route('upload_to_nextcloud', $post->ID), NonceActionLabels::UPLOAD_TO_NEXTCLOUD->value);

		echo "<div class='misc-pub-section yard-upload-nextcloud'><a class='button-secondary' href='{$uploadToNextcloudHref}'>{$buttonText}</a></div>";
	}
}
