<?php

declare(strict_types=1);

namespace Yard\Nextcloud\Data;

use Illuminate\Support\Collection;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\WithCast;
use Spatie\LaravelData\Attributes\WithTransformer;
use Spatie\LaravelData\Casts\DateTimeInterfaceCast;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Transformers\DateTimeInterfaceTransformer;
use Yard\Nextcloud\Constants\NextcloudDataKeys;
use Yard\Nextcloud\Constants\WebDavDataKeys;


class Directory extends Data
{
	#[MapInputName(NextcloudDataKeys::$FILE_COUNT)]
	public string $id;
	#[MapInputName(WebDavDataKeys::$LAST_MODIFIED)]
	#[WithCast(DateTimeInterfaceCast::class, format: DATE_RFC7231)]
	#[WithTransformer(DateTimeInterfaceTransformer::class, format: DATE_RFC7231)]
	public \DateTime $lastModified;
	public NextcloudUser $owner;

	#[MapInputName(NextcloudDataKeys::$FILE_COUNT)]
	public int $fileCount;

	public string $path;
	/** @var Collection<int, WebDavFileData> */
	public Collection $files;
}
