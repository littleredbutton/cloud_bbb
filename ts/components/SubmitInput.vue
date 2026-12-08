<template>
	<form @submit.prevent="submit">
		<input
			:id="`bbb-${name}`"
			ref="input"
			v-model="localValue"
			:type="type"
			:name="name"
			:min="min"
			:max="max"
			@blur="submit">
	</form>
</template>

<script setup lang="ts">
import { onMounted, ref, useTemplateRef, watch } from 'vue'

// ------ Props ------
const props = withDefaults(defineProps<{
	name: string
	type?: 'text' | 'number'
	initialValue?: string | number
	focus?: boolean
	min?: number
	max?: number
}>(), {
	type: 'text',
	initialValue: '',
	focus: false,
	min: undefined,
	max: undefined,
})

// ------ Emits ------
const emit = defineEmits<{
	submitValue: [value: string]
}>()

// ------ State ------
const input = useTemplateRef<HTMLInputElement>('input')
const localValue = ref(String(props.initialValue ?? ''))

// ------ Watchers ------
watch(() => props.initialValue, (value) => {
	localValue.value = String(value ?? '')
})

// ------ Lifecycle ------
onMounted(() => {
	if (props.focus) {
		input.value?.focus()
	}
})

// ------ Methods ------
/**
 * Submit the current value.
 */
function submit() {
	emit('submitValue', String(localValue.value))
}
</script>
