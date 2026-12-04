<template>
	<div class="bbb-restrictions-root">
		<table>
			<thead>
				<tr>
					<th>{{ t('bbb', 'Group name') }}</th>
					<th>{{ t('bbb', 'Max. rooms') }}</th>
					<th>{{ t('bbb', 'Access options') }}</th>
					<th>{{ t('bbb', 'Max. participants') }}</th>
					<th>{{ t('bbb', 'Recording') }}</th>
					<th />
				</tr>
			</thead>
			<tbody>
				<RestrictionRow
					v-for="restriction in sortedRestrictions"
					:key="restriction.id"
					:restriction="restriction"
					:updateRestriction="updateRestriction"
					:deleteRestriction="deleteRestriction" />
			</tbody>
			<tfoot>
				<tr>
					<td>
						<NcLoadingIcon v-if="!isLoaded" :size="20" />
						<ShareSelection
							v-else
							:placeholder="t('bbb', 'Group …')"
							:shareType="[ShareType.Group]"
							:excluded="{ groupIds: restrictions.map(restriction => restriction.groupId) }"
							@select="share => addRestriction(share.value.shareWith)" />
						<span v-if="error" class="bbb-error">
							<AlertCircle :size="20" /> {{ error }}
						</span>
					</td>
					<td colspan="4" />
				</tr>
			</tfoot>
		</table>

		<p class="text-muted">
			{{ t('bbb', 'Restrictions do not affect existing rooms. Minus one means the value is unlimited. The least restrictive option is chosen for every user if multiple restrictions apply.') }}
		</p>
	</div>
</template>

<script setup lang="ts">
import type { Restriction } from '../Common/Api.ts'

import { translate as t } from '@nextcloud/l10n'
import { ShareType } from '@nextcloud/sharing'
import { computed, onMounted, ref } from 'vue'
import NcLoadingIcon from '@nextcloud/vue/components/NcLoadingIcon'
import AlertCircle from 'vue-material-design-icons/AlertCircle.vue'
import ShareSelection from '../components/ShareSelection.vue'
import RestrictionRow from './RestrictionRow.vue'
import { api } from '../Common/Api.ts'
import { logger } from '../Common/logger.ts'

// ------ State ------
const isLoaded = ref(false)
const error = ref('')
const restrictions = ref<Restriction[]>([])

// ------ Computed ------
const sortedRestrictions = computed(() => [...restrictions.value].sort((a, b) => a.groupId.localeCompare(b.groupId)))

// ------ Lifecycle ------
onMounted(async () => {
	try {
		restrictions.value = await api.getRestrictions()
	} catch (err) {
		logger.warn('Could not load restrictions', { error: err })
		error.value = t('bbb', 'Server error')
	} finally {
		isLoaded.value = true
	}
})

// ------ Methods ------
/**
 * Create a restriction for a group.
 *
 * @param groupId - Id of the group
 */
async function addRestriction(groupId: string) {
	const restriction = await api.createRestriction(groupId)
	restrictions.value.push(restriction)
}

/**
 * Save a restriction and update it in the list.
 *
 * @param restriction - Restriction to save
 */
async function updateRestriction(restriction: Restriction) {
	const updatedRestriction = await api.updateRestriction(restriction)

	restrictions.value = restrictions.value.map((r) => (r.id === updatedRestriction.id || r.groupId === updatedRestriction.groupId) ? updatedRestriction : r)
}

/**
 * Delete a restriction and remove it from the list.
 *
 * @param id - Id of the restriction
 */
async function deleteRestriction(id: number) {
	const deletedRestriction = await api.deleteRestriction(id)
	restrictions.value = restrictions.value.filter((r) => r.id !== deletedRestriction.id)
}
</script>
