<?php

declare(strict_types=1);

namespace Yard\Nextcloud\Enums;

enum NextcloudDataKeysEnum: string
{
	case ID = '{http://owncloud.org/ns}';
	case OWNER_ID = '{http://owncloud.org/ns}owner-id';
	case FILE_COUNT = '{http://nextcloud.org/ns}contained-file-count';
	case CHECKSUM = '{http://nextcloud.org/ns}checksum';
	case DISPLAYNAME = '{http://owncloud.org/ns}owner-display-name';
}
