<?php

declare(strict_types=1);

namespace Yard\Nextcloud\Data;

use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\WithCast;
use Spatie\LaravelData\Attributes\WithTransformer;
use Spatie\LaravelData\Casts\DateTimeInterfaceCast;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Transformers\DateTimeInterfaceTransformer;

class File extends Data
{
	#[MapInputName('{http://owncloud.org/ns}id')]
	public string $id;

	#[MapInputName('{DAV:}getcontenttype')]
	public ?string $mimeType;

	public NextcloudUser $owner;
	public string $path;

	#[MapInputName('{DAV:}getlastmodified')]
	#[WithCast(DateTimeInterfaceCast::class, format: DATE_RFC7231)]
	#[WithTransformer(DateTimeInterfaceTransformer::class, format: DATE_RFC7231)]
	public \DateTime $lastModified;

	public function getFileName(): string
	{
		$explodedPath = explode('/', $this->path);

		return end($explodedPath);
	}
}
