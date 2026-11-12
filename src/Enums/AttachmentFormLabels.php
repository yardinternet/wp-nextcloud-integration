<?php

declare(strict_types=1);

namespace Yard\Nextcloud\Enums;

enum AttachmentFormLabels: string
{
	case SELECT_KEY = 'webdav_visibility';
	case PRIVATE_ASSET_LABEL = 'webdav_private_asset';
	case PUBLIC_ASSET_LABEL = 'webdav_public_asset';
}
