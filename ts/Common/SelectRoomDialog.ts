import type { Room } from './Api.ts'

import { createApp } from 'vue'
import SelectRoomDialog from '../views/SelectRoomDialog.vue'

/**
 * Mount the dialog used to select a room the user administrates or moderates.
 *
 * @return The selected room, or null if the dialog was closed without selection
 */
export function showSelectRoomDialog(): Promise<Room | null> {
	return new Promise((resolve) => {
		const mount = document.createElement('div')
		document.body.appendChild(mount)

		let selected: Room | null = null
		const app = createApp(SelectRoomDialog, {
			onSelect: (room: Room) => {
				selected = room
			},
			onClose: () => {
				app.unmount()
				mount.remove()
				resolve(selected)
			},
		})

		app.mount(mount)
	})
}
