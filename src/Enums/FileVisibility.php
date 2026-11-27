<?php

declare(strict_types=1);

namespace Yard\Nextcloud\Enums;

enum FileVisibility: string
{
	case PRIVATE = 'wp:visibility:private';
	case PUBLIC = 'wp:visibility:public';
	case UNDEFINED = 'wp:visibility:undefined';
}
