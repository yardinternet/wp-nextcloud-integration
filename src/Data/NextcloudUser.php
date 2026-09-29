<?php

namespace Yard\Nextcloud\Data;

use Spatie\LaravelData\Data;

class NextcloudUser extends Data {
	public string $id;
	public string $displayName;
}
