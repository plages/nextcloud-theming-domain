<!--
  - SPDX-FileCopyrightText: 2026 Domain Theming contributors
  - SPDX-License-Identifier: AGPL-3.0-or-later
-->

<script setup lang="ts">
import type { Domain, Image, Wallpapers } from '../types.ts'

import { n, t } from '@nextcloud/l10n'
import { computed, ref } from 'vue'
import NcCheckboxRadioSwitch from '@nextcloud/vue/components/NcCheckboxRadioSwitch'
import NcNoteCard from '@nextcloud/vue/components/NcNoteCard'
import NcRadioGroup from '@nextcloud/vue/components/NcRadioGroup'
import NcSelect from '@nextcloud/vue/components/NcSelect'
import { saveWallpapers } from '../api.ts'

const props = defineProps<{
	domain: Domain
	images: Image[]
}>()

const emit = defineEmits<{
	change: [wallpapers: Wallpapers]
}>()

const status = ref<'' | 'saving' | 'saved' | 'error'>('')
const settings = computed(() => props.domain.wallpapers)
const isOthers = computed(() => props.domain.domain === '*')

const presets = [
	{ value: 15, label: t('theming_domain', 'Every 15 seconds') },
	{ value: 30, label: t('theming_domain', 'Every 30 seconds') },
	{ value: 60, label: t('theming_domain', 'Every minute') },
	{ value: 300, label: t('theming_domain', 'Every 5 minutes') },
	{ value: 1800, label: t('theming_domain', 'Every 30 minutes') },
	{ value: 3600, label: t('theming_domain', 'Every hour') },
	{ value: 10800, label: t('theming_domain', 'Every 3 hours') },
	{ value: 86400, label: t('theming_domain', 'Every day') },
]

const intervals = computed(() => {
	const seconds = settings.value.interval
	// Other intervals can be set with the API
	return presets.some(({ value }) => value === seconds)
		? presets
		: [...presets, { value: seconds, label: n('theming_domain', 'Every %n second', 'Every %n seconds', seconds) }]
})

const guestImages = computed(() => [
	{ value: '', label: t('theming_domain', 'Same as for users') },
	...props.images.map(({ id, name }) => ({ value: id, label: name })),
])

let queue = Promise.resolve()

/**
 * Change and save the settings, after any request that is still running
 *
 * @param change The settings to change
 */
function update(change: Partial<Wallpapers>) {
	const copy = { ...settings.value, ...change }
	emit('change', copy)
	status.value = 'saving'
	queue = queue.then(async () => {
		try {
			await saveWallpapers(props.domain.domain, copy)
			status.value = 'saved'
		} catch {
			status.value = 'error'
		}
	})
}

/**
 * @param id Id of the image
 * @param selected Whether to rotate the image
 */
function toggleImage(id: string, selected: boolean) {
	const others = settings.value.images.filter((image) => image !== id)
	update({ images: selected ? [...others, id] : others })
}
</script>

<template>
	<section>
		<h3>{{ t('theming_domain', 'Wallpapers') }}</h3>
		<NcRadioGroup
			class="field"
			:modelValue="settings.mode"
			:label="t('theming_domain', 'Wallpapers')"
			hideLabel
			@update:modelValue="(mode: unknown) => update({ mode: mode as Wallpapers['mode'] })">
			<NcCheckboxRadioSwitch type="radio" value="default">
				<template v-if="isOthers">
					{{ t('theming_domain', 'Do not change the background') }}
				</template>
				<template v-else>
					{{ t('theming_domain', 'Same as all other domains') }}
				</template>
			</NcCheckboxRadioSwitch>
			<NcCheckboxRadioSwitch type="radio" value="selection">
				{{ t('theming_domain', 'Rotate a selection of wallpapers') }}
			</NcCheckboxRadioSwitch>
			<NcCheckboxRadioSwitch type="radio" value="none">
				{{ t('theming_domain', 'No wallpapers, use the background of the theme') }}
			</NcCheckboxRadioSwitch>
		</NcRadioGroup>

		<template v-if="settings.mode === 'selection'">
			<NcNoteCard v-if="images.length === 0" type="info">
				{{ t('theming_domain', 'Upload wallpapers below first.') }}
			</NcNoteCard>
			<template v-else>
				<fieldset class="field">
					<legend>{{ t('theming_domain', 'Wallpapers to rotate') }}</legend>
					<ul class="images">
						<li v-for="image in images" :key="image.id">
							<NcCheckboxRadioSwitch
								:modelValue="settings.images.includes(image.id)"
								@update:modelValue="(selected: unknown) => toggleImage(image.id, Boolean(selected))">
								<span class="name">{{ image.name }}</span>
							</NcCheckboxRadioSwitch>
							<img :src="image.url" alt="" loading="lazy">
						</li>
					</ul>
				</fieldset>
				<NcNoteCard v-if="settings.images.length === 0" type="warning">
					<template v-if="isOthers">
						{{ t('theming_domain', 'Select at least one wallpaper. Until then the background is not changed.') }}
					</template>
					<template v-else>
						{{ t('theming_domain', 'Select at least one wallpaper. Until then this domain uses the wallpapers of all other domains.') }}
					</template>
				</NcNoteCard>
				<NcSelect
					class="field select"
					:modelValue="intervals.find(({ value }) => value === settings.interval)"
					:options="intervals"
					:clearable="false"
					:searchable="false"
					:inputLabel="t('theming_domain', 'Change the wallpaper')"
					@update:modelValue="(option: { value: number }) => update({ interval: option.value })" />
				<NcSelect
					class="field select"
					:modelValue="guestImages.find(({ value }) => value === settings.guestImage) ?? guestImages[0]"
					:options="guestImages"
					:clearable="false"
					:inputLabel="t('theming_domain', 'Wallpaper for guests and the login page')"
					@update:modelValue="(option: { value: string }) => update({ guestImage: option.value })" />
			</template>
		</template>

		<NcNoteCard v-if="status === 'error'" type="error">
			{{ t('theming_domain', 'Could not save the wallpapers.') }}
		</NcNoteCard>
		<p class="status" role="status">
			<template v-if="status === 'saving'">
				{{ t('theming_domain', 'Saving\u00A0…') }}
			</template>
			<template v-else-if="status === 'saved'">
				{{ t('theming_domain', 'Saved') }}
			</template>
		</p>
	</section>
</template>

<style scoped>
.field {
	margin-block-end: calc(4 * var(--default-grid-baseline));
	max-width: 900px;
}

.field.select {
	display: block;
	margin-block-end: calc(4 * var(--default-grid-baseline)) !important;
	max-width: 400px;
}

.images {
	display: flex;
	flex-wrap: wrap;
	gap: calc(2 * var(--default-grid-baseline));
}

.images li {
	width: 180px;
}

.name {
	overflow: hidden;
	text-overflow: ellipsis;
	white-space: nowrap;
	max-width: 140px;
	display: inline-block;
}

.images img {
	display: block;
	width: 180px;
	height: 100px;
	object-fit: cover;
	border-radius: var(--border-radius-element);
}

.status {
	min-height: var(--default-line-height);
	color: var(--color-text-maxcontrast);
}
</style>
