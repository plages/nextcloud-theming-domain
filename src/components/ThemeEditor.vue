<!--
  - SPDX-FileCopyrightText: 2026 Domain Theming contributors
  - SPDX-License-Identifier: AGPL-3.0-or-later
-->

<script setup lang="ts">
import type { Domain, Theme } from '../types.ts'

import { t } from '@nextcloud/l10n'
import { computed, ref } from 'vue'
import NcButton from '@nextcloud/vue/components/NcButton'
import NcNoteCard from '@nextcloud/vue/components/NcNoteCard'
import NcTextArea from '@nextcloud/vue/components/NcTextArea'
import NcTextField from '@nextcloud/vue/components/NcTextField'
import { errorMessage, saveTheme } from '../api.ts'

const props = defineProps<{
	domain: Domain
}>()

const emit = defineEmits<{
	saved: [theme: Theme]
}>()

// Vue escapes the text already
const plain = { escape: false }

const placeholder = '#header {\n\tbackground-color: #00679e;\n}'

const rows = ref(Object.entries(props.domain.theme.variables).map(([name, value]) => ({ name, value })))
const css = ref(props.domain.theme.css)
const status = ref<'' | 'saving' | 'saved' | 'error'>('')
const error = ref('')

const fileVariables = computed(() => Object.entries(props.domain.fileTheme?.variables ?? {}))

const examples = [
	['--color-primary-element', '#00679e'],
	['--color-main-background', '#ffffff'],
	['--image-background', 'url(\'/path/to/image.jpg\')'],
	['--color-background-plain', '#00679e'],
]

/**
 * Add an empty variable
 */
function addRow() {
	rows.value.push({ name: '--', value: '' })
}

/**
 * Save the variables and CSS
 */
async function save() {
	status.value = 'saving'
	const variables = Object.fromEntries(rows.value
		.filter(({ name, value }) => name.trim() !== '--' || value.trim() !== '')
		.map(({ name, value }) => [name.trim(), value.trim()]))
	try {
		await saveTheme(props.domain.domain, { variables, css: css.value })
		emit('saved', { variables, css: css.value })
		status.value = 'saved'
	} catch (e) {
		error.value = errorMessage(e) ?? t('theming_domain', 'Could not save the theme.')
		status.value = 'error'
	}
}
</script>

<template>
	<section class="theme">
		<h3>{{ t('theming_domain', 'Colors and CSS') }}</h3>
		<p class="hint">
			{{ t('theming_domain', 'Override the CSS variables of Nextcloud, for example:') }}
			<template v-for="([name, value], index) in examples" :key="name">
				<code>{{ name }}: {{ value }}</code><template v-if="index < examples.length - 1">
					,
				</template>
			</template>
		</p>

		<ul class="variables">
			<li v-for="(row, index) in rows" :key="index">
				<NcTextField v-model="row.name" :label="t('theming_domain', 'Variable')" />
				<NcTextField v-model="row.value" :label="t('theming_domain', 'Value')" />
				<NcButton
					variant="tertiary"
					:aria-label="t('theming_domain', 'Remove {name}', { name: row.name }, plain)"
					@click="rows.splice(index, 1)">
					{{ t('theming_domain', 'Remove') }}
				</NcButton>
			</li>
		</ul>
		<NcButton @click="addRow">
			{{ t('theming_domain', 'Add variable') }}
		</NcButton>

		<NcTextArea
			v-model="css"
			class="css"
			resize="vertical"
			:label="t('theming_domain', 'Additional CSS')"
			:placeholder="placeholder" />

		<NcNoteCard v-if="domain.fileTheme" type="info">
			<p>{{ t('theming_domain', 'theming.domain.config.php also has settings for this domain. They win where both set something.') }}</p>
			<ul v-if="fileVariables.length > 0" class="file">
				<li v-for="[name, value] in fileVariables" :key="name">
					<code>{{ name }}: {{ value }}</code>
				</li>
			</ul>
			<p v-if="domain.fileTheme.css">
				{{ t('theming_domain', 'CSS file: {file}', { file: domain.fileTheme.css }, plain) }}
			</p>
		</NcNoteCard>
		<NcNoteCard v-if="domain.fileTheme?.cssState === 'old'" type="warning">
			{{ t('theming_domain', 'This CSS file is in the folder of this app, which updates replace. Move it to the config folder of Nextcloud and change its path in theming.domain.config.php. If the file is gone, the app uses the copy from the last upgrade.') }}
		</NcNoteCard>
		<NcNoteCard v-if="domain.fileTheme?.cssState === 'missing'" type="warning">
			{{ t('theming_domain', 'This CSS file does not exist or its name does not end with .css.') }}
		</NcNoteCard>

		<NcNoteCard v-if="status === 'error'" type="error">
			{{ error }}
		</NcNoteCard>
		<div class="actions">
			<NcButton variant="primary" :disabled="status === 'saving'" @click="save">
				{{ t('theming_domain', 'Save colors and CSS') }}
			</NcButton>
			<span class="status" role="status">
				<template v-if="status === 'saved'">{{ t('theming_domain', 'Saved') }}</template>
			</span>
		</div>
	</section>
</template>

<style scoped>
.theme {
	max-width: 900px;
	margin-block-end: calc(8 * var(--default-grid-baseline));
}

.hint {
	color: var(--color-text-maxcontrast);
	margin-block-end: calc(2 * var(--default-grid-baseline));
}

.variables li {
	display: flex;
	align-items: flex-end;
	gap: calc(2 * var(--default-grid-baseline));
	margin-block-end: calc(2 * var(--default-grid-baseline));
}

.variables li > :not(button) {
	flex: 1 1 0;
	min-width: 0;
}

.variables li > button {
	flex-shrink: 0;
}

.css {
	margin-block: calc(4 * var(--default-grid-baseline));
	font-family: var(--font-face-monospace, monospace);
}

.css :deep(textarea) {
	min-height: 8em;
	font-family: inherit;
}

.file {
	margin-block: var(--default-grid-baseline);
}

.actions {
	display: flex;
	align-items: center;
	gap: calc(2 * var(--default-grid-baseline));
}

.status {
	color: var(--color-text-maxcontrast);
}
</style>
