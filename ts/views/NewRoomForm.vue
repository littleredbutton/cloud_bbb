<template>
	<form action="#" @submit.prevent="submit">
		<input
			v-model="name"
			class="newgroup-name"
			:disabled="processing"
			:placeholder="t('bbb', 'Room name')">

		<input
			type="submit"
			:disabled="processing"
			:value="t('bbb', 'Create')">

		<p v-if="error">
			{{ error }}
		</p>
	</form>
</template>

<script setup lang="ts">
import { translate as t } from '@nextcloud/l10n'
import { ref } from 'vue'

// ------ Props ------
const props = defineProps<{
	addRoom: (name: string) => Promise<void>
}>()

// ------ State ------
const name = ref('')
const processing = ref(false)
const error = ref('')

// ------ Methods ------
/**
 * Submit the current value.
 */
async function submit() {
	processing.value = true
	error.value = ''

	try {
		await props.addRoom(name.value)
		name.value = ''
	} catch (err) {
		error.value = String(err)
	} finally {
		processing.value = false
	}
}
</script>
