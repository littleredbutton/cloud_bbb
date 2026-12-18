<template>
	<tr :class="{ 'selected-row': showRecordings }">
		<td class="start">
			<NcButton
				:variant="room.running ? 'success' : 'primary'"
				:href="roomUrl"
				target="_blank"
				rel="noopener noreferrer"
				:title="t('bbb', 'Open room')">
				{{ room.running ? t('bbb', 'Join') : t('bbb', 'Start') }}
			</NcButton>
		</td>
		<td class="share icon-col">
			<NcButton
				variant="tertiary"
				:aria-label="t('bbb', 'Copy to clipboard')"
				:title="t('bbb', 'Copy to clipboard')"
				@click="copyToClipboard(roomUrl)">
				<template #icon>
					<ContentCopy :size="20" />
				</template>
			</NcButton>
		</td>
		<td class="store icon-col">
			<NcButton
				variant="tertiary"
				:aria-label="t('bbb', 'Save as file')"
				:title="t('bbb', 'Save as file')"
				@click="storeRoom">
				<template #icon>
					<LinkVariantPlus :size="20" />
				</template>
			</NcButton>
		</td>
		<td class="name">
			<EditableValue
				field="name"
				:value="room.name"
				:disabled="!adminRoom"
				:setValue="updateRoomField">
				<Star
					v-if="room.favorite"
					class="bbb-favorite-mark"
					:size="14"
					:title="t('bbb', 'Favorite')" />
			</EditableValue>
		</td>
		<td class="bbb-shrink">
			<NcAvatar
				v-if="room.userId !== currentUserId"
				:user="room.userId"
				:size="32"
				disableMenu
				hideStatus />
			<ShareVariant v-else-if="room.shared" :size="20" :title="t('bbb', 'Shared')" />
		</td>
		<td>
			<component :is="accessIcon" :size="20" :title="AccessOptions[room.access]" />
		</td>
		<td class="max-participants bbb-shrink">
			<EditableValue
				field="maxParticipants"
				type="number"
				:value="room.maxParticipants"
				:disabled="!adminRoom"
				:min="minParticipantsLimit"
				:max="maxParticipantsLimit"
				:setValue="updateRoomField" />
		</td>
		<td class="record bbb-shrink">
			<NcCheckboxRadioSwitch
				:modelValue="room.record"
				:disabled="!adminRoom || !restriction?.allowRecording"
				:aria-label="t('bbb', 'Record')"
				@update:modelValue="updateRoomField('record', $event)" />
		</td>
		<td class="bbb-shrink">
			<RecordingsNumber
				:recordings="recordings"
				:showRecordings="showRecordings"
				@toggle="showRecordings = !showRecordings" />
		</td>
		<td class="actions icon-col">
			<NcActions forceMenu :aria-label="t('bbb', 'Actions')">
				<NcActionButton closeAfterClick @click="onToggleFavorite">
					<template #icon>
						<Star v-if="room.favorite" :size="20" />
						<StarOutline v-else :size="20" />
					</template>
					{{ room.favorite ? t('bbb', 'Remove from favorites') : t('bbb', 'Add to favorites') }}
				</NcActionButton>
				<template v-if="adminRoom">
					<NcActionButton closeAfterClick @click="editing = true">
						<template #icon>
							<PencilOutline :size="20" />
						</template>
						{{ t('bbb', 'Edit room') }}
					</NcActionButton>
					<NcActionButton closeAfterClick @click="cloneRoom({ ...room })">
						<template #icon>
							<ContentDuplicate :size="20" />
						</template>
						{{ t('bbb', 'Clone room') }}
					</NcActionButton>
					<NcActionSeparator />
					<NcActionButton closeAfterClick @click="deleteRow">
						<template #icon>
							<TrashCanOutline :size="20" />
						</template>
						{{ t('bbb', 'Delete room') }}
					</NcActionButton>
				</template>
			</NcActions>

			<EditRoomDialog
				v-if="editing"
				v-model:open="editing"
				:room="room"
				:restriction="restriction"
				:updateProperty="updateRoomField" />
		</td>
	</tr>
	<tr v-if="showRecordings" class="recordings-row">
		<td colspan="10">
			<table>
				<tbody>
					<RecordingRow
						v-for="recording in sortedRecordings"
						:key="recording.id"
						:recording="recording"
						:isAdmin="adminRoom"
						@delete="deleteRecording"
						@store="storeRecording"
						@publish="publishRecording" />
				</tbody>
			</table>
		</td>
	</tr>
</template>

<script setup lang="ts">
import type { Recording, Restriction, Room } from '../Common/Api.ts'

import { getCurrentUser } from '@nextcloud/auth'
import { showConfirmation, showError, showSuccess } from '@nextcloud/dialogs'
import { translate as t } from '@nextcloud/l10n'
import { computed, onMounted, ref } from 'vue'
import NcActionButton from '@nextcloud/vue/components/NcActionButton'
import NcActions from '@nextcloud/vue/components/NcActions'
import NcActionSeparator from '@nextcloud/vue/components/NcActionSeparator'
import NcAvatar from '@nextcloud/vue/components/NcAvatar'
import NcButton from '@nextcloud/vue/components/NcButton'
import NcCheckboxRadioSwitch from '@nextcloud/vue/components/NcCheckboxRadioSwitch'
import Account from 'vue-material-design-icons/Account.vue'
import AccountGroup from 'vue-material-design-icons/AccountGroup.vue'
import ClockOutline from 'vue-material-design-icons/ClockOutline.vue'
import ContentCopy from 'vue-material-design-icons/ContentCopy.vue'
import ContentDuplicate from 'vue-material-design-icons/ContentDuplicate.vue'
import Earth from 'vue-material-design-icons/Earth.vue'
import LinkVariantPlus from 'vue-material-design-icons/LinkVariantPlus.vue'
import LockOutline from 'vue-material-design-icons/LockOutline.vue'
import PencilOutline from 'vue-material-design-icons/PencilOutline.vue'
import ShareVariant from 'vue-material-design-icons/ShareVariant.vue'
import Star from 'vue-material-design-icons/Star.vue'
import StarOutline from 'vue-material-design-icons/StarOutline.vue'
import TrashCanOutline from 'vue-material-design-icons/TrashCanOutline.vue'
import EditableValue from '../components/EditableValue.vue'
import RecordingsNumber from '../components/RecordingsNumber.vue'
import EditRoomDialog from './EditRoomDialog.vue'
import RecordingRow from './RecordingRow.vue'
import { Access, api, Permission } from '../Common/Api.ts'
import { copyToClipboard } from '../Common/Clipboard.ts'
import { pickFolder } from '../Common/Dialogs.ts'
import { logger } from '../Common/logger.ts'
import { AccessOptions } from '../Common/Translation.ts'

// ------ Props ------
const props = defineProps<{
	room: Room
	restriction?: Restriction
	updateRoom: (room: Room) => Promise<void>
	deleteRoom: (id: number) => void
	cloneRoom: (room: Room) => void
	toggleFavorite: (room: Room) => Promise<void>
}>()

// ------ State ------
const recordings = ref<Recording[] | null>(null)
const showRecordings = ref(false)
const editing = ref(false)

const currentUserId = getCurrentUser()?.uid

// ------ Computed ------
const roomUrl = computed(() => api.getRoomUrl(props.room))

const adminRoom = computed(() => props.room.permission === null || props.room.permission === Permission.Admin)

const maxParticipantsLimit = computed(() => {
	const limit = props.restriction?.maxParticipants || -1
	return limit < 0 ? undefined : limit
})

const minParticipantsLimit = computed(() => (props.restriction?.maxParticipants || -1) < 1 ? 0 : 1)

const accessIcon = computed(() => {
	switch (props.room.access) {
		case Access.Public:
			return Earth
		case Access.Password:
			return LockOutline
		case Access.Internal:
			return AccountGroup
		case Access.InternalRestricted:
			return Account
		case Access.WaitingRoom:
		case Access.WaitingRoomAll:
			return ClockOutline
		default:
			return undefined
	}
})

const sortedRecordings = computed(() => [...(recordings.value || [])].sort((a, b) => a.startTime - b.startTime))

// ------ Lifecycle ------
onMounted(async () => {
	try {
		recordings.value = await api.getRecordings(props.room.uid)
	} catch (err) {
		logger.warn('Could not request recordings: ' + props.room.uid, { error: err })
		recordings.value = []
	}
})

// ------ Methods ------
/**
 * Save a single property of the room.
 *
 * @param key - Name of the property
 * @param value - New value
 */
function updateRoomField(key: string, value: string | boolean | number | null) {
	return props.updateRoom({
		...props.room,
		[key]: value,
	})
}

/**
 * Mark or unmark the room as favorite.
 */
async function onToggleFavorite() {
	try {
		await props.toggleFavorite(props.room)
	} catch (err) {
		logger.warn('Could not update favorite', { error: err })
		showError(t('bbb', 'Could not update favorite'))
	}
}

/**
 * Ask for confirmation, then delete the row.
 */
async function deleteRow() {
	const confirmed = await showConfirmation({
		name: t('bbb', 'Delete "{name}"?', { name: props.room.name }, undefined, { escape: false }),
		text: t('bbb', 'Are you sure you want to delete "{name}"? This operation cannot be undone.', { name: props.room.name }, undefined, { escape: false }),
		labelConfirm: t('bbb', 'Delete'),
		labelReject: t('bbb', 'Cancel'),
		severity: 'warning',
	})

	if (confirmed) {
		props.deleteRoom(props.room.id)
	}
}

/**
 * Store the room URL as a link file in a folder chosen by the user.
 */
async function storeRoom() {
	const path = await pickFolder()
	if (path === null) {
		return
	}

	try {
		const filename = await api.storeRoom(props.room, path)
		showSuccess(t('bbb', 'Room URL was stored in "{path}" as "{filename}".', { path: path + '/', filename }, undefined, { escape: false }))
	} catch (err) {
		logger.warn('Could not store room', { error: err })
		showError(t('bbb', 'URL to room could not be stored.'))
	}
}

/**
 * Store the recording URL as a link file in a folder chosen by the user.
 *
 * @param recording - Recording to store
 */
async function storeRecording(recording: Recording) {
	const path = await pickFolder()
	if (path === null) {
		return
	}

	try {
		const filename = await api.storeRecording(recording, path)
		showSuccess(t('bbb', 'URL to presentation was stored in "{path}" as "{filename}".', { path: path + '/', filename }, undefined, { escape: false }))
	} catch (err) {
		logger.warn('Could not store recording', { error: err })
		showError(t('bbb', 'URL to presentation could not be stored.'))
	}
}

/**
 * Ask for confirmation, then delete a recording.
 *
 * @param recording - Recording to delete
 */
async function deleteRecording(recording: Recording) {
	const confirmed = await showConfirmation({
		name: t('bbb', 'Delete?'),
		text: t('bbb', 'Are you sure you want to delete the recording from "{startDate}"? This operation cannot be undone.', { startDate: (new Date(recording.startTime)).toLocaleString() }, undefined, { escape: false }),
		labelConfirm: t('bbb', 'Delete'),
		labelReject: t('bbb', 'Cancel'),
		severity: 'warning',
	})

	if (!confirmed) {
		return
	}

	try {
		const success = await api.deleteRecording(recording.id)
		if (!success) {
			showError(t('bbb', 'Could not delete recording'))
			return
		}

		recordings.value = (recordings.value || []).filter((r) => r.id !== recording.id)
	} catch (err) {
		logger.warn('Could not delete recording', { error: err })
		showError(t('bbb', 'Could not delete recording'))
	}
}

/**
 * Publish or unpublish a recording.
 *
 * @param recording - Recording to update
 * @param publish - Whether the recording should be published
 */
async function publishRecording(recording: Recording, publish: boolean) {
	try {
		const success = await api.publishRecording(recording.id, publish)

		recordings.value = (recordings.value || []).map((r) => r.id === recording.id
			? { ...r, published: success, state: success ? 'published' : 'unpublished' }
			: r)
	} catch (err) {
		logger.warn('Could not modify publishing state', { error: err })
		showError(t('bbb', 'Could not modify publishing state'))
	}
}
</script>
