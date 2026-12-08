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
			<em v-html="description" />
		</p>
	</div>
</template>

<script setup lang="ts">
import NcCheckboxRadioSwitch from '@nextcloud/vue/components/NcCheckboxRadioSwitch'

// ------ Props ------
withDefaults(defineProps<{
	id: string
	label: string
	modelValue: boolean
	/** Translated HTML returned by `t()`, which sanitizes it */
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
