<?php

declare(strict_types=1);

namespace Yard\Nextcloud\Constants;

class NextcloudDataKeys
{
	public static string $ID = '{http://owncloud.org/ns}fileid';
	public static string $OWNER_ID = '{http://owncloud.org/ns}owner-id';
	public static string $FILE_COUNT = '{http://nextcloud.org/ns}contained-file-count';
	public static string $CHECKSUM = '{http://nextcloud.org/ns}checksum';
	public static string $DISPLAYNAME = '{http://owncloud.org/ns}owner-display-name';
	public static string $SYSTEMTAGS = '{http://nextcloud.org/ns}system-tags';
}
