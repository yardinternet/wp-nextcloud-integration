<?php

declare(strict_types=1);

namespace Yard\Nextcloud\Enums;

enum AttachmentStatuses: string
{
	case ACTIVE = 'active';
	case DELETED = 'deleted';
}
