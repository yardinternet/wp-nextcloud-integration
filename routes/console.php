<?php

declare(strict_types=1);

use Yard\Nextcloud\Utils\MediaSynchronizer;

Schedule::call(function (MediaSynchronizer $synchronizeMedia) {
	$synchronizeMedia->sync();
})->everyThreeHours();
