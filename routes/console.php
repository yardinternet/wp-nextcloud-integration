<?php

declare(strict_types=1);

use Yard\Nextcloud\Utils\SynchronizeMedia;

Schedule::call(function (SynchronizeMedia $synchronizeMedia) {
	$synchronizeMedia->sync();
})->everyThreeHours();
