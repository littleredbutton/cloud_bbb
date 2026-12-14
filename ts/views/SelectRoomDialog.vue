<template>
	<NcDialog
		v-model:open="opened"
		class="bbb-select-room-modal"
		dialogClasses="bbb-select-room-dialog"
		size="normal"
		:name="t('bbb', 'Select a BBB room')">
		<NcLoadingIcon
			v-if="loading"
			:size="32"
			:name="t('bbb', 'Loading…')" />
		<div v-else class="select-room__content">
			<p>
				{{ t('bbb', 'Please select the room to use as the location of the event.') }}
			</p>
			<p class="note">
				{{ t('bbb', 'Only rooms for which you are an administrator or a moderator will be displayed.') }}
			</p>
			<div class="select-room__content__container">
				<table v-if="rooms.length > 0" class="select-room__content__table">
					<tr v-for="room in rooms" :key="room.id">
						<td>
							<NcButton variant="primary" @click="selectRoom(room)">
								{{ t('bbb', 'Select') }}
							</NcButton>
						</td>
						<td class="select-room__name">
							<IconStar
								v-if="room.favorite"
								class="select-room__favorite"
								:size="16"
								:title="t('bbb', 'Favorite')" />
							{{ room.name }}
						</td>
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
import IconStar from 'vue-material-design-icons/Star.vue'
import { api, Permission } from '../Common/Api.ts'
import { logger } from '../Common/logger.ts'
import { compareByFavorite } from '../Common/RoomSort.ts'

// ------ Emits ------
const emit = defineEmits<{
	select: [room: Room]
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
		rooms.value = allRooms
			.filter((room) => (room.permission ?? Permission.Admin) !== Permission.User)
			.sort(compareByFavorite)
	} catch (err) {
		logger.warn('Could not load rooms', { error: err })
		showError(t('bbb', 'Server error'))
	} finally {
		loading.value = false
	}
})

// ------ Methods ------
/**
 * Hand the selected room over and close the dialog.
 *
 * @param room - Selected room
 */
function selectRoom(room: Room) {
	emit('select', room)
	opened.value = false
}
</script>

<style scoped lang="scss">
.select-room__content {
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
		margin-inline: auto;
		max-height: 400px;
		overflow-y: auto;
	}

	.note {
		margin-top: 0.5rem;
		font-size: 0.9rem;
		color: var(--color-text-maxcontrast);
		font-style: italic;
	}
}

.select-room__name {
	display: flex;
	align-items: center;
	gap: 0.25rem;
}

.select-room__favorite {
	color: var(--color-favorite);
}
</style>

<style lang="scss">
// Above the Calendar event editor (z-index 9999), as Calendar does for its own dialogs.
.modal-mask.bbb-select-room-modal {
	z-index: 1000000 !important;
}
</style>
