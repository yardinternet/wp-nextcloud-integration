<?php

declare(strict_types=1);

namespace Yard\Nextcloud\Traits;

trait Helpers
{
	public function isPostWebDavAttachment(int $postId): bool
	{
		return get_post_meta($postId, '_wp_attached_file', true) === config('wp-nextcloud-intergration.attachment.file_path_tmp_placeholder', 'NEXTCLOUD');
	}

	public function trimSlashes(string $string): string
	{
		return rtrim($string, '/');
	}
}
