/*!
 * SPDX-FileCopyrightText: 2026 Domain Theming contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

import { loadState } from '@nextcloud/initial-state'

interface State {
	imageUrl: string | null
	validUntil: number
}

const { imageUrl, validUntil, stateUrl } = loadState<State & { stateUrl: string }>('theming_domain', 'wallpaper')

// Two layers behind the page, the new image fades in on top of the old one
const layers = [0, 1].map((index) => {
	const layer = document.createElement('div')
	layer.className = 'theming-domain-wallpaper'
	layer.style.opacity = index === 0 ? '1' : '0'
	document.body.prepend(layer)
	return layer
})
const style = document.createElement('style')
style.textContent = `.theming-domain-wallpaper {
	position: fixed;
	inset: 0;
	z-index: -1;
	pointer-events: none;
	background: var(--color-background-plain) center / cover no-repeat;
	transition: opacity 1s ease-in-out;
}
@media (prefers-reduced-motion: reduce) {
	.theming-domain-wallpaper { transition: none; }
}`
document.head.append(style)

let front = 0
let current = imageUrl
let expires = validUntil
let timer: number | undefined

layers[0]!.style.backgroundImage = `url("${imageUrl}")`

/**
 * Fade to an image once it is loaded
 *
 * @param url URL of the image, null for the background of the theme
 */
function show(url: string | null) {
	if (url === current) {
		return
	}
	const fade = () => {
		const next = layers[1 - front]!
		next.style.backgroundImage = url === null ? 'var(--image-background)' : `url("${url}")`
		next.style.opacity = '1'
		layers[front]!.style.opacity = '0'
		front = 1 - front
		current = url
	}
	if (url === null) {
		fade()
		return
	}
	const image = new Image()
	image.onload = fade
	image.src = url
}

/**
 * Get the current wallpaper and wait for the next
 */
async function update() {
	try {
		const response = await fetch(stateUrl, { headers: { Accept: 'application/json' } })
		const state = await response.json() as State
		show(state.imageUrl)
		expires = state.validUntil
	} catch {
		// Try again in a minute
		expires = Date.now() / 1000 + 60
	}
	schedule()
}

/**
 * Wait until the current image expires, but not in tabs nobody sees
 */
function schedule() {
	window.clearTimeout(timer)
	if (expires === 0 || document.hidden) {
		return
	}
	// A little later, so the server has moved on as well
	timer = window.setTimeout(update, Math.max(1000, expires * 1000 - Date.now() + 500))
}

document.addEventListener('visibilitychange', () => {
	if (!document.hidden && expires !== 0 && expires * 1000 <= Date.now()) {
		update()
	} else {
		schedule()
	}
})

// The page and its background are already there, so the body background is no longer needed
document.body.style.setProperty('background-image', 'none', 'important')
schedule()
