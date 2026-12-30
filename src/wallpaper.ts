/*!
 * SPDX-FileCopyrightText: 2026 Domain Theming contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

import { loadState } from '@nextcloud/initial-state'

interface State {
	imageUrl: string | null
	/** Seconds until the wallpaper changes, 0 if it never does */
	validFor: number
}

const { imageUrl, validFor, stateUrl } = loadState<State & { stateUrl: string }>('theming_domain', 'wallpaper')

// Two layers behind the page, the new image fades in on top of the old one
const layers = [0, 1].map(() => {
	const layer = document.createElement('div')
	layer.className = 'theming-domain-wallpaper'
	document.body.prepend(layer)
	return layer
})
const style = document.createElement('style')
style.textContent = `.theming-domain-wallpaper {
	position: fixed;
	inset: 0;
	z-index: -2;
	pointer-events: none;
	background: var(--color-background-plain) center / cover no-repeat;
}`
document.head.append(style)

// For these users the wallpaper only changes when a page is loaded
const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)')
reducedMotion.addEventListener('change', () => schedule())

let front = 0
let current = imageUrl
let expires = getExpiry(validFor)
let timer: number | undefined

layers[0]!.style.backgroundImage = `url("${imageUrl}")`
layers[0]!.style.zIndex = '-1'

/**
 * Get the time to ask for the next wallpaper, on the clock of this device
 *
 * @param seconds Seconds until the wallpaper changes, 0 if it never does
 */
function getExpiry(seconds: number) {
	// A little later so the server has moved on as well, and not all visitors at the same moment
	return seconds > 0 ? Date.now() + seconds * 1000 + 500 + Math.random() * 1500 : 0
}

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
		// The old image stays below at full opacity, so nothing shines through
		layers[front]!.style.zIndex = '-2'
		next.style.zIndex = '-1'
		next.animate([{ opacity: 0 }, { opacity: 1 }], { duration: 1000, easing: 'ease-in-out' })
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
		if (!response.ok) {
			throw new Error(response.statusText)
		}
		const state = await response.json() as State
		show(state.imageUrl)
		expires = getExpiry(state.validFor)
	} catch {
		// Try again in a minute
		expires = getExpiry(60)
	}
	schedule()
}

/**
 * Wait until the current image expires, but not in tabs nobody sees
 */
function schedule() {
	window.clearTimeout(timer)
	if (expires === 0 || document.hidden || reducedMotion.matches) {
		return
	}
	timer = window.setTimeout(update, Math.max(1000, expires - Date.now()))
}

document.addEventListener('visibilitychange', () => {
	if (!document.hidden && !reducedMotion.matches && expires !== 0 && expires <= Date.now()) {
		update()
	} else {
		schedule()
	}
})

// The layers replace the background of the body. On the login page it would cover them, also its color.
document.body.style.setProperty('background', 'none', 'important')
schedule()
