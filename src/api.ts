/*!
 * SPDX-FileCopyrightText: 2026 Domain Theming contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

import type { Image, Theme, Wallpapers } from './types.ts'

import axios, { isAxiosError } from '@nextcloud/axios'
import { generateOcsUrl } from '@nextcloud/router'

const url = (path: string) => generateOcsUrl('apps/theming_domain/api/v1/' + path)

/**
 * Get the message of a failed request
 *
 * @param error The error of the request
 */
export function errorMessage(error: unknown): string | undefined {
	return isAxiosError(error) ? error.response?.data?.ocs?.data?.error : undefined
}

/**
 * @param domain The domain
 * @param theme The theme
 */
export async function saveTheme(domain: string, theme: Theme) {
	await axios.put(url('theme'), { domain, ...theme })
}

/**
 * @param domain The domain
 * @param wallpapers The wallpaper settings
 */
export async function saveWallpapers(domain: string, wallpapers: Wallpapers) {
	await axios.put(url('wallpapers'), { domain, ...wallpapers })
}

/**
 * @param file The image
 */
export async function uploadImage(file: File): Promise<Image> {
	const form = new FormData()
	form.append('image', file)
	const response = await axios.post(url('images'), form)
	return response.data.ocs.data
}

/**
 * @param id Id of the image
 */
export async function deleteImage(id: string) {
	await axios.delete(url('images/' + encodeURIComponent(id)))
}

/**
 * @param enabled Whether to delete all data when the app is disabled or removed
 */
export async function saveDeleteData(enabled: boolean) {
	await axios.put(url('delete-data'), { enabled })
}

/**
 * Import the wallpapers of Rotating Wallpapers
 */
export async function importImages(): Promise<Image[]> {
	const response = await axios.post(url('images/import'))
	return response.data.ocs.data
}
