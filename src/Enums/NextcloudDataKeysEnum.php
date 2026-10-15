<?php

declare(strict_types=1);

namespace Yard\Nextcloud\Enums;

enum NextcloudDataKeysEnum: string
{
	case ID = '{http://owncloud.org/ns}';
	case FILE_COUNT = '{http://nextcloud.org/ns}contained-file-count';
}
