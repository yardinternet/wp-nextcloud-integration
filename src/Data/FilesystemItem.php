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
use Yard\Nextcloud\Data\Mapper\KeyMapper;
use Yard\Nextcloud\Enums\FileVisibility;

#[MapInputName(KeyMapper::class)]
class FilesystemItem extends Data
{
	public string $id;
	#[WithCast(DateTimeInterfaceCast::class, format: DATE_RFC7231)]
	#[WithTransformer(DateTimeInterfaceTransformer::class, format: DATE_RFC7231)]
	public \DateTime $lastModified;
	public NextcloudUser $owner;

	/** @var Collection<string> */
	public Collection $tags;

	public FileVisibility $visibility;

	public string $path;
	public string $parentDirectory;
}
