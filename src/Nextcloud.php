<?php

declare(strict_types=1);

namespace Yard\Nextcloud;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\Arr;
use Webmozart\Assert\Assert;

class Nextcloud
{
	/**
	 * Create a new Nextcloud instance.
	 */
	public function __construct(protected Application $app)
	{

	}
}
