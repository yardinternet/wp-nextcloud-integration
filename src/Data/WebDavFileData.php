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
		$parentDirAddon = str_replace($this->getBaseUri(), '', trailingslashit($this->parentDirectory));
		$explodedPath = explode('/', $this->path);
		return ($parentDirAddon ? $parentDirAddon : '') . end($explodedPath);
	}

	private function getBaseUri(): string
	{
		return trailingslashit('/' . config('wp-nextcloud-intergration.nextcloud.nextcloudBaseUri') . config('wp-nextcloud-intergration.nextcloud.userPath') . config('wp-nextcloud-intergration.nextcloud.dataDir'));
	}

}
