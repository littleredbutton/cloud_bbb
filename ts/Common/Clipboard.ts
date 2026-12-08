import { showError, showSuccess } from '@nextcloud/dialogs'
import { translate as t } from '@nextcloud/l10n'

/**
 * Copy a text to the clipboard and notify the user about the result.
 *
 * @param text - Text to copy
 */
export async function copyToClipboard(text: string): Promise<void> {
	try {
		await navigator.clipboard.writeText(text)
		showSuccess(t('bbb', 'Copied to clipboard'))
	} catch {
		showError(t('bbb', 'Could not copy to clipboard'))
		window.prompt(t('bbb', 'Please copy the link manually:'), text)
	}
}
