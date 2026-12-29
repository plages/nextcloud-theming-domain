<!--
  - SPDX-FileCopyrightText: 2026 Domain Theming contributors
  - SPDX-License-Identifier: AGPL-3.0-or-later
-->

<script setup lang="ts">
import type { Domain, Settings } from '../types.ts'

import { loadState } from '@nextcloud/initial-state'
import { t } from '@nextcloud/l10n'
import { computed, ref } from 'vue'
import NcSelect from '@nextcloud/vue/components/NcSelect'
import NcSettingsSection from '@nextcloud/vue/components/NcSettingsSection'
import DataSettings from '../components/DataSettings.vue'
import ThemeEditor from '../components/ThemeEditor.vue'
import WallpaperLibrary from '../components/WallpaperLibrary.vue'
import WallpaperSettings from '../components/WallpaperSettings.vue'

const settings = loadState<Settings>('theming_domain', 'settings')

const domains = ref(settings.domains)
const images = ref(settings.images)
const current = ref<Domain>(domains.value[0]!)

const options = computed(() => domains.value.map((domain) => ({ id: domain.domain, label: domainLabel(domain), domain })))

/**
 * @param domain The domain
 */
function domainLabel(domain: Domain) {
	return domain.domain === '*' ? t('theming_domain', 'All other domains') : domain.domain
}

/**
 * Forget a deleted image in the settings of all domains, like the server does
 *
 * @param id Id of the image
 */
function onDeleted(id: string) {
	images.value = images.value.filter((image) => image.id !== id)
	for (const { wallpapers } of domains.value) {
		wallpapers.images = wallpapers.images.filter((image) => image !== id)
		if (wallpapers.guestImage === id) {
			wallpapers.guestImage = ''
		}
	}
}
</script>

<template>
	<div>
		<NcSettingsSection
			:name="t('theming_domain', 'Domain theming')"
			:description="t('theming_domain', 'Give each domain its own colors, CSS and wallpapers. Domains without their own settings use those of \u201CAll other domains\u201D.')">
			<NcSelect
				class="domain"
				:modelValue="options.find(({ domain }) => domain === current)"
				:options="options"
				:clearable="false"
				:inputLabel="t('theming_domain', 'Domain')"
				@update:modelValue="(option: { domain: Domain }) => current = option.domain" />

			<ThemeEditor
				:key="'theme-' + current.domain"
				:domain="current"
				@saved="(theme) => current.theme = theme" />
			<WallpaperSettings
				:key="'wallpapers-' + current.domain"
				:domain="current"
				:images="images"
				@change="(wallpapers) => current.wallpapers = wallpapers" />
		</NcSettingsSection>

		<WallpaperLibrary
			v-model:images="images"
			:maxUploadSize="settings.maxUploadSize"
			:maxUploadSizeText="settings.maxUploadSizeText"
			:rotatingWallpapers="settings.rotatingWallpapers"
			@deleted="onDeleted" />

		<DataSettings :deleteData="settings.deleteData" />
	</div>
</template>

<style scoped>
.domain {
	display: block;
	max-width: 400px;
	margin-block-end: calc(4 * var(--default-grid-baseline)) !important;
}
</style>
