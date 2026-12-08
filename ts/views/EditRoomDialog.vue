<template>
	<NcDialog
		:open="open"
		:name="dialogTitle"
		size="normal"
		contentClasses="bbb-dialog"
		@update:open="emit('update:open', $event)">
		<div class="bbb-form-element">
			<h3>{{ t('bbb', 'Room URL') }}</h3>
			<div class="bbb-input-container">
				<input
					type="text"
					readonly
					class="bbb-copy-input"
					:value="roomUrl"
					:title="t('bbb', 'Copy to clipboard')"
					@click="copyToClipboard(roomUrl)">
				<label class="bbb-qrcode-container">
					<input type="checkbox">
					<QrcodeCanvas
						:value="roomUrl"
						level="Q"
						:size="256"
						:imageSettings="qrImageSettings" />
				</label>
			</div>
		</div>

		<FormField
			:label="t('bbb', 'Name')"
			field="name"
			:value="room.name"
			:description="descriptions.name"
			@update="updateProperty" />

		<FormField
			:label="t('bbb', 'Welcome')"
			field="welcome"
			:value="room.welcome"
			:description="descriptions.welcome"
			@update="updateProperty" />

		<FormField
			:label="t('bbb', 'Participant limit')"
			field="maxParticipants"
			type="number"
			:value="room.maxParticipants"
			:min="minParticipantsLimit"
			:max="maxParticipantsLimit"
			:description="descriptions.maxParticipants"
			@update="updateProperty" />

		<div class="bbb-form-element">
			<label for="bbb-access">
				<h3>{{ t('bbb', 'Access') }}</h3>
			</label>
			<select
				id="bbb-access"
				name="access"
				:value="room.access"
				@change="updateProperty('access', ($event.target as HTMLSelectElement).value)">
				<option v-for="(label, key) in accessOptions" :key="key" :value="key">
					{{ label }}
				</option>
			</select>
			<input
				v-if="room.access === Access.Password && room.password"
				type="text"
				readonly
				class="bbb-copy-input"
				:value="room.password"
				:title="t('bbb', 'Copy to clipboard')"
				@click="copyToClipboard(room.password)">
			<!-- eslint-disable-next-line vue/no-v-html -->
			<em v-html="sanitizeHtml(descriptions.access)" />
		</div>

		<div class="bbb-form-element">
			<label for="bbb-sharing">
				<h3>{{ t('bbb', 'Sharing') }}</h3>
			</label>

			<ShareWith
				v-model:shares="shares"
				:permission="Permission.User"
				:room="room" />

			<div v-if="room.access === Access.InternalRestricted" class="bbb-form-element bbb-form-shareWith">
				<InformationOutline :size="16" />
				<em>{{ t('bbb', 'Access') }} : {{ descriptions.internalRestrictedShareWith }}</em>
			</div>

			<CheckboxField
				id="everyoneIsModerator"
				:label="t('bbb', 'Every participant is moderator')"
				:modelValue="room.everyoneIsModerator"
				:description="descriptions.moderator"
				@update:modelValue="updateProperty('everyoneIsModerator', $event)" />

			<CheckboxField
				id="moderatorToken"
				:label="t('bbb', 'Moderator access via URL')"
				:modelValue="!!room.moderatorToken"
				@update:modelValue="updateProperty('moderatorToken', $event ? 'true' : null)" />
			<input
				v-if="room.moderatorToken"
				type="text"
				readonly
				class="bbb-copy-input"
				:value="moderatorUrl"
				:title="t('bbb', 'Copy to clipboard')"
				@click="copyToClipboard(moderatorUrl)">
			<!-- eslint-disable-next-line vue/no-v-html -->
			<em v-html="sanitizeHtml(descriptions.moderatorToken)" />
		</div>

		<div class="bbb-form-element">
			<h3>{{ t('bbb', 'Miscellaneous') }}</h3>

			<CheckboxField
				id="record"
				:label="t('bbb', 'Recording')"
				:modelValue="room.record"
				:disabled="!restriction?.allowRecording"
				:description="descriptions.recording"
				@update:modelValue="updateProperty('record', $event)" />

			<CheckboxField
				id="requireModerator"
				:label="t('bbb', 'Require moderator to start room')"
				:modelValue="room.requireModerator"
				:description="descriptions.requireModerator"
				@update:modelValue="updateProperty('requireModerator', $event)" />

			<CheckboxField
				id="listenOnly"
				:label="t('bbb', 'Listen only option')"
				:modelValue="room.listenOnly"
				:description="descriptions.listenOnly"
				@update:modelValue="updateProperty('listenOnly', $event)" />

			<CheckboxField
				id="mediaCheck"
				:label="t('bbb', 'Skip media check before usage')"
				:modelValue="!room.mediaCheck"
				:description="descriptions.mediaCheck"
				@update:modelValue="updateProperty('mediaCheck', !$event)" />

			<CheckboxField
				id="cleanLayout"
				:label="t('bbb', 'Clean layout')"
				:modelValue="room.cleanLayout"
				:description="descriptions.cleanLayout"
				@update:modelValue="updateProperty('cleanLayout', $event)" />

			<CheckboxField
				id="joinMuted"
				:label="t('bbb', 'Join meeting muted')"
				:modelValue="room.joinMuted"
				:description="descriptions.joinMuted"
				@update:modelValue="updateProperty('joinMuted', $event)" />
		</div>
	</NcDialog>
</template>

<script setup lang="ts">
import type { Restriction, Room, RoomShare } from '../Common/Api.ts'

import { translate as t } from '@nextcloud/l10n'
import { computed, onMounted, ref, watch } from 'vue'
import NcDialog from '@nextcloud/vue/components/NcDialog'
import { QrcodeCanvas } from 'qrcode.vue'
import InformationOutline from 'vue-material-design-icons/InformationOutline.vue'
import CheckboxField from '../components/CheckboxField.vue'
import FormField from '../components/FormField.vue'
import ShareWith from './ShareWith.vue'
import { Access, api, Permission } from '../Common/Api.ts'
import { copyToClipboard } from '../Common/Clipboard.ts'
import { logger } from '../Common/logger.ts'
import { AccessOptions, sanitizeHtml } from '../Common/Translation.ts'

// ------ Props ------
const props = defineProps<{
	room: Room
	restriction?: Restriction
	open: boolean
	updateProperty: (key: string, value: string | boolean | number | null) => Promise<void>
}>()

// ------ Emits ------
const emit = defineEmits<{
	'update:open': [open: boolean]
}>()

// ------ Constants ------
const LOGO_QR = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAACAAAAAgCAYAAABzenr0AAAABHNCSVQICAgIfAhkiAAAAAlwSFlzAAAOxAAADsQBlSsOGwAAABl0RVh0U29mdHdhcmUAd3d3Lmlua3NjYXBlLm9yZ5vuPBoAAAGnSURBVFiF7de9TxRBHMbxzxG5BonRBOGsVRJfIvGFPwFKX0tjJGqsrfwvCC0YtbJSQyT4J0hB1BhtjZFCI4FoqTRCsbO43g24e+5Q3ZNsZm9+z8zzvZns7Rw9/a0jeIx1bNZ8rYe5WzuFt7CSILj9WsFwHtooADzA7XD/DG/CgDrUwHlcDZ/ncLfdtBoCn9cUGtN8yPiWd/QVikOhfZcQ4G1oD8cA8u2oa9ljyufe3vq+HYx7ph7Avv8YO4Rx2b4uy35oKqubFWhiBl+wiJf4imn0V52smxWYxc22vn7cwwHcqjJZ1RUYi4QXNYUzKQEm/1FvYCIlwEAJz/6UAB9KeN6nBFjAp13qH2VPRjKADdkr9Uek9h3XgicZwGk8wcFI7VConUoFMIZXOLGL5ySWVHgUywI08RSDJbyDwdusE+AGjpb0wjFcrxPgSoXwXJerAnScVgo63gXAaKSv49RVBFgL7dnIwN9dAMR0LrSreUfxbfgCd3BJdix/7Q/pBn5WDPuF++G+gQu4WMjq0Ii9+WPyWeFU3K4WHsm2o+7gNTwMX7SnbW0BScCZl0uGVe8AAAAASUVORK5CYII='

const descriptions = {
	name: t('bbb', 'Descriptive name of this room.'),
	welcome: t('bbb', 'This message is shown to all users in the chat area after they joined.'),
	maxParticipants: t('bbb', 'Sets a limit on the number of participants for this room. Zero means there is no limit.'),
	recording: t('bbb', 'If enabled, the moderator is able to start the recording.'),
	access: t('bbb', 'Explanation of the different concepts that constitute access options :<br> - Public: Anyone who has the link can join.<br> - Internal: Only Nextcloud users can join.<br> - Password: Only guests who have the password can join.<br> - Waiting room: A moderator must accept each guest before they can join.<br> - Restricted : Only selected users and groups can access this room.'),
	moderator: t('bbb', 'A moderator is able to manage all participants in a meeting including kicking, muting or selecting a presenter. Users with the role moderator are also able to close a meeting or change the default settings.'),
	requireModerator: t('bbb', 'If enabled, normal users have to wait until a moderator is in the room.'),
	moderatorToken: t('bbb', 'If enabled, a moderator URL is generated which allows access with moderator permission.'),
	internalRestrictedShareWith: t('bbb', 'Only selected users and groups are allowed to access the room.'),
	listenOnly: t('bbb', 'If disabled, a microphone is needed to join the conference.'),
	mediaCheck: t('bbb', 'If enabled, the user has not to perform an echo call and webcam preview on the first join (available since BBB server 2.3).'),
	cleanLayout: t('bbb', 'If enabled, the user list, chat area and presentation are hidden by default.'),
	joinMuted: t('bbb', 'If enabled, all users will join the meeting muted.'),
}

const qrImageSettings = {
	src: LOGO_QR,
	excavate: true,
	height: 32,
	width: 32,
}

// ------ State ------
const shares = ref<RoomShare[] | null>(null)

// ------ Computed ------
const dialogTitle = computed(() => t('bbb', 'Edit "{room}"', { room: props.room.name }, undefined, { escape: false }))

const roomUrl = computed(() => api.getRoomUrl(props.room))
const moderatorUrl = computed(() => api.getRoomUrl(props.room, true))

const maxParticipantsLimit = computed(() => {
	const limit = props.restriction?.maxParticipants || 0
	return limit < 0 ? undefined : props.restriction?.maxParticipants
})

const minParticipantsLimit = computed(() => (props.restriction?.maxParticipants || -1) < 1 ? 0 : 1)

const accessOptions = computed(() => {
	const options: Partial<Record<Access, string>> = { ...AccessOptions }
	for (const roomType of props.restriction?.roomTypes || []) {
		if (roomType !== props.room.access) {
			delete options[roomType as Access]
		}
	}
	return options
})

// ------ Methods ------
/**
 * Load the shares of the room.
 */
async function loadShares() {
	try {
		shares.value = await api.getRoomShares(props.room.id)
	} catch (err) {
		logger.warn('Could not load room shares.', { error: err })
		shares.value = []
	}
}

// ------ Lifecycle ------
onMounted(loadShares)

// ------ Watchers ------
watch(() => props.room.id, loadShares)

watch(shares, (value) => {
	if (!value) {
		return
	}

	const shared = value.some((share) => share.permission === Permission.Admin)
	if (shared !== props.room.shared) {
		props.updateProperty('shared', shared)
	}
})
</script>
