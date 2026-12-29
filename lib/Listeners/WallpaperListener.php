<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Domain Theming contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\ThemingDomain\Listeners;

use OCA\ThemingDomain\AppInfo\Application;
use OCA\ThemingDomain\Service\Domains;
use OCA\ThemingDomain\Service\WallpaperService;
use OCP\AppFramework\Http\Events\BeforeLoginTemplateRenderedEvent;
use OCP\AppFramework\Http\Events\BeforeTemplateRenderedEvent;
use OCP\AppFramework\Http\TemplateResponse;
use OCP\AppFramework\Services\IInitialState;
use OCP\EventDispatcher\Event;
use OCP\EventDispatcher\IEventListener;
use OCP\IConfig;
use OCP\IURLGenerator;
use OCP\IUserSession;
use OCP\Util;

/**
 * Shows the wallpaper of the domain
 *
 * @template-implements IEventListener<BeforeLoginTemplateRenderedEvent|BeforeTemplateRenderedEvent>
 */
class WallpaperListener implements IEventListener {
	/** The layers of the Rotating Wallpapers app, in case it is still enabled */
	private const OTHER_LAYERS = '#rotatingwallpapers-bg-a,#rotatingwallpapers-bg-b';

	private bool $added = false;

	public function __construct(
		private readonly Domains $domains,
		private readonly WallpaperService $wallpaperService,
		private readonly IUserSession $userSession,
		private readonly IURLGenerator $urlGenerator,
		private readonly IInitialState $initialState,
		private readonly IConfig $config,
	) {
	}

	#[\Override]
	public function handle(Event $event): void {
		if ($event instanceof BeforeTemplateRenderedEvent) {
			// Pages of apps and the login and guest pages, not public shares or errors
			$renderAs = $event->getResponse()->getRenderAs();
			if ($renderAs !== TemplateResponse::RENDER_AS_USER && $renderAs !== TemplateResponse::RENDER_AS_GUEST) {
				return;
			}
		} elseif (!$event instanceof BeforeLoginTemplateRenderedEvent) {
			return;
		}
		if ($this->added) {
			return;
		}

		$current = $this->wallpaperService->getCurrent($this->domains->getCurrent(), !$this->userSession->isLoggedIn());
		if ($current === null) {
			return;
		}
		$this->added = true;

		if ($current['image'] === null) {
			Util::addHeader('style', [], 'html body,' . self::OTHER_LAYERS . '{'
				. 'background-color:var(--color-background-plain) !important;'
				. 'background-image:var(--image-background) !important}');
			return;
		}

		$imageUrl = $this->urlGenerator->linkToRoute(Application::APP_ID . '.Wallpaper.image', ['id' => $current['image']]);
		// The URL needs no quotes: ids only have safe characters, and addHeader() would escape quotes
		Util::addHeader('style', [], 'html body{background-image:url(' . $imageUrl . ') !important;'
			. 'background-size:cover !important;background-position:center !important}'
			. self::OTHER_LAYERS . '{display:none !important}');

		$this->initialState->provideInitialState('wallpaper', [
			'imageUrl' => $imageUrl,
			'validFor' => $current['validFor'],
			'stateUrl' => $this->urlGenerator->linkToRoute(Application::APP_ID . '.Wallpaper.state'),
		]);
		// The script asks the server for the next image. That would keep sessions alive, which some administrators
		// do not want. Without it the image changes when a page is loaded.
		if ($current['validFor'] !== 0
			&& (!$this->userSession->isLoggedIn() || $this->config->getSystemValueBool('session_keepalive', true))) {
			Util::addScript(Application::APP_ID, Application::APP_ID . '-wallpaper');
		}
	}
}
