import { getFilePickerBuilder } from '@nextcloud/dialogs'
import { translate as t } from '@nextcloud/l10n'

/**
 * Ask the user for a target folder.
 *
 * @return the selected path, or null if the picker was closed
 */
export async function pickFolder(): Promise<string | null> {
	const picker = getFilePickerBuilder(t('bbb', 'Select target folder'))
		.setMultiSelect(false)
		.setMimeTypeFilter(['httpd/unix-directory'])
		.allowDirectories(true)
		.setButtonFactory((nodes, path) => {
			const target = nodes[0]?.displayname || path.split('/').pop() || '/'

			return [{
				label: t('bbb', 'Choose {target}', { target }),
				variant: 'primary',
				callback: () => undefined,
			}]
		})
		.build()

	try {
		return await picker.pick()
	} catch {
		return null
	}
}
