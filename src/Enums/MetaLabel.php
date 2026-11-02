<?php

declare(strict_types=1);

namespace Yard\Nextcloud\Enums;

enum MetaLabel: string
{
	case MANUAL_UPLOAD = 'MANUAL_UPLOAD';
	case SYNC_DELETE = 'SYNC_DELETE';
}
