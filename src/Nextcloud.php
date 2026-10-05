<?php

declare(strict_types=1);

namespace Yard\Nextcloud;

use Illuminate\Contracts\Foundation\Application;
use Yard\Nextcloud\Utils\Attachments;
use Yard\Nextcloud\Utils\Webdav;

class Nextcloud
{
	/**
	 * Create a new Nextcloud instance.
	 */
	public function __construct(protected Application $app)
	{
	}
}
