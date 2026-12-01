<?php

declare(strict_types=1);

namespace Yard\Nextcloud\Data;

use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Data;
use Yard\Nextcloud\Data\Mapper\KeyMapper;

#[MapInputName(KeyMapper::class)]
class Tag extends Data
{
	public int $id;
	public string $value;
}
