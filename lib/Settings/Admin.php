<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Domain Theming contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\ThemingDomain\Settings;

use OCA\ThemingDomain\AppInfo\Application;
use OCA\ThemingDomain\Service\Domains;
use OCA\ThemingDomain\Service\ImageLibrary;
use OCA\ThemingDomain\Service\Importer;
use OCA\ThemingDomain\Service\ThemeService;
use OCA\ThemingDomain\Service\WallpaperService;
use OCP\App\IAppManager;
use OCP\AppFramework\Http\TemplateResponse;
use OCP\AppFramework\Services\IInitialState;
use OCP\Settings\ISettings;
use OCP\Util;

class Admin implements ISettings {
	public function __construct(
		private readonly IInitialState $initialState,
		private readonly Domains $domains,
		private readonly ThemeService $themeService,
		private readonly WallpaperService $wallpaperService,
		private readonly ImageLibrary $library,
		private readonly Importer $importer,
		private readonly IAppManager $appManager,
	) {
	}

	#[\Override]
	public function getForm(): TemplateResponse {
		$this->initialState->provideInitialState('settings', [
			'domains' => array_map(fn (string $domain): array => [
				'domain' => $domain,
				'theme' => $this->themeService->getSettings($domain),
				'fileTheme' => $this->themeService->getFileSettings($domain),
				'wallpapers' => $this->wallpaperService->getSettings($domain),
			], $this->domains->getAll()),
			'images' => array_map($this->library->withUrl(...), $this->library->getAll()),
			'maxUploadSize' => (int)min(ImageLibrary::MAX_SIZE, Util::uploadLimit()),
			'rotatingWallpapers' => [
				'enabled' => $this->appManager->isEnabledForAnyone('rotatingwallpapers'),
				'importable' => $this->importer->countNew(),
			],
		]);
		Util::addScript(Application::APP_ID, Application::APP_ID . '-admin');

		return new TemplateResponse(Application::APP_ID, 'admin', renderAs: TemplateResponse::RENDER_AS_BLANK);
	}

	#[\Override]
	public function getSection(): string {
		return 'theming';
	}

	#[\Override]
	public function getPriority(): int {
		return 50;
	}
}
