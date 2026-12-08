import { createApp } from 'vue'
import SendFileDialog from '../views/SendFileDialog.vue'

/**
 * Mount the dialog used to select the room the file is sent to.
 *
 * @param fileId - Id of the file
 * @param filename - Name of the file
 */
export function showSendFileDialog(fileId: number, filename: string): void {
	const mount = document.createElement('div')
	document.body.appendChild(mount)

	const app = createApp(SendFileDialog, {
		fileId,
		filename,
		onClose: () => {
			app.unmount()
			mount.remove()
		},
	})

	app.mount(mount)
}
