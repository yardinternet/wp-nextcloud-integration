<?php

declare(strict_types=1);

namespace Yard\Nextcloud\Enums;

enum WebDavDataKeysEnum: string
{
	case CONTENT_TYPE = "{DAV:}getcontenttype";
	case LAST_MODIFIED = "{DAV:}getlastmodified";
}
