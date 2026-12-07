<template>
	<NcButton
		variant="tertiary"
		:aria-label="t('bbb', 'Edit')"
		:title="t('bbb', 'Edit')"
		@click="open = true">
		<template #icon>
			<Cog :size="20" />
		</template>
	</NcButton>

	<EditRoomDialog
		v-if="open"
		v-model:open="open"
		:room="room"
		:restriction="restriction"
		:updateProperty="updateProperty" />
</template>

<script setup lang="ts">
import type { Restriction, Room } from '../Common/Api.ts'

import { translate as t } from '@nextcloud/l10n'
import { ref } from 'vue'
import NcButton from '@nextcloud/vue/components/NcButton'
import Cog from 'vue-material-design-icons/Cog.vue'
import EditRoomDialog from './EditRoomDialog.vue'

// ------ Props ------
defineProps<{
	room: Room
	restriction?: Restriction
	updateProperty: (key: string, value: string | boolean | number | null) => Promise<void>
}>()

// ------ State ------
const open = ref(false)
</script>
