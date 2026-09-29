<?php

declare(strict_types=1);

namespace Yard\Nextcloud;

use Illuminate\Contracts\Foundation\Application;

class Nextcloud
{
	/**
	 * Create a new Nextcloud instance.
	 */
	public function __construct(protected Application $app)
	{

	}
}
