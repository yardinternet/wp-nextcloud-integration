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

class WebDavFileData extends Data
{
	#[MapInputName(NextcloudDataKeys::$ID)]
	public string $id;

	#[MapInputName(WebDavDataKeys::$CONTENT_TYPE)]
	public ?string $mimeType;

	public NextcloudUser $owner;
	public string $path;

	#[MapInputName(WebDavDataKeys::$LAST_MODIFIED)]
	#[WithCast(DateTimeInterfaceCast::class, format: DATE_RFC7231)]
	#[WithTransformer(DateTimeInterfaceTransformer::class, format: DATE_RFC7231)]
	public \DateTime $lastModified;

	public function getFileName(): string
	{
		$explodedPath = explode('/', $this->path);

		return end($explodedPath);
	}
}
