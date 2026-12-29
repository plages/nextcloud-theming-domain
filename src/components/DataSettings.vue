<!--
  - SPDX-FileCopyrightText: 2026 Domain Theming contributors
  - SPDX-License-Identifier: AGPL-3.0-or-later
-->

<script setup lang="ts">
import { t } from '@nextcloud/l10n'
import { ref } from 'vue'
import NcCheckboxRadioSwitch from '@nextcloud/vue/components/NcCheckboxRadioSwitch'
import NcNoteCard from '@nextcloud/vue/components/NcNoteCard'
import { saveDeleteData } from '../api.ts'

const props = defineProps<{
	deleteData: boolean
}>()

const enabled = ref(props.deleteData)
const saving = ref(false)
const failed = ref(false)

/**
 * @param value Whether to delete all data when the app is disabled or removed
 */
async function save(value: boolean) {
	saving.value = true
	failed.value = false
	try {
		await saveDeleteData(value)
		enabled.value = value
	} catch {
		failed.value = true
	}
	saving.value = false
}
</script>

<template>
	<section class="data">
		<h3>{{ t('theming_domain', 'Removing this app') }}</h3>
		<NcCheckboxRadioSwitch
			type="switch"
			:modelValue="enabled"
			:loading="saving"
			@update:modelValue="(value: unknown) => save(Boolean(value))">
			{{ t('theming_domain', 'Delete all settings and wallpapers when this app is disabled or removed') }}
		</NcCheckboxRadioSwitch>
		<p class="hint">
			{{ t('theming_domain', 'Turn this on before you remove the app for good. Upgrades of Nextcloud never delete them.') }}
		</p>
		<NcNoteCard v-if="failed" type="error">
			{{ t('theming_domain', 'Could not save this setting.') }}
		</NcNoteCard>
	</section>
</template>

<style scoped>
.data {
	padding: calc(7 * var(--default-grid-baseline));
	padding-block-start: 0;
	max-width: 900px;
}

.hint {
	color: var(--color-text-maxcontrast);
}
</style>
