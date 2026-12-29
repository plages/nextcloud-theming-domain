<!--
  - SPDX-FileCopyrightText: 2026 Domain Theming contributors
  - SPDX-License-Identifier: AGPL-3.0-or-later
-->
# Security policy

## Supported versions

Only the latest release gets security fixes.

## Reporting a vulnerability

Please do not open a public issue for a vulnerability.

Report it privately on GitHub: open the [Security tab](https://github.com/plages/nextcloud-theming-domain/security) of this repository and choose **Report a vulnerability**. Describe:

- the versions of this app, Nextcloud and PHP,
- how to reproduce the problem,
- what an attacker could do with it.

You will get an answer in the report, and credit in the release notes if you like.

Vulnerabilities in Nextcloud itself belong in the [Nextcloud security program](https://nextcloud.com/security/).

## What to expect from this app

- Only administrators can change settings and upload wallpapers.
- Stylesheets and wallpapers are public, because the login page needs them. Do not put confidential information in them.
- The app does not contact other servers. CSS written by the administrator can make browsers do so, for example with `url()` or `@import`.
