<?php

declare(strict_types=1);

namespace Yard\Nextcloud;

use Illuminate\Filesystem\FilesystemManager;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;
use Yard\Hook\Registrar;
use Yard\Nextcloud\Http\Middleware\CacheFileResponseMiddleware;

class NextcloudServiceProvider extends PackageServiceProvider
{
	/** @var array<class-string> */
	private array $hooks = [
		Hooks::class,
	];

	public function configurePackage(Package $package): void
	{
		$package
			->name('wp-nextcloud-integration')
			->hasConfigFile()
			->hasRoutes(['web', 'console']); // add console.php to routes, so it gets loaded
	}

	public function packageRegistered(): void
	{
		$this->registerCapabilities();
		$this->app->bind(CacheFileResponseMiddleware::class, fn () => new CacheFileResponseMiddleware($this->app->make(FilesystemManager::class)->disk(config('wp-nextcloud-integration.caching.disk', 'public'))));
		$this->registerHooksPackage();
	}

	public function packageBooted(): void
	{
	}

	private function registerHooksPackage(): void
	{
		$registrar = new Registrar($this->hooks);
		$registrar->registerHooks();
	}

	private function registerCapabilities(): void
	{
		$userRoles = apply_filters(config('wp-nextcloud-integration.attachment.private.hook_name_user_roles_filter'), config('wp-nextcloud-integration.attachment.private.user_roles_allowed_to_acces_private_attachments', []));

		foreach ($userRoles as $userRole) {
			get_role($userRole)?->add_cap(config('wp-nextcloud-integration.attachment.private.user_capability_key'));
		}
	}
}
