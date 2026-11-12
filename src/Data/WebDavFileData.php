<?php

declare(strict_types=1);

namespace Yard\Nextcloud\Data;

use Yard\Nextcloud\Traits\Helpers;

class WebDavFileData extends FilesystemItem
{
	use Helpers;

	public ?string $mimeType;

	public function getFileName(): string
	{
		$explodedPath = explode('/', $this->path);

		return end($explodedPath);
	}

	public function getParentDir(): string
	{
		return str_replace($this->getBaseUri(), '', trailingslashit($this->parentDirectory));
	}

	private function getBaseUri(): string
	{
		return trailingslashit('/' . config('wp-nextcloud-integration.nextcloud.nextcloud_base_uri') . config('wp-nextcloud-integration.nextcloud.user_path') . config('wp-nextcloud-integration.nextcloud.data_directory'));
	}
}
