# wp-nextcloud-intergration

[![Code Style](https://github.com/yardinternet/wp-nextcloud-intergration/actions/workflows/format-php.yml/badge.svg?no-cache)](https://github.com/yardinternet/wp-nextcloud-intergration/actions/workflows/format-php.yml)
[![PHPStan](https://github.com/yardinternet/wp-nextcloud-intergration/actions/workflows/phpstan.yml/badge.svg?no-cache)](https://github.com/yardinternet/wp-nextcloud-intergration/actions/workflows/phpstan.yml)
[![Tests](https://github.com/yardinternet/wp-nextcloud-intergration/actions/workflows/run-tests.yml/badge.svg?no-cache)](https://github.com/yardinternet/wp-nextcloud-intergration/actions/workflows/run-tests.yml)
[![Code Coverage Badge](https://github.com/yardinternet/wp-nextcloud-intergration/blob/badges/coverage.svg)](https://github.com/yardinternet/wp-nextcloud-intergration/actions/workflows/badges.yml)
[![Lines of Code Badge](https://github.com/yardinternet/wp-nextcloud-intergration/blob/badges/lines-of-code.svg)](https://github.com/yardinternet/wp-nextcloud-intergration/actions/workflows/badges.yml)

## Requirements

- [Sage](https://github.com/roots/sage) >= 10.0
- [Acorn](https://github.com/roots/acorn) >= 4.0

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
    WEBDAV_BASE_URI=https://nextcloud.domain.nl/remote.php/dav/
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

## About us

[![banner](https://raw.githubusercontent.com/yardinternet/.github/refs/heads/main/profile/assets/small-banner-github.svg)](https://www.yard.nl/werken-bij/)
