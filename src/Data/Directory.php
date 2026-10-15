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
use Yard\Nextcloud\Enums\NextcloudDataKeysEnum;
use Yard\Nextcloud\Enums\WebDavDataKeysEnum;

class Directory extends Data
{
	#[MapInputName(NextcloudDataKeysEnum::ID)]
	public string $id;
	#[MapInputName(WebDavDataKeysEnum::LAST_MODIFIED)]
	#[WithCast(DateTimeInterfaceCast::class, format: DATE_RFC7231)]
	#[WithTransformer(DateTimeInterfaceTransformer::class, format: DATE_RFC7231)]
	public \DateTime $lastModified;
	public NextcloudUser $owner;

	#[MapInputName(NextcloudDataKeysEnum::FILE_COUNT)]
	public int $fileCount;

	public string $path;
	/** @var Collection<int, File> */
	public Collection $files;
}
