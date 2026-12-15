<template>
	<span v-if="disabled">{{ value }}<slot /></span>

	<SubmitInput
		v-else-if="active"
		:name="field"
		:type="type"
		:initialValue="value"
		:min="min"
		:max="max"
		focus
		@click.stop
		@submitValue="submit" />

	<a v-else class="action-rename" @click.stop="active = true">
		{{ value }}<slot />
		<Pencil :size="16" class="bbb-rename-icon" />
	</a>
</template>

<script setup lang="ts">
import { ref } from 'vue'
import Pencil from 'vue-material-design-icons/Pencil.vue'
import SubmitInput from './SubmitInput.vue'

// ------ Props ------
const props = withDefaults(defineProps<{
	value: string | number
	field: string
	type?: 'text' | 'number'
	min?: number
	max?: number
	disabled?: boolean
	setValue: (field: string, value: string | number) => Promise<unknown>
}>(), {
	type: 'text',
	min: undefined,
	max: undefined,
	disabled: false,
})

// ------ State ------
const active = ref(false)
const submitting = ref(false)

// ------ Methods ------
/**
 * Submit the current value.
 *
 * @param rawValue - Value of the input
 */
async function submit(rawValue: string) {
	if (submitting.value) {
		return
	}

	const value = props.type === 'number' ? parseInt(rawValue, 10) : rawValue

	if (value === props.value || (typeof value === 'number' && isNaN(value))) {
		active.value = false
		return
	}

	submitting.value = true
	try {
		await props.setValue(props.field, value)
		active.value = false
	} finally {
		submitting.value = false
	}
}
</script>
