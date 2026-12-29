<!--
  - SPDX-FileCopyrightText: 2026 Domain Theming contributors
  - SPDX-License-Identifier: AGPL-3.0-or-later
-->

<script setup lang="ts">
import type { Image, Settings } from '../types.ts'

import { n, t } from '@nextcloud/l10n'
import { ref } from 'vue'
import NcButton from '@nextcloud/vue/components/NcButton'
import NcNoteCard from '@nextcloud/vue/components/NcNoteCard'
import { deleteImage, errorMessage, importImages, uploadImage } from '../api.ts'

const images = defineModel<Image[]>('images', { required: true })

const props = defineProps<{
	maxUploadSize: number
	maxUploadSizeText: string
	rotatingWallpapers: Settings['rotatingWallpapers']
}>()

const emit = defineEmits<{
	deleted: [id: string]
}>()

// Vue escapes the text already
const plain = { escape: false }

const input = ref<HTMLInputElement>()
const busy = ref(false)
const errors = ref<string[]>([])
const confirming = ref('')
const importable = ref(props.rotatingWallpapers.importable)

/**
 * Upload the chosen files one by one
 */
async function upload() {
	const files = [...input.value?.files ?? []]
	busy.value = true
	errors.value = []
	for (const file of files) {
		if (file.size > props.maxUploadSize) {
			errors.value.push(t('theming_domain', '{file} is larger than {size}.', { file: file.name, size: props.maxUploadSizeText }, plain))
			continue
		}
		try {
			images.value = [...images.value, await uploadImage(file)]
		} catch (e) {
			errors.value.push(file.name + ': ' + (errorMessage(e) ?? t('theming_domain', 'The upload failed.')))
		}
	}
	busy.value = false
	input.value!.value = ''
}

/**
 * Delete an image after a second click
 *
 * @param image The image
 */
async function remove(image: Image) {
	if (confirming.value !== image.id) {
		confirming.value = image.id
		return
	}
	confirming.value = ''
	try {
		await deleteImage(image.id)
		emit('deleted', image.id)
	} catch {
		errors.value = [t('theming_domain', 'Could not delete {name}.', { name: image.name }, plain)]
	}
}

/**
 * Import the wallpapers of Rotating Wallpapers
 */
async function runImport() {
	busy.value = true
	errors.value = []
	try {
		images.value = [...images.value, ...await importImages()]
		importable.value = 0
	} catch {
		errors.value = [t('theming_domain', 'Could not import the wallpapers.')]
	}
	busy.value = false
}
</script>

<template>
	<section class="library">
		<h3>{{ t('theming_domain', 'Wallpaper library') }}</h3>
		<p class="hint">
			{{ t('theming_domain', 'JPEG, PNG, WebP or GIF, up to {size} each. Everyone who knows the address of a wallpaper can open it, and photos keep details such as the place they were taken. Do not use confidential images.', { size: maxUploadSizeText }) }}
		</p>

		<NcNoteCard v-if="rotatingWallpapers.enabled" type="warning">
			{{ t('theming_domain', 'The Rotating Wallpapers app is still enabled. This app replaces it, so you can disable and remove it once you have checked the wallpapers here.') }}
		</NcNoteCard>
		<NcNoteCard v-if="importable > 0" type="info">
			<p>{{ n('theming_domain', 'Rotating Wallpapers has %n wallpaper that is not in this library yet.', 'Rotating Wallpapers has %n wallpapers that are not in this library yet.', importable) }}</p>
			<NcButton :disabled="busy" @click="runImport">
				{{ t('theming_domain', 'Import them') }}
			</NcButton>
		</NcNoteCard>

		<ul v-if="images.length > 0" class="images">
			<li v-for="image in images" :key="image.id">
				<img :src="image.url" alt="" loading="lazy">
				<span class="name" :title="image.name">{{ image.name }}</span>
				<NcButton
					:variant="confirming === image.id ? 'error' : 'tertiary'"
					:aria-label="confirming === image.id
						? t('theming_domain', 'Click again to delete {name}', { name: image.name }, plain)
						: t('theming_domain', 'Delete {name}', { name: image.name }, plain)"
					@click="remove(image)"
					@blur="confirming = ''">
					{{ confirming === image.id ? t('theming_domain', 'Click again to delete') : t('theming_domain', 'Delete') }}
				</NcButton>
			</li>
		</ul>

		<input
			ref="input"
			class="hidden"
			type="file"
			accept="image/jpeg,image/png,image/webp,image/gif"
			multiple
			@change="upload">
		<NcButton :disabled="busy" @click="input?.click()">
			{{ busy ? t('theming_domain', 'Uploading\u00A0…') : t('theming_domain', 'Upload wallpapers') }}
		</NcButton>

		<NcNoteCard v-for="error in errors" :key="error" type="error">
			{{ error }}
		</NcNoteCard>
	</section>
</template>

<style scoped>
.library {
	padding: calc(7 * var(--default-grid-baseline));
	padding-block-start: 0;
	max-width: 900px;
}

.hint {
	color: var(--color-text-maxcontrast);
	margin-block-end: calc(2 * var(--default-grid-baseline));
}

.images {
	display: flex;
	flex-wrap: wrap;
	gap: calc(3 * var(--default-grid-baseline));
	margin-block-end: calc(4 * var(--default-grid-baseline));
}

.images li {
	display: flex;
	flex-direction: column;
	gap: var(--default-grid-baseline);
	width: 180px;
}

.images img {
	width: 180px;
	height: 100px;
	object-fit: cover;
	border-radius: var(--border-radius-element);
}

.name {
	overflow: hidden;
	text-overflow: ellipsis;
	white-space: nowrap;
}

.hidden {
	display: none;
}
</style>
