/*!
 * SPDX-FileCopyrightText: 2026 Domain Theming contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

export interface Theme {
	variables: Record<string, string>
	css: string
}

export interface Wallpapers {
	mode: 'default' | 'selection' | 'none'
	images: string[]
	guestImage: string
	interval: number
}

export interface Domain {
	domain: string
	theme: Theme
	/** The entry in theming.domain.config.php, if there is one */
	fileTheme: Theme & { cssState: 'ok' | 'old' | 'missing' } | null
	wallpapers: Wallpapers
}

export interface Image {
	id: string
	name: string
	url: string
}

export interface Settings {
	domains: Domain[]
	images: Image[]
	maxUploadSize: number
	maxUploadSizeText: string
	deleteData: boolean
	rotatingWallpapers: {
		enabled: boolean
		importable: number
	}
}
