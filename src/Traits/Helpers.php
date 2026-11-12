<?php

declare(strict_types=1);

namespace Yard\Nextcloud\Traits;

trait Helpers
{
	public function isPostWebDavAttachment(int $postId): bool
	{
		return get_post_meta($postId, config('wp-nextcloud-integration.attachment.metakey_webdav_item_label'), true) === config('wp-nextcloud-integration.attachment.metadata_webdav_item_label');
	}

	// checks if asset is in private dir
	private function isAssetPrivate(\WP_Post $wpAttachment): bool
	{
		$filePath = get_post_meta($wpAttachment->ID, '_wp_attached_file', true);
		$pathItems = explode('/', $filePath ?? '');

		return in_array(config('wp-nextcloud-integration.nextcloud.private_directory_label'), $pathItems);
	}
}
