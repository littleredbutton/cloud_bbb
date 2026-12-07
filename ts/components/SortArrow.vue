<template>
	<span v-if="name === value" class="sort_arrow">
		{{ direction < 0 ? '▼' : '▲' }}
	</span>
</template>

<script setup lang="ts">
// ------ Props ------
defineProps<{
	name: string
	value: string
	direction: number
}>()
</script>
