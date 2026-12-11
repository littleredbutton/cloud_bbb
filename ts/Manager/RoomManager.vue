<template>
	<div id="bbb-room-manager">
		<NcNoteCard v-if="warning" type="warning" :text="warning" />

		<table>
			<thead>
				<tr>
					<th />
					<th />
					<th />
					<th @click="onOrderBy('name')">
						{{ t('bbb', 'Name') }} <SortArrow name="name" :value="orderBy" :direction="sortOrder" />
					</th>
					<th />
					<th
						class="bbb-shrink bbb-favorite-header"
						:title="t('bbb', 'Sort by favorites')"
						@click="onOrderBy('favorite')">
						<span class="bbb-favorite-header__label">
							<Star :size="20" :aria-label="t('bbb', 'Favorites')" />
							<SortArrow name="favorite" :value="orderBy" :direction="sortOrder" />
						</span>
					</th>
					<th class="bbb-shrink" @click="onOrderBy('access')">
						{{ t('bbb', 'Access') }} <SortArrow name="access" :value="orderBy" :direction="sortOrder" />
					</th>
					<th class="bbb-shrink" @click="onOrderBy('maxParticipants')">
						{{ t('bbb', 'Max') }} <SortArrow name="maxParticipants" :value="orderBy" :direction="sortOrder" />
					</th>
					<th class="bbb-shrink" @click="onOrderBy('record')">
						{{ t('bbb', 'Record') }} <SortArrow name="record" :value="orderBy" :direction="sortOrder" />
					</th>
					<th>
						{{ t('bbb', 'Recordings') }}
					</th>
					<th />
					<th />
					<th />
				</tr>
			</thead>
			<tbody>
				<RoomRow
					v-for="room in sortedRooms"
					:key="room.id"
					:room="room"
					:restriction="restriction"
					:updateRoom="updateRoom"
					:deleteRoom="deleteRoom"
					:cloneRoom="cloneRoom"
					:toggleFavorite="toggleFavorite" />
			</tbody>
			<tfoot>
				<tr>
					<td colspan="3">
						<span v-if="error" class="bbb-error">
							<AlertCircle :size="20" /> {{ error }}
						</span>
						<NcLoadingIcon v-if="!isLoaded" :size="20" />
					</td>
					<td>
						<NewRoomForm v-if="canCreateRoom" :addRoom="addRoom" />
						<p v-else class="text-muted">
							{{ maxRooms === 0
								? t('bbb', 'You are not permitted to create a room.')
								: t('bbb', 'You exceeded the maximum number of rooms.') }}
						</p>
					</td>
					<td />
					<td colspan="3">
						<p class="text-muted">
							{{ t('bbb', 'Room quota:') }} {{ quota }}
						</p>
					</td>
				</tr>
			</tfoot>
		</table>
	</div>
</template>

<script setup lang="ts">
import type { Restriction, Room, SortPreference } from '../Common/Api.ts'

import { getCurrentUser } from '@nextcloud/auth'
import { loadState } from '@nextcloud/initial-state'
import { translate as t } from '@nextcloud/l10n'
import { computed, onMounted, ref } from 'vue'
import NcLoadingIcon from '@nextcloud/vue/components/NcLoadingIcon'
import NcNoteCard from '@nextcloud/vue/components/NcNoteCard'
import AlertCircle from 'vue-material-design-icons/AlertCircle.vue'
import Star from 'vue-material-design-icons/Star.vue'
import SortArrow from '../components/SortArrow.vue'
import NewRoomForm from '../views/NewRoomForm.vue'
import RoomRow from '../views/RoomRow.vue'
import { Access, api, Permission } from '../Common/Api.ts'
import { logger } from '../Common/logger.ts'

// ------ Constants ------
type SortKey = 'name' | 'welcome' | 'maxParticipants' | 'record' | 'access' | 'favorite'

enum SortOrder { DESC = -1, ASC = 1 }

// ------ State ------
const warning = loadState<string>('bbb', 'warning', '')

const isLoaded = ref(false)
const error = ref('')
const restriction = ref<Restriction>()
const rooms = ref<Room[]>([])
const sortPreference = loadState<SortPreference>('bbb', 'sort', { key: 'name', order: 'asc' })
const orderBy = ref<SortKey>(sortPreference.key as SortKey)
const sortOrder = ref<SortOrder>(sortPreference.order === 'desc' ? SortOrder.DESC : SortOrder.ASC)

const currentUserId = getCurrentUser()?.uid

// ------ Methods ------
/**
 * Compare rooms with favorites first, then by last usage (most recent first,
 * never used last), then by permission level (admin, moderator, user), then
 * by name.
 *
 * @param a - First room
 * @param b - Second room
 */
function compareByFavorite(a: Room, b: Room): number {
	return (Number(b.favorite) - Number(a.favorite))
		|| ((b.lastUsed ?? 0) - (a.lastUsed ?? 0))
		|| ((a.permission ?? Permission.Admin) - (b.permission ?? Permission.Admin))
		|| a.name.localeCompare(b.name)
}

/**
 * Build a comparator sorting rooms by the given column.
 *
 * @param key - Column to sort by
 * @param order - Sort direction
 */
function compareRooms(key: SortKey, order: SortOrder) {
	return (a: Room, b: Room): number => {
		switch (key) {
			case 'name':
			case 'welcome':
			case 'access':
				return a[key].localeCompare(b[key]) * order
			case 'maxParticipants':
				return (a.maxParticipants - b.maxParticipants) * order
			case 'record':
				return (Number(a.record) - Number(b.record)) * order
			case 'favorite':
				return compareByFavorite(a, b) * order
		}
	}
}

// ------ Computed ------
const sortedRooms = computed(() => [...rooms.value].sort(compareRooms(orderBy.value, sortOrder.value)))
const maxRooms = computed(() => restriction.value?.maxRooms || 0)
const ownRoomsLength = computed(() => rooms.value.filter((room) => room.userId === currentUserId).length)
const quota = computed(() => maxRooms.value < 0 ? t('bbb', 'unlimited') : `${ownRoomsLength.value} / ${maxRooms.value}`)
const canCreateRoom = computed(() => maxRooms.value > ownRoomsLength.value || maxRooms.value < 0)

// ------ Lifecycle ------
onMounted(async () => {
	try {
		await Promise.all([loadRestriction(), loadRooms()])
	} catch {
		error.value = t('bbb', 'Server error')
	} finally {
		isLoaded.value = true
	}
})

// ------ Methods ------
/**
 * Load the restriction which applies to the current user.
 */
async function loadRestriction() {
	try {
		restriction.value = await api.getRestriction()
	} catch (err) {
		logger.warn('Could not load restriction', { error: err })
		throw err
	}
}

/**
 * Load all rooms the current user has access to.
 */
async function loadRooms() {
	try {
		rooms.value = await api.getRooms()
	} catch (err) {
		logger.warn('Could not load rooms', { error: err })
		throw err
	}
}

/**
 * Sort by the given column, toggling the direction if it is already the sort
 * column, and store the choice as user preference.
 *
 * @param key - Column to sort by
 */
function onOrderBy(key: SortKey) {
	if (orderBy.value === key) {
		sortOrder.value = sortOrder.value === SortOrder.ASC ? SortOrder.DESC : SortOrder.ASC
	}

	orderBy.value = key

	api.setSortPreference({ key, order: sortOrder.value === SortOrder.DESC ? 'desc' : 'asc' })
		.catch((err) => logger.warn('Could not store sort preference', { error: err }))
}

/**
 * Create a new room with the most permissive access allowed by the restriction.
 *
 * @param name - Name of the new room
 */
async function addRoom(name: string) {
	if (!name) {
		return
	}

	let access = Access.Public

	const disabledRoomTypes = restriction.value?.roomTypes || []
	if (disabledRoomTypes.includes(access)) {
		access = Object.values(Access).find((a) => !disabledRoomTypes.includes(a)) as Access
	}

	const maxParticipants = restriction.value?.maxParticipants || 0

	const room = await api.createRoom(name, access, maxParticipants)
	rooms.value.push({ ...room, favorite: false, lastUsed: null })
}

/**
 * Save a room and update it in the list.
 *
 * @param room - Room to save
 */
async function updateRoom(room: Room) {
	const updatedRoom = await api.updateRoom(room)
	const index = rooms.value.findIndex((r) => r.id === updatedRoom.id)

	if (index === -1) {
		rooms.value.push({ ...updatedRoom, favorite: false, lastUsed: null })
	} else {
		rooms.value[index] = { ...rooms.value[index], ...updatedRoom }
	}
}

/**
 * Mark or unmark a room as favorite for the current user.
 *
 * @param room - Room to toggle
 */
async function toggleFavorite(room: Room) {
	const favorite = await api.setFavorite(room.id, !room.favorite)
	const target = rooms.value.find((r) => r.id === room.id)

	if (target) {
		target.favorite = favorite
	}
}

/**
 * Delete a room and remove it from the list.
 *
 * @param id - Id of the room
 */
async function deleteRoom(id: number) {
	const deletedRoom = await api.deleteRoom(id)
	rooms.value = rooms.value.filter((room) => room.id !== deletedRoom.id)
}

/**
 * Create a copy of a room, including its settings and shares.
 *
 * @param room - Room to clone
 */
async function cloneRoom(room: Room) {
	if (room.moderatorToken !== null) {
		room.moderatorToken = 'true'
	}

	const newRoom = await api.createRoom(room.name, room.access, room.maxParticipants)

	const shares = await api.getRoomShares(room.id)
	await Promise.all(shares.map((share) => api.createRoomShare(newRoom.id, share.shareType, share.shareWith, share.permission)))

	await updateRoom({
		...room,
		uid: newRoom.uid,
		id: newRoom.id,
	})
}
</script>
