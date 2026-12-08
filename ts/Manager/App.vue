<template>
	<NcContent appName="bbb">
		<NcAppContent pageHeading="BigBlueButton">
			<RoomManager class="bbb-app-content" />
		</NcAppContent>
	</NcContent>
</template>

<script setup lang="ts">
import NcAppContent from '@nextcloud/vue/components/NcAppContent'
import NcContent from '@nextcloud/vue/components/NcContent'
import RoomManager from './RoomManager.vue'
</script>

<style scoped lang="scss">
.bbb-app-content {
	padding: calc(var(--default-grid-baseline) * 4);
}
</style>
