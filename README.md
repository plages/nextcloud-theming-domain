<!--
  - SPDX-FileCopyrightText: 2024 Michael Epstein <mepstein@live.cl>
  - SPDX-License-Identifier: AGPL-3.0-or-later
-->
# Domain Theming

Customizes the appearance of **Nextcloud** according to the trusted domain from which it is being accessed: colors and other CSS variables, additional CSS, and rotating wallpapers.

This is a fork of [mediabox-cl/nextcloud-theming-domain](https://github.com/mediabox-cl/nextcloud-theming-domain).

| | Supported |
|---|---|
| Nextcloud | 33 – 35 |
| PHP | 8.2 – 8.5 (Nextcloud 35 itself requires 8.3 or newer) |

## Installation

Install **Domain Theming** from the app store of your Nextcloud if this version is available there. Otherwise clone this repository into an apps directory of your Nextcloud. The folder must be called `theming_domain`:

```bash
cd /var/www/nextcloud/apps/
git clone https://github.com/plages/nextcloud-theming-domain theming_domain
cd ..
sudo -u www-data php occ app:enable theming_domain
```

### Upgrading from 35.1 or older with Rotating Wallpapers

Version 35.2.0 has its own wallpaper library and no longer needs the [Rotating Wallpapers](https://apps.nextcloud.com/apps/rotatingwallpapers) app. When you upgrade:

- The wallpapers of Rotating Wallpapers are copied into the library of this app. They keep their names in the settings, so every domain keeps its selection.
- Domains that used "the settings of Rotating Wallpapers" now use those of **All other domains**, which get all wallpapers, the guest wallpaper and the interval of Rotating Wallpapers.

Check the wallpapers in **Administration settings → Theming**, then disable and remove Rotating Wallpapers. If you add wallpapers to Rotating Wallpapers later, the settings page offers to import them.

### Upgrading from 35.2 or older with CSS files

CSS files used to be in the `css` folder of this app, which updates from the app store replace. Move them **before you update**, for example to `config/theming_domain/`, and change `css` in `theming.domain.config.php` to the full path as shown [below](#configuration-file).

If you update with `git pull` or keep the `css` folder yourself, the old paths keep working: every upgrade copies the files it finds there, and the app uses the copy once a file is gone. The app store deletes the folder before this app can copy anything.

### Upgrading from 33.0.0 or older

- Your existing `config/theming.domain.config.php` keeps working. The app no longer creates this file for you on a new installation.
- Nextcloud no longer uses the variable `--image-background-default` that older versions of this README showed. Use `--image-background` instead.

## Colors and CSS

Go to **Administration settings → Theming → Domain theming**, choose a domain and set CSS variables and additional CSS. **All other domains** applies to every domain that has no settings of its own, here or in the configuration file.

Nextcloud's own variables are a good start, for example `--color-primary-element`, `--color-main-background`, `--color-background-plain` and `--image-background`. Use your browser's developer tools to find more.

## Configuration file

You can also, or instead, configure domains in a file. Where the file and the settings page both set something, the file wins: the settings page shows those values. Create the file `theming.domain.config.php` in the `config` directory of Nextcloud. The keys are the domains as listed in `trusted_domains` in `config.php`, including the port if there is one.

```php
<?php

$CONFIG = [
    'theming_domain' => [
        'cloud.example.com' => [
            'version' => 1,
            'variables' => [
                '--color-primary-element' => '#00679e',
                '--image-background' => "url('/apps/theming/img/background/tommy-chau-already.jpg')",
            ],
            'css' => __DIR__ . '/theming_domain/cloud.example.com.css',
        ],
        'cloud.example.org' => [
            'version' => 355,
            // ...
        ],
    ],
];
```

All keys are optional:

| Key | Type | Description |
|---|---|---|
| `version` | integer or string | No longer needed: the address of the CSS changes with its content. |
| `variables` | array | CSS variables to override in `:root`. |
| `css` | string | Full path to a CSS file. The name must end with `.css`. |

`__DIR__` is the `config` directory of Nextcloud, so the example uses the file `config/theming_domain/cloud.example.com.css`. The web server must be able to read it. Everyone can read the content of the CSS file, like any other stylesheet.

The key `*` configures all other domains.

## Wallpapers

1. Upload wallpapers in **Administration settings → Theming → Wallpaper library**. JPEG, PNG, WebP and GIF are supported.
2. Choose a domain under **Domain theming → Wallpapers**:
   - **Same as all other domains**: the default. For **All other domains** this option is called **Do not change the background**: Nextcloud then shows its own background.
   - **Rotate a selection of wallpapers**: select the wallpapers, how often they change (from every 15 seconds to every day) and optionally one wallpaper for guests and the login page.
   - **No wallpapers, use the background of the theme**: shows `--image-background` and `--color-background-plain` of the domain.

Good to know:

- Every visitor sees the same wallpaper at the same time; the order is shuffled again every round. Browsers fade to the next wallpaper. If the user prefers reduced motion, or if `session_keepalive` is off in `config.php`, the wallpaper only changes when a page is loaded.
- Domains with a wildcard in `trusted_domains` are not listed. Add the full domain to `theming.domain.config.php` to configure it.
- Everyone who knows the address of a wallpaper can open it, on every domain. Do not use confidential images, and mind that photos can contain the place where they were taken.
- The wallpapers are stored in the app data of Nextcloud (`appdata_<instanceid>/theming_domain/wallpapers`).

## Removing the app

Nextcloud does not tell apps whether they are being removed or only disabled. So this app keeps its settings and wallpapers, unless you turn on **Delete all settings and wallpapers when this app is disabled or removed** in **Administration settings → Theming** first. Upgrades of Nextcloud that disable the app never delete them.

Your own files, `theming.domain.config.php` and the CSS files, are never deleted.

## Privacy

The app stores no personal data and does not contact other servers.

## Development

```bash
composer install
composer run cs:check
composer run psalm
composer run test:unit

npm ci
npm run lint
npm run typecheck
npm run build
```

The built script in `js` is part of the repository, so the app can be installed with `git clone`. Run the build on Linux or macOS: the license plugin of `@nextcloud/vite-config` 2.5.4 hangs on Windows.

### Release

1. Set the version in `appinfo/info.xml`, `package.json` and `package-lock.json`, and add it to `CHANGELOG.md`.
2. Run the checks and the build above, commit and tag.
3. Export the files of the app without the development files:

   ```bash
   mkdir -p build && git archive --prefix=theming_domain/ HEAD | tar -x -C build
   ```

4. Sign them with the key and certificate of the app, then pack them:

   ```bash
   php /path/to/nextcloud/occ integrity:sign-app \
       --privateKey="$HOME/.nextcloud/certificates/theming_domain.key" \
       --certificate="$HOME/.nextcloud/certificates/theming_domain.crt" \
       --path="$PWD/build/theming_domain"
   tar -czf build/theming_domain.tar.gz -C build theming_domain
   ```

5. Attach the archive to a GitHub release and upload it to the [app store](https://nextcloudappstore.readthedocs.io/en/latest/developer.html).

## Security

See [SECURITY.md](SECURITY.md) for how to report a vulnerability.

## Thanks to

- Michael Epstein, the author of the original app.
- Ole Am, the author of Rotating Wallpapers, which the wallpapers of this app are based on.
- The **Nextcloud** community and developers.
