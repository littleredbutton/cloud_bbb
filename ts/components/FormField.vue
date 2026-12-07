<template>
	<div class="bbb-form-element">
		<label :for="`bbb-${field}`">
			<h3>{{ label }}</h3>
		</label>

		<SubmitInput
			:name="field"
			:type="type"
			:initialValue="value"
			:min="min"
			:max="max"
			@submitValue="onSubmit" />

		<!-- eslint-disable-next-line vue/no-v-html -->
		<em v-if="description" v-html="sanitizeHtml(description)" />
	</div>
</template>

<script setup lang="ts">
import SubmitInput from './SubmitInput.vue'
import { sanitizeHtml } from '../Common/Translation.ts'

// ------ Props ------
const props = withDefaults(defineProps<{
	label: string
	field: string
	value: string | number
	type?: 'text' | 'number'
	min?: number
	max?: number
	description?: string
}>(), {
	type: 'text',
	min: undefined,
	max: undefined,
	description: '',
})

// ------ Emits ------
const emit = defineEmits<{
	update: [field: string, value: string | number]
}>()

// ------ Methods ------
/**
 * Emit the submitted value if it changed.
 *
 * @param rawValue - Value of the input
 */
function onSubmit(rawValue: string) {
	const value = props.type === 'number' ? parseInt(rawValue, 10) : rawValue

	if (value === props.value || (typeof value === 'number' && isNaN(value))) {
		return
	}

	emit('update', props.field, value)
}
</script>
