<?php

namespace Yard\Nextcloud;

use Yard\Hook\Filter;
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

		$files = Webdav::getInstance()->getDirectoryContent('wordpress');

		foreach ($files->files as $file) {
			if ($attachment->checkIfAttachmentExists($file))
				continue;

			$attachment->createVirtualWebDavAttachment($file);
		}

		return $data;
	}
}
