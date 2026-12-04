import axios from '@nextcloud/axios'
import { showError, showSuccess, showWarning } from '@nextcloud/dialogs'
import { translate as t } from '@nextcloud/l10n'
import { generateOcsUrl, generateUrl } from '@nextcloud/router'
import { api } from './Api.ts'

/**
 * Create a direct download link for a file.
 *
 * @param fileId - Id of the file to share
 */
async function createDirectShare(fileId: number): Promise<string> {
	const url = generateOcsUrl('apps/dav/api/v1/', undefined, {
		ocsVersion: 1,
		escape: true,
		noRewrite: true,
	}) + 'direct'
	const createResponse = await axios.post(url, {
		fileId,
	})

	return createResponse.data?.ocs?.data?.url
}

/**
 * Open the room in a new tab, starting the meeting with the file as presentation.
 *
 * @param shareUrl - Direct link to the file
 * @param filename - Name of the file
 * @param roomUid - Uid of the room
 */
function createRoomWithFile(shareUrl: string, filename: string, roomUid: string) {
	const joinUrl = generateUrl('/apps/bbb/b/{uid}?u={url}&filename={filename}', {
		uid: roomUid,
		url: shareUrl,
		filename,
	})

	window.open(joinUrl, '_blank', 'noopener,noreferrer')
}

/**
 * Send a file to a BBB room: insert it into the running meeting,
 * or start the meeting with this file as presentation.
 *
 * @param fileId - Id of the file
 * @param filename - Name of the file
 * @param roomUid - Uid of the room
 */
export async function sendFileToBBB(fileId: number, filename: string, roomUid: string): Promise<void> {
	const shareUrl = await createDirectShare(fileId)
	const isRunning = await api.isRunning(roomUid)

	if (!isRunning) {
		createRoomWithFile(shareUrl, filename, roomUid)
		return
	}

	try {
		const success = await api.insertDocument(roomUid, shareUrl, filename)

		if (success) {
			showSuccess(t('bbb', 'The file "{filename}" was uploaded to your room.', { filename }, undefined, { escape: false }))
		} else {
			showWarning(t('bbb', 'The file "{filename}" could not be uploaded to your room.', { filename }, undefined, { escape: false }))
		}
	} catch {
		showError(t('bbb', 'The file "{filename}" could not be uploaded to your room. Maybe your BigBlueButton server does not support this action.', { filename }, undefined, { escape: false }))
	}
}
