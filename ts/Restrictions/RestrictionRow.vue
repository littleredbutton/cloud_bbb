<template>
	<tr>
		<td class="name">
			{{ restriction.groupName || restriction.groupId || t('bbb', 'All users') }}
		</td>
		<td class="max-rooms bbb-shrink">
			<EditableValue
				field="maxRooms"
				type="number"
				:value="restriction.maxRooms"
				:min="-1"
				:setValue="updateField" />
		</td>
		<td>
			<EditableSelection
				field="roomTypes"
				:values="restriction.roomTypes"
				:options="AccessOptions"
				:setValue="updateField"
				:placeholder="t('bbb', 'All')"
				invert />
		</td>
		<td class="max-participants bbb-shrink">
			<EditableValue
				field="maxParticipants"
				type="number"
				:value="restriction.maxParticipants"
				:min="-1"
				:setValue="updateField" />
		</td>
		<td class="record bbb-shrink">
			<NcCheckboxRadioSwitch
				:modelValue="restriction.allowRecording"
				:aria-label="t('bbb', 'Recording')"
				@update:modelValue="updateField('allowRecording', $event)" />
		</td>
		<td class="remove icon-col">
			<NcButton
				variant="tertiary"
				:disabled="!restriction.groupId"
				:aria-label="t('bbb', 'Delete')"
				:title="t('bbb', 'Delete')"
				@click="deleteRow">
				<template #icon>
					<TrashCanOutline :size="20" />
				</template>
			</NcButton>
		</td>
	</tr>
</template>

<script setup lang="ts">
import type { Restriction } from '../Common/Api.ts'

import { showConfirmation } from '@nextcloud/dialogs'
import { translate as t } from '@nextcloud/l10n'
import NcButton from '@nextcloud/vue/components/NcButton'
import NcCheckboxRadioSwitch from '@nextcloud/vue/components/NcCheckboxRadioSwitch'
import TrashCanOutline from 'vue-material-design-icons/TrashCanOutline.vue'
import EditableSelection from '../components/EditableSelection.vue'
import EditableValue from '../components/EditableValue.vue'
import { AccessOptions } from '../Common/Translation.ts'

// ------ Props ------
const props = defineProps<{
	restriction: Restriction
	updateRestriction: (restriction: Restriction) => Promise<void>
	deleteRestriction: (id: number) => void
}>()

// ------ Methods ------
/**
 * Save a single property of the restriction.
 *
 * @param key - Name of the property
 * @param value - New value
 */
function updateField(key: string, value: string | boolean | number | string[]) {
	return props.updateRestriction({
		...props.restriction,
		[key]: value,
	})
}

/**
 * Ask for confirmation, then delete the row.
 */
async function deleteRow() {
	const groupName = props.restriction.groupName || props.restriction.groupId
	const confirmed = await showConfirmation({
		name: t('bbb', 'Delete restrictions for "{name}"?', { name: groupName }, undefined, { escape: false }),
		text: t('bbb', 'Are you sure you want to delete the restrictions for group "{name}"? This operation cannot be undone.', { name: groupName }, undefined, { escape: false }),
		labelConfirm: t('bbb', 'Delete'),
		labelReject: t('bbb', 'Cancel'),
		severity: 'warning',
	})

	if (confirmed) {
		props.deleteRestriction(props.restriction.id)
	}
}
</script>
