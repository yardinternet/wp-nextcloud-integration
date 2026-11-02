<?php

declare(strict_types=1);

namespace Yard\Nextcloud\Traits;

trait Helpers
{
	public function isPostWebDavAttachment(int $postId): bool
	{
		return get_post_meta($postId, config('wp-nextcloud-integration.attachment.metakey_webdav_item_label'), true) === config('wp-nextcloud-intergration.attachment.metadata_webdav_item_label');
	}

	public function trimSlashes(string $string): string
	{
		return rtrim($string, '/');
	}
}
