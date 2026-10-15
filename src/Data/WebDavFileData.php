<?php

declare(strict_types=1);

namespace Yard\Nextcloud\Data;

use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\WithCast;
use Spatie\LaravelData\Attributes\WithTransformer;
use Spatie\LaravelData\Casts\DateTimeInterfaceCast;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Transformers\DateTimeInterfaceTransformer;
use Yard\Nextcloud\Constants\NextcloudDataKeys;
use Yard\Nextcloud\Constants\WebDavDataKeys;
use Yard\Nextcloud\Data\Mapper\KeyMapper;

#[MapInputName(KeyMapper::class)]
class WebDavFileData extends Data
{
	public string $id;
	public ?string $mimeType;
	public NextcloudUser $owner;
	public string $path;
	#[WithCast(DateTimeInterfaceCast::class, format: DATE_RFC7231)]
	#[WithTransformer(DateTimeInterfaceTransformer::class, format: DATE_RFC7231)]
	public \DateTime $lastModified;

	public function getFileName(): string
	{
		$explodedPath = explode('/', $this->path);

		return end($explodedPath);
	}
}
