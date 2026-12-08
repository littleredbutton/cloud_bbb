<template>
	<a class="action-rename" @click.stop="active = !active">
		{{ selection.join(', ') || placeholder }}
	</a>
	<ul v-if="active" class="bbb-selection">
		<li v-for="(label, key) in options" :key="key">
			<NcCheckboxRadioSwitch
				:modelValue="isChecked(key)"
				@update:modelValue="toggle(key, $event)">
				{{ label }}
			</NcCheckboxRadioSwitch>
		</li>
	</ul>
</template>

<script setup lang="ts">
import { computed, ref } from 'vue'
import NcCheckboxRadioSwitch from '@nextcloud/vue/components/NcCheckboxRadioSwitch'

// ------ Props ------
const props = withDefaults(defineProps<{
	values: string[] | null
	field: string
	options: Record<string, string>
	placeholder?: string
	invert?: boolean
	setValue: (field: string, value: string[]) => Promise<unknown>
}>(), {
	placeholder: '',
	invert: false,
})

// ------ State ------
const active = ref(false)

// ------ Computed ------
const currentValues = computed(() => props.values || [])

const selection = computed(() => {
	if (!props.invert) {
		return currentValues.value
	}

	return currentValues.value.length
		? Object.keys(props.options).filter((option) => !currentValues.value.includes(option))
		: []
})

// ------ Methods ------
/**
 * Whether the option is shown as checked.
 *
 * @param key - Option key
 */
function isChecked(key: string): boolean {
	return currentValues.value.includes(key) !== props.invert
}

/**
 * Add or remove an option from the selection.
 *
 * @param key - Option key
 * @param checked - New checkbox state
 */
function toggle(key: string, checked: boolean) {
	const selected = checked !== props.invert

	if (selected) {
		if (!currentValues.value.includes(key)) {
			props.setValue(props.field, [...currentValues.value, key])
		}
	} else {
		props.setValue(props.field, currentValues.value.filter((value) => value !== key))
	}
}
</script>
