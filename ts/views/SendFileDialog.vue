<template>
	<NcDialog
		v-model:open="opened"
		dialogClasses="bbb-send-file-dialog"
		size="normal"
		:name="t('bbb', 'Send to BigBlueButton')">
		<NcLoadingIcon
			v-if="loading"
			:size="32"
			:name="t('bbb', 'Loading…')" />
		<div v-else class="send-file__content">
			<p>
				{{ t('bbb', 'Please select the room in which you like to use the file "{filename}".', { filename }, undefined, { escape: false }) }}
			</p>
			<p class="note">
				{{ t('bbb', 'Only rooms for which you are one of the administrators will be displayed.') }}
			</p>
			<div class="send-file__content__container">
				<table v-if="rooms.length > 0" class="send-file__content__table">
					<tr v-for="room in rooms" :key="room.id">
						<td>
							<NcButton
								:variant="room.running ? 'success' : 'primary'"
								@click="sendFileToRoom(room.uid)">
								{{ room.running ? t('bbb', 'Send to') : t('bbb', 'Start with') }}
							</NcButton>
						</td>
						<td>{{ room.name }}</td>
					</tr>
				</table>
				<p v-else>
					{{ t('bbb', 'No rooms available!') }}
				</p>
			</div>
		</div>
		<template #actions>
			<NcButton variant="tertiary" @click="opened = false">
				{{ t('bbb', 'Close') }}
			</NcButton>
		</template>
	</NcDialog>
</template>

<script setup lang="ts">
import type { Room } from '../Common/Api.ts'

import { showError } from '@nextcloud/dialogs'
import { translate as t } from '@nextcloud/l10n'
import { onMounted, ref, watch } from 'vue'
import NcButton from '@nextcloud/vue/components/NcButton'
import NcDialog from '@nextcloud/vue/components/NcDialog'
import NcLoadingIcon from '@nextcloud/vue/components/NcLoadingIcon'
import { api, Permission } from '../Common/Api.ts'
import { logger } from '../Common/logger.ts'
import { sendFileToBBB } from '../Common/SendFile.ts'

// ------ Props ------
const props = defineProps<{
	fileId: number
	filename: string
}>()

// ------ Emits ------
const emit = defineEmits<{
	close: []
}>()

// ------ State ------
const opened = ref(true)
const loading = ref(true)
const rooms = ref<Room[]>([])

// ------ Watchers ------
watch(opened, (isOpen) => {
	if (!isOpen) {
		emit('close')
	}
})

// ------ Lifecycle ------
onMounted(async () => {
	try {
		const allRooms = await api.getRooms()
		rooms.value = allRooms.filter((room) => room.permission === Permission.Admin)
	} catch (err) {
		logger.warn('Could not load rooms', { error: err })
		showError(t('bbb', 'Server error'))
	} finally {
		loading.value = false
	}
})

// ------ Methods ------
/**
 * Send the file to the selected room and close the dialog.
 *
 * @param roomUid - Uid of the room
 */
async function sendFileToRoom(roomUid: string) {
	loading.value = true
	try {
		await sendFileToBBB(props.fileId, props.filename, roomUid)
		opened.value = false
	} catch {
		showError(t('bbb', 'An error occurred while sending the file to the room.'))
	} finally {
		loading.value = false
	}
}
</script>

<style scoped lang="scss">
.send-file__title {
	margin: 0;
}
.send-file__info {
	margin: 0 0 0.5rem 0;
	word-break: break-all;
}
.nc-btn {
	min-width: 96px;
}
.send-file__content {
	margin-top: 1rem;

	&__table {
		width: 100%;
		margin-top: 1em;
		td {
			padding: 0.2rem;
		}
	}

	&__container {
		width: 80%;
		margin-right: auto;
		margin-left: auto;
		max-height: 400px;
		overflow-y: scroll auto;
	}
}

.bbb-send-file-dialog {
	min-width: 400px;
}
.send-file__content .note {
	margin-top: 0.5rem;
	font-size: 0.9rem;
	color: var(--color-secondary-text);
	font-style: italic;
}
</style>
