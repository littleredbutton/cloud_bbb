<template>
	<div class="bbb-selection-container">
		<input
			v-model="search"
			type="text"
			:placeholder="placeholder || t('bbb', 'Name, group …')"
			@focus="hasFocus = true"
			@blur="hasFocus = false">

		<ul v-if="hasFocus" class="bbb-selection">
			<li v-if="!displayedOptions">
				<NcLoadingIcon :size="20" /> {{ t('bbb', 'Searching') }}
			</li>
			<li v-else-if="results.length === 0 && search">
				{{ t('bbb', 'No matches') }}
			</li>
			<template v-else>
				<li
					v-for="option in results"
					:key="`${option.value.shareType}-${option.value.shareWith}`"
					class="suggestion"
					@mousedown.prevent
					@click="selectShare(option)">
					{{ option.label }}{{ option.value.shareType === ShareType.Group ? ' (' + t('bbb', 'Group') + ')' : '' }}
				</li>
			</template>
		</ul>
	</div>
</template>

<script setup lang="ts">
import type { ShareWith, ShareWithOption } from '../Common/Api.ts'

import { translate as t } from '@nextcloud/l10n'
import { ShareType } from '@nextcloud/sharing'
import { computed, onMounted, ref, watch } from 'vue'
import NcLoadingIcon from '@nextcloud/vue/components/NcLoadingIcon'
import { api } from '../Common/Api.ts'

// ------ Props ------
const props = withDefaults(defineProps<{
	shareType?: ShareType[]
	excluded?: {
		userIds?: string[]
		groupIds?: string[]
		circleIds?: string[]
	}
	placeholder?: string
}>(), {
	shareType: () => [ShareType.User, ShareType.Group],
	excluded: () => ({}),
	placeholder: '',
})

// ------ Emits ------
const emit = defineEmits<{
	select: [option: ShareWithOption]
}>()

// ------ State ------
const search = ref('')
const hasFocus = ref(false)
const recommendations = ref<ShareWith>()
const searchResults = ref<ShareWith>()

// ------ Computed ------
const displayedOptions = computed(() => search.value ? searchResults.value : recommendations.value)

const results = computed<ShareWithOption[]>(() => {
	const options = displayedOptions.value
	if (!options) {
		return []
	}

	const userIds = props.excluded.userIds || []
	const groupIds = props.excluded.groupIds || []
	const circleIds = props.excluded.circleIds || []

	return [
		...options.exact.users.filter((user) => !userIds.includes(user.value.shareWith)),
		...options.exact.groups.filter((group) => !groupIds.includes(group.value.shareWith)),
		...options.exact.circles.filter((circle) => !circleIds.includes(circle.value.shareWith)),
		...options.users.filter((user) => !userIds.includes(user.value.shareWith)),
		...options.groups.filter((group) => !groupIds.includes(group.value.shareWith)),
		...options.circles.filter((circle) => !circleIds.includes(circle.value.shareWith)),
	]
})

// ------ Watchers ------
watch(search, async (query) => {
	searchResults.value = undefined

	if (!query) {
		return
	}

	const result = await api.searchShareWith(query, props.shareType)
	if (query === search.value) {
		searchResults.value = result
	}
})

// ------ Lifecycle ------
onMounted(async () => {
	recommendations.value = await api.getRecommendedShareWith(props.shareType)
})

// ------ Methods ------
/**
 * Emit the selected sharee and reset the search.
 *
 * @param option - Selected sharee
 */
function selectShare(option: ShareWithOption) {
	emit('select', option)
	search.value = ''
}
</script>

<style lang="scss" src="./ShareSelection.scss"></style>
