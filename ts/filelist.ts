import type { IFileAction } from '@nextcloud/files'

import { registerFileAction } from '@nextcloud/files'
import { translate as t } from '@nextcloud/l10n'
import { createApp } from 'vue'
import SendFileDialog from './views/SendFileDialog.vue'
import iconBBBInline from '../img/app-dark.svg?raw'

const mimeTypes: readonly string[] = [
	'application/pdf',
	'application/vnd.oasis.opendocument.presentation',
	'application/vnd.oasis.opendocument.text',
	'application/vnd.oasis.opendocument.spreadsheet',
	'application/vnd.oasis.opendocument.graphics',
	'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
	'application/vnd.openxmlformats-officedocument.presentationml.presentation',
	'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
	'application/msword',
	'application/vnd.ms-powerpoint',
	'application/vnd.ms-excel',
	'image/jpeg',
	'image/png',
	'text/plain',
	'text/rtf',
]

/**
 * Mount the dialog used to select the room the file is sent to.
 *
 * @param fileId - Id of the file
 * @param filename - Name of the file
 */
function showSendFileDialog(fileId: number, filename: string): void {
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

const sendToBBBAction: IFileAction = {
	id: 'bbb-send-file',
	displayName: () => t('bbb', 'Send to BBB'),
	iconSvgInline: () => iconBBBInline,
	enabled: ({ nodes }) => nodes.length > 0 && nodes.every((node) => !!node.mime && mimeTypes.includes(node.mime)),
	exec: async ({ nodes }) => {
		const [node] = nodes
		if (!node?.fileid) {
			return null
		}

		showSendFileDialog(node.fileid, node.displayname)
		return null
	},
	order: 20,
}

registerFileAction(sendToBBBAction)
