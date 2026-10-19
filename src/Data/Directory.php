<?php

declare(strict_types=1);

namespace Yard\Nextcloud\Data;

use Illuminate\Support\Collection;

class Directory extends FilesystemItem
{
	/** @var Collection<int, WebDavFileData> */
	public Collection $files;
}
