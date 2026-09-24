<?php

declare(strict_types=1);

namespace Yard\Nextcloud;

use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;
use Yard\Nextcloud\Console\NextcloudCommand;

class NextcloudServiceProvider extends PackageServiceProvider
{
	public function configurePackage(Package $package): void
	{
		$package
			->name('wp-nextcloud-intergration')
			->hasConfigFile()
			->hasViews()
			->hasCommand(NextcloudCommand::class);
	}

	public function packageRegistered(): void
	{
		$this->app->singleton(Nextcloud::class, fn () => new Nextcloud($this->app));
	}

	public function packageBooted(): void
	{
		$this->app->make(Nextcloud::class);
	}
}
