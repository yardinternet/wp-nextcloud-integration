<?php

declare(strict_types=1);

namespace Yard\Nextcloud;

use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;
use Yard\Hook\Registrar;

class NextcloudServiceProvider extends PackageServiceProvider
{
	private array $hooks = [
		Hooks::class,
	];

	public function configurePackage(Package $package): void
	{
		$package
			->name('wp-nextcloud-intergration')
			->hasConfigFile()
			->hasRoute('web');
	}

	public function packageRegistered(): void
	{
		$this->app->singleton(Nextcloud::class, fn () => new Nextcloud($this->app));
		$this->registerHooksPackage();
	}

	public function packageBooted(): void
	{
		$this->app->make(Nextcloud::class);
	}

	private function registerHooksPackage(): void
	{
		$registrar = new Registrar($this->hooks);
		$registrar->registerHooks();
	}
}
