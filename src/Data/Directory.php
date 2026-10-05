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

class Directory extends Data
{
	#[MapInputName('{http://owncloud.org/ns}id')]
	public string $id;
	#[MapInputName('{DAV:}getlastmodified')]
	#[WithCast(DateTimeInterfaceCast::class, format: DATE_RFC7231)]
	#[WithTransformer(DateTimeInterfaceTransformer::class, format: DATE_RFC7231)]
	public \DateTime $lastModified;
	public NextcloudUser $owner;

	#[MapInputName('{http://nextcloud.org/ns}contained-file-count')]
	public int $fileCount;

	public string $path;
	/** @var Collection<int, File> */
	public Collection $files;
}
