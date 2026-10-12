# wp-nextcloud-intergration

[![Code Style](https://github.com/yardinternet/wp-nextcloud-intergration/actions/workflows/format-php.yml/badge.svg?no-cache)](https://github.com/yardinternet/wp-nextcloud-intergration/actions/workflows/format-php.yml)
[![PHPStan](https://github.com/yardinternet/wp-nextcloud-intergration/actions/workflows/phpstan.yml/badge.svg?no-cache)](https://github.com/yardinternet/wp-nextcloud-intergration/actions/workflows/phpstan.yml)
[![Tests](https://github.com/yardinternet/wp-nextcloud-intergration/actions/workflows/run-tests.yml/badge.svg?no-cache)](https://github.com/yardinternet/wp-nextcloud-intergration/actions/workflows/run-tests.yml)
[![Code Coverage Badge](https://github.com/yardinternet/wp-nextcloud-intergration/blob/badges/coverage.svg)](https://github.com/yardinternet/wp-nextcloud-intergration/actions/workflows/badges.yml)
[![Lines of Code Badge](https://github.com/yardinternet/wp-nextcloud-intergration/blob/badges/lines-of-code.svg)](https://github.com/yardinternet/wp-nextcloud-intergration/actions/workflows/badges.yml)

This package for WordPress (Sage & Acorn) loads files from Nextcloud directly into the Wordpress media library.
The files are not copied and are not stored on the webserver (unless caching is enabled). Media is served through a facade route whose URI path can be defined in the configuration.

## Requirements

- [Sage](https://github.com/roots/sage) >= 10.0
- [Acorn](https://github.com/roots/acorn) >= 5.0

## Installation

To install this package using Composer, follow these steps:

1. Add the following to the `repositories` section of your `composer.json`:

    ```json
    {
      "type": "vcs",
      "url": "git@github.com:yardinternet/wp-nextcloud-intergration.git"
    }
    ```

2. Install this package with Composer:

    ```sh
    composer require yard/wp-nextcloud-intergration
    ```

3. Run the Acorn WP-CLI command to discover this package:

    ```shell
    wp acorn package:discover
    ```
   
4. Add the required fields to your .env file

    ```.env
    NEXTCLOUD_DOMAIN=https://nextcloud.domain.nl/
    WEBDAV_BASE_URI=remote.php/dav/
    WEBDAV_USER_PATH=files/user/
    WEBDAV_USERNAME=
    WEBDAV_PASSWORD=
    ```

You can publish the config file with:

```shell
wp acorn vendor:publish --provider="Yard\Nextcloud\NextcloudServiceProvider"
```

## Usage

The package should work out of the box. 
But, make sure your webserver is allowed to reach your Nextcloud instance. 

## Features

- [x] Listing remote Nextcloud files in Wordpress media library.
- [x] Checking for remote changes and automatically synchronize.
- [x] Disabled all possibility to edit or remove synced files from within Wordpress (Nextcloud is the source of truth).
- [x] Making files accessible through a facade route.
- [x] Caching the response of this route, to reduce the load on the Webdav/Nextcloud server.
- [  ] Er voor zorgen dat previews niet gecached worden...

## About us

[![banner](https://raw.githubusercontent.com/yardinternet/.github/refs/heads/main/profile/assets/small-banner-github.svg)](https://www.yard.nl/werken-bij/)
