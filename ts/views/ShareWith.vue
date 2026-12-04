<template>
	<ShareSelection
		v-if="isOwner"
		:shareType="[ShareType.User, ShareType.Group, ShareType.Team]"
		:excluded="excluded"
		@select="option => addRoomShare(option.value.shareWith, option.value.shareType, option.label, permission)" />
	<em v-else>
		<InformationOutline :size="16" />
		{{ t('bbb', 'You are not allowed to change this option, because this room is shared with you.') }}
	</em>

	<ul v-if="filteredShares" class="bbb-shareWith">
		<li v-for="share in displayedShares" :key="share.id" class="bbb-shareWith__item">
			<div class="avatardiv">
				<NcAvatar
					v-if="share.shareType === ShareType.User"
					:user="share.shareWith"
					:displayName="share.shareWithDisplayName || share.shareWith"
					:size="32"
					disableMenu
					hideStatus />
				<AccountGroup v-else-if="share.shareType === ShareType.Group" :size="20" class="bbb-shareWith__icon" />
				<AccountMultiple v-else-if="share.shareType === ShareType.Team" :size="20" class="bbb-shareWith__icon" />
			</div>
			<div class="bbb-shareWith__item__label">
				<span>
					{{ share.shareWithDisplayName || share.shareWith }}
					<template v-if="share.id === ROOM_OWNER_ID || !isOwner">
						({{ PermissionsOptions[share.permission] }})
					</template>
				</span>
			</div>
			<template v-if="share.id > ROOM_OWNER_ID && isOwner">
				<div class="bbb-form-element bbb-simple-menu">
					<select
						name="permission"
						:value="share.permission"
						@change="setSharePermission(share, Number(($event.target as HTMLSelectElement).value))">
						<option v-for="(label, key) in PermissionsOptions" :key="key" :value="Number(key)">
							{{ ucFirst(label) }}
						</option>
					</select>
				</div>
				<div class="bbb-shareWith__item__action">
					<NcButton
						variant="tertiary"
						:aria-label="t('bbb', 'Delete')"
						:title="t('bbb', 'Delete')"
						@click="deleteRoomShare(share.id)">
						<template #icon>
							<TrashCanOutline :size="20" />
						</template>
					</NcButton>
				</div>
			</template>
		</li>
	</ul>
	<p v-else>
		<NcLoadingIcon :size="20" /> {{ t('bbb', 'Loading') }}
	</p>
</template>

<script setup lang="ts">
import type { Room, RoomShare } from '../Common/Api.ts'

import { getCurrentUser } from '@nextcloud/auth'
import { translate as t } from '@nextcloud/l10n'
import { ShareType } from '@nextcloud/sharing'
import { computed } from 'vue'
import NcAvatar from '@nextcloud/vue/components/NcAvatar'
import NcButton from '@nextcloud/vue/components/NcButton'
import NcLoadingIcon from '@nextcloud/vue/components/NcLoadingIcon'
import AccountGroup from 'vue-material-design-icons/AccountGroup.vue'
import AccountMultiple from 'vue-material-design-icons/AccountMultiple.vue'
import InformationOutline from 'vue-material-design-icons/InformationOutline.vue'
import TrashCanOutline from 'vue-material-design-icons/TrashCanOutline.vue'
import ShareSelection from '../components/ShareSelection.vue'
import { api, Permission } from '../Common/Api.ts'
import { PermissionsOptions } from '../Common/Translation.ts'

// ------ Props ------
const props = defineProps<{
	room: Room
	permission: Permission.User | Permission.Moderator
	shares: RoomShare[] | null
}>()

// ------ Emits ------
const emit = defineEmits<{
	'update:shares': [shares: RoomShare[]]
}>()

// ------ Constants ------
const ROOM_OWNER_ID = -1

const currentUser = getCurrentUser()

// ------ Computed ------
const isOwner = computed(() => props.room.userId === currentUser?.uid)

const filteredShares = computed(() => {
	if (props.shares && props.permission === Permission.Moderator) {
		return props.shares.filter((share) => share.permission !== Permission.User)
	}

	return props.shares
})

const excluded = computed(() => {
	const shares = filteredShares.value || []
	const idsOf = (type: ShareType) => shares.filter((share) => share.shareType === type).map((share) => share.shareWith)

	return {
		userIds: idsOf(ShareType.User),
		groupIds: idsOf(ShareType.Group),
		circleIds: idsOf(ShareType.Team),
	}
})

const displayedShares = computed<RoomShare[]>(() => {
	const ownShare: RoomShare = {
		id: ROOM_OWNER_ID,
		roomId: props.room.id,
		shareType: ShareType.User,
		shareWith: currentUser?.uid ?? '',
		shareWithDisplayName: currentUser?.displayName ?? undefined,
		permission: Permission.Admin,
	}

	return [ownShare, ...(filteredShares.value || [])]
})

// ------ Methods ------
/**
 * Share the room, or update the permission of an existing share.
 *
 * @param shareWith - Id of the user, group or circle
 * @param shareType - Type of the sharee
 * @param displayName - Display name of the sharee
 * @param permission - Permission to grant
 */
async function addRoomShare(shareWith: string, shareType: ShareType, displayName: string, permission: Permission) {
	const roomShare = await api.createRoomShare(props.room.id, shareType, shareWith, permission)
	roomShare.shareWithDisplayName = displayName

	const newShares = [...(props.shares || [])]
	const index = newShares.findIndex((share) => share.id === roomShare.id)

	if (index > -1) {
		newShares[index] = roomShare
	} else {
		newShares.push(roomShare)
	}

	emit('update:shares', newShares)
}

/**
 * Remove a share of the room.
 *
 * @param id - Id of the share
 */
async function deleteRoomShare(id: number) {
	await api.deleteRoomShare(id)

	emit('update:shares', (props.shares || []).filter((share) => share.id !== id))
}

/**
 * Change the permission of a share.
 *
 * @param share - Share to update
 * @param newPermission - Permission to grant
 */
function setSharePermission(share: RoomShare, newPermission: Permission) {
	return addRoomShare(share.shareWith, share.shareType, share.shareWithDisplayName || share.shareWith, newPermission)
}

/**
 * Uppercase the first character of a string.
 *
 * @param s - Text to transform
 */
function ucFirst(s: string): string {
	return s && s[0].toUpperCase() + s.slice(1)
}
</script>

<style lang="scss" src="./ShareWith.scss"></style>
