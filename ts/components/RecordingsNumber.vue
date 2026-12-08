<template>
	<NcLoadingIcon v-if="recordings === null" :size="20" />

	<a v-else-if="recordings.length > 0" @click.prevent="emit('toggle')">
		<span class="sort_arrow">{{ showRecordings ? '▾' : '▸' }}</span>
		{{ recordings.length }}
	</a>

	<span v-else>0</span>
</template>

<script setup lang="ts">
import type { Recording } from '../Common/Api.ts'

import NcLoadingIcon from '@nextcloud/vue/components/NcLoadingIcon'

// ------ Props ------
defineProps<{
	recordings: Recording[] | null
	showRecordings: boolean
}>()

// ------ Emits ------
const emit = defineEmits<{
	toggle: []
}>()
</script>
