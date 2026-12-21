## 35.2.0

- Wallpapers are now part of this app: it has its own wallpaper library and no longer needs the Rotating Wallpapers app. When you upgrade, its wallpapers and settings are imported. Afterwards you can remove Rotating Wallpapers.
- Colors, CSS variables and additional CSS can be set per domain on the settings page. The configuration file keeps working and wins where both set something.
- **All other domains** sets the theme and wallpapers of all domains without their own settings, also in the configuration file with the key `*`.
- The address of the stylesheet changes with its content, so `version` in the configuration file is no longer needed.

## 35.1.1

- Wallpapers can also change every 15 seconds, every 30 seconds or every minute.

## 35.1.0

- Every domain can have its own wallpapers if the [Rotating Wallpapers](https://apps.nextcloud.com/apps/rotatingwallpapers) app is enabled. See the administration settings, section "Theming".

## 35.0.0

- Compatible with Nextcloud 34 and 35 and with PHP 8.4 and 8.5. Nextcloud 31 and 32 are end of life and no longer supported.
- The theme now also applies to the two-factor authentication page.
- The app no longer writes `theming.domain.config.php` on installation, as this needed a private Nextcloud API. Existing files keep working.
- Use PHP attributes instead of annotations and `routes.php`.

## 33.0.0

- Bump version to 33.0.0 and max-version to 33 to make it compatible with Nextcloud 33+.
- Remove SCSS support because Nextcloud 33 remove ScssPhp package.
- Replace scss variable with scc.

## 31.0.1

- Initial release
