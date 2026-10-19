<?php

declare(strict_types=1);

namespace Yard\Nextcloud\Data;

class WebDavFileData extends FilesystemItem
{
	public ?string $mimeType;

	public function getFileName(): string
	{
		$explodedPath = explode('/', $this->path);

		return end($explodedPath);
	}
}
