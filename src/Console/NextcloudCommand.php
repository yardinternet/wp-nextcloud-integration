<?php

declare(strict_types=1);

namespace Yard\Nextcloud\Console;

use Illuminate\Console\Command;
use Yard\Nextcloud\Nextcloud;

class NextcloudCommand extends Command
{
	/**
	 * The name and signature of the console command.
	 *
	 * @var string
	 */
	protected $signature = 'nextcloud';

	/**
	 * The console command description.
	 *
	 * @var string
	 */
	protected $description = 'My custom Acorn command.';

	/**
	 * Execute the console command.
	 */
	public function handle(): void
	{
		$this->info(
			app(Nextcloud::class)->getQuote()
		);
	}
}
