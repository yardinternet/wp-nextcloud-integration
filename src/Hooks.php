<?php

namespace Yard\Nextcloud;

use Yard\Hook\Filter;
use Yard\Nextcloud\Data\File;
use Yard\Nextcloud\Utils\Attachments;
use Yard\Nextcloud\Utils\Webdav;

class Hooks {
	#[Filter('wp_get_attachment_url')]
	public function setViewingUrl(string $url, int $attachment_id ): string
	{
		// @TODO: omzetten naar rout url, check $attachment_id op Nextcloud
		return $url;
	}

	// runs when media library is opened
	#[Filter('wp_get_attachment_metadata')]
	public function syncWebDavFiles(array $data, int $attachment_id): array {
		$attachment = Attachments::getInstance();

		$files = collect(Webdav::getInstance()->getDirectoryContent('wordpress')->files);

		// check witch files exist
		$nonExistingFileIds = collect($attachment->getNonExistingFile($files->map(fn(File $file) => $file->id)->toArray()));

		if ($nonExistingFileIds->isEmpty())
			return $data;

		// get File objects corresponding to id
		$nonExistingFiles = $files->filter(fn(File $file) => $nonExistingFileIds->search($file->id));

		// create non existing files
		$nonExistingFiles->each(fn(File $file) => $attachment->createVirtualWebDavAttachment($file));

		return $data;
	}
}
