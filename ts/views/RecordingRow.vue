<template>
	<tr>
		<td class="start icon-col">
			<NcButton
				variant="tertiary"
				:href="recording.url"
				target="_blank"
				rel="noopener noreferrer"
				:aria-label="t('bbb', 'Open recording')"
				:title="t('bbb', 'Open recording')">
				<template #icon>
					<OpenInNew :size="20" />
				</template>
			</NcButton>
		</td>
		<td class="share icon-col">
			<NcButton
				variant="tertiary"
				:aria-label="t('bbb', 'Copy to clipboard')"
				:title="t('bbb', 'Copy to clipboard')"
				@click="copyToClipboard(recording.url)">
				<template #icon>
					<ContentCopy :size="20" />
				</template>
			</NcButton>
		</td>
		<td class="icon-col">
			<NcButton
				variant="tertiary"
				:aria-label="t('bbb', 'Save as file')"
				:title="t('bbb', 'Save as file')"
				@click="emit('store', recording)">
				<template #icon>
					<LinkVariantPlus :size="20" />
				</template>
			</NcButton>
		</td>
		<td>
			{{ new Date(recording.startTime).toLocaleString() }}
		</td>
		<td>
			{{ recording.length === 0 ? '< 1 min' : `${recording.length} min` }}
		</td>
		<td>
			{{ n('bbb', '%n participant', '%n participants', recording.participants) }}
		</td>
		<td>
			{{ recording.type }}
		</td>
		<td>
			<NcCheckboxRadioSwitch
				v-if="isAdmin"
				:modelValue="recording.state === 'published'"
				@update:modelValue="emit('publish', recording, $event)">
				{{ t('bbb', 'Published') }}
			</NcCheckboxRadioSwitch>
		</td>
		<td class="remove icon-col">
			<NcButton
				v-if="isAdmin"
				variant="tertiary"
				:aria-label="t('bbb', 'Delete')"
				:title="t('bbb', 'Delete')"
				@click="emit('delete', recording)">
				<template #icon>
					<TrashCanOutline :size="20" />
				</template>
			</NcButton>
		</td>
	</tr>
</template>

<script setup lang="ts">
import type { Recording } from '../Common/Api.ts'

import { n, translate as t } from '@nextcloud/l10n'
import NcButton from '@nextcloud/vue/components/NcButton'
import NcCheckboxRadioSwitch from '@nextcloud/vue/components/NcCheckboxRadioSwitch'
import ContentCopy from 'vue-material-design-icons/ContentCopy.vue'
import LinkVariantPlus from 'vue-material-design-icons/LinkVariantPlus.vue'
import OpenInNew from 'vue-material-design-icons/OpenInNew.vue'
import TrashCanOutline from 'vue-material-design-icons/TrashCanOutline.vue'
import { copyToClipboard } from '../Common/Clipboard.ts'

// ------ Props ------
defineProps<{
	recording: Recording
	isAdmin: boolean
}>()

// ------ Emits ------
const emit = defineEmits<{
	delete: [recording: Recording]
	store: [recording: Recording]
	publish: [recording: Recording, publish: boolean]
}>()
</script>
