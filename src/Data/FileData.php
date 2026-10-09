<?php

declare(strict_types=1);

namespace Yard\Nextcloud\Data;

use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Data;

class FileData extends Data
{
	public string $body;
	public int $statusCode;

	/** @var array<string> */
	#[MapInputName('headers.content-type')]
	public array $mimeTypes;

	public function getMimeType(): string
	{
		return $this->mimeTypes[0] ?? '';
	}
}
