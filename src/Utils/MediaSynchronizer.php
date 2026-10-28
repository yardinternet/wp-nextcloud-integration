<?php

declare(strict_types=1);

namespace Yard\Nextcloud\Utils;

use Illuminate\Container\Attributes\Singleton;
use Illuminate\Support\Collection;
use Yard\Nextcloud\Data\Directory;
use Yard\Nextcloud\Data\WebDavFileData;
use Yard\Nextcloud\Enums\MetaLabel;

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
		$this->checkExistingWebDavAttachments();
		$this->uploadWebDavMedia();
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

			// Set deleted label as post name,
			// this to beable to filter between normal deletes and sync deletes in 'delete_attachment' hook.
			wp_update_post([
				'ID' => $attachmentPost->ID,
				'post_name' => MetaLabel::SYNC_DELETE->value,
			]);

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
}
