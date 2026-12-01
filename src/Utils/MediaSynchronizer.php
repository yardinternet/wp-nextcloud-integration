<?php

declare(strict_types=1);

namespace Yard\Nextcloud\Utils;

use Illuminate\Container\Attributes\Singleton;
use Illuminate\Support\Collection;
use Yard\Nextcloud\Data\Directory;
use Yard\Nextcloud\Data\WebDavFileData;
use Yard\Nextcloud\Enums\AttachmentStatuses;

#[Singleton]
class MediaSynchronizer
{
	public function __construct(
		private AttachmentsManager $attachments,
		private WebdavManager $webdav
	) {
	}

	public function sync(): void
	{
		$files = $this->getFiles();

		// if files could not be fetch stop, sync process
		if (null === $files) {
			return;
		}

		$this->checkExistingWebDavAttachments($files);
		$this->makeAttachmentsForWebDavMedia($files);
	}

	/**
	 * @param Collection<int, WebDavFileData> $files list of WebDav files
	 */
	private function makeAttachmentsForWebDavMedia(Collection $files): void
	{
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

	/**
	 * Check if attachment is out of sync with Nextcloud. If yes, it deletes it.
	 *
	 * @param Collection<int, WebDavFileData> $files list of WebDav files
	 */
	private function checkExistingWebDavAttachments(Collection $files): void
	{
		$attachmentPosts = $this->attachments->getAttachments(); // get all attachments

		foreach ($attachmentPosts as $attachmentPost) {
			$nextcloudFileId = get_post_meta($attachmentPost->ID, config('wp-nextcloud-integration.attachment.metakey_nextcloud_file_id'), true);

			$file = $files->first(fn (WebDavFileData $file) => $file->id === $nextcloudFileId);

			// file got deleted in Nextcloud
			if (null === $file) {
				// Set deleted label
				// this to beable to filter between normal deletes and sync deletes in 'delete_attachment' hook.
				$this->attachments->setAttachmentStatus($attachmentPost->ID, AttachmentStatuses::DELETED);

				// Delete invalid Attachment
				wp_delete_post($attachmentPost->ID, true);

				continue;
			}

			$hash = $this->attachments->getAttachmentHash($file->id, $this->attachments->getAttachedFilePathFromFile($file), get_date_from_gmt($file->lastModified->format('Y-m-d H:i:s')), $file->visibility->value);

			if ($this->attachments->isHashValid($attachmentPost, $hash)) {
				continue;
			}

			$this->attachments->updateVirtualWebDavAttachment($file, $attachmentPost->ID);
		}
	}

	/**
	 * @return Collection<int, WebDavFileData>|null files or null if files could not be fetched
	 */
	private function getFiles(): Collection|null
	{
		$directories = $this->webdav->getDirectoryContent(config('wp-nextcloud-integration.nextcloud.data_directory'));

		if (null === $directories) {
			return null;
		}

		$files = collect([]);

		$directories->each(function (Directory $directory) use (&$files) {
			$files = $files->merge($directory->files);
		});

		return $files;
	}
}
