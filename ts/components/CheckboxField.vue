<template>
	<div class="bbb-mt-1">
		<NcCheckboxRadioSwitch
			:id="`bbb-${id}`"
			:modelValue="modelValue"
			:disabled="disabled"
			@update:modelValue="emit('update:modelValue', $event)">
			{{ label }}
		</NcCheckboxRadioSwitch>

		<p v-if="description">
			<!-- eslint-disable-next-line vue/no-v-html -->
			<em v-html="sanitizeHtml(description)" />
		</p>
	</div>
</template>

<script setup lang="ts">
import NcCheckboxRadioSwitch from '@nextcloud/vue/components/NcCheckboxRadioSwitch'
import { sanitizeHtml } from '../Common/Translation.ts'

// ------ Props ------
withDefaults(defineProps<{
	id: string
	label: string
	modelValue: boolean
	description?: string
	disabled?: boolean
}>(), {
	description: '',
	disabled: false,
})

// ------ Emits ------
const emit = defineEmits<{
	'update:modelValue': [value: boolean]
}>()
</script>
