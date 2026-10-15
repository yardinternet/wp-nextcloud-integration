<?php

declare(strict_types=1);

namespace Yard\Nextcloud\Data\Mapper;

use Spatie\LaravelData\Mappers\NameMapper;
use Yard\Nextcloud\Constants\NextcloudDataKeys;
use Yard\Nextcloud\Constants\WebDavDataKeys;

class KeyMapper implements NameMapper
{
	public function map(int|string $name): string|int
	{
		$key = '';

		switch ($name) {
			case 'id':
				$key = NextcloudDataKeys::$ID;

				break;
			case 'lastModified':
				$key = WebDavDataKeys::$LAST_MODIFIED;

				break;
			case 'mimeType':
				$key = WebDavDataKeys::$CONTENT_TYPE;

				break;
		}

		return $key;
	}
}
