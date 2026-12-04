import { getCurrentUser } from '@nextcloud/auth'
import axios from '@nextcloud/axios'
import { translate as t } from '@nextcloud/l10n'
import { confirmPassword, isPasswordConfirmationRequired, PwdConfirmationMode } from '@nextcloud/password-confirmation'
import { generateOcsUrl, generateUrl } from '@nextcloud/router'
import { api } from './Common/Api.ts'
import { logger } from './Common/logger.ts'

import './Manager/App.scss'

/**
 * Escape a string to be inserted as HTML.
 *
 * @param str - Text to escape
 */
function escapeHtml(str: string): string {
	const element = document.createElement('div')
	element.textContent = str
	return element.innerHTML
}

/**
 * Create the element showing the result of a form submission.
 *
 * @param id - Element id, which defines the style
 * @param iconClass - Icon class
 * @param message - Message to show
 */
function createResultElement(id: 'bbb-warning' | 'bbb-success', iconClass: string, message: string): HTMLElement {
	const element = document.createElement('div')
	element.id = id

	const icon = document.createElement('span')
	icon.className = `icon ${iconClass} icon-visible`

	element.append(icon, ' ', message)

	return element
}

/**
 * Show a result element below a form.
 *
 * @param form - Submitted form
 * @param element - Result element
 * @param timeout - Delay in ms after which the result is removed
 */
function showResult(form: HTMLFormElement, element: HTMLElement, timeout?: number) {
	const resultElement = form.querySelector('.bbb-result')
	if (!resultElement) {
		return
	}

	resultElement.replaceChildren(element)

	if (timeout) {
		window.setTimeout(() => element.remove(), timeout)
	}
}

/**
 * Show the success message below a form.
 *
 * @param form - Submitted form
 */
function showSuccessResult(form: HTMLFormElement) {
	showResult(form, createResultElement('bbb-success', 'icon-checkmark', t('bbb', 'Settings saved')), 3000)
}

/**
 * Show a warning below a form.
 *
 * @param form - Submitted form
 * @param message - Warning to show
 */
function showWarningResult(form: HTMLFormElement, message: string) {
	showResult(form, createResultElement('bbb-warning', 'icon-error-color', message))
}

/**
 * Store an app config value, asking for the password if needed.
 *
 * @param key - Config key
 * @param value - Config value
 */
async function setAppConfigValue(key: string, value: string) {
	if (isPasswordConfirmationRequired(PwdConfirmationMode.Lax)) {
		await confirmPassword()
	}

	await axios.post(generateOcsUrl('apps/provisioning_api/api/v1/config/apps/{app}/{key}', { app: 'bbb', key }), { value })
}

/**
 * Check the BigBlueButton server credentials, then store them.
 *
 * @param url - API URL
 * @param secret - API secret
 */
async function saveApiSettings(url: string, secret: string) {
	url += url.endsWith('/') ? '' : '/'

	const result = await api.checkServer(url, secret)
	if (result !== 'success') {
		throw result
	}

	await setAppConfigValue('api.url', url)
	await setAppConfigValue('api.secret', secret)
}

/**
 * Validate and store the URL shortener.
 *
 * @param shortener - Shortener URL template
 */
async function saveAppSettings(shortener: string) {
	if (shortener && shortener.indexOf('https://') !== 0) {
		throw 'https'
	}

	if (shortener && shortener.indexOf('{token}') < 0) {
		throw 'token'
	}

	await setAppConfigValue('app.shortener', shortener)
}

/**
 * Render the shortener URL template with example values.
 *
 * @param shortener - Shortener URL template
 */
function generateExampleShortener(shortener: string): string {
	const userId = getCurrentUser()?.uid ?? ''

	return escapeHtml(shortener)
		.replace(/\{user\}/g, `<strong>${escapeHtml(userId)}</strong>`)
		.replace(/\{token\}/g, '<strong>your_room_id</strong>')
}

/**
 * Show an example URL and web server configuration for the shortener.
 *
 * @param value - Shortener URL template
 */
function updateShortenerExample(value: string) {
	const exampleElement = document.getElementById('bbb-shortener-example')
	if (!exampleElement) {
		return
	}

	if (!value || value.indexOf('https://') !== 0 || value.indexOf('{token}') < 0) {
		exampleElement.textContent = t('bbb', 'URL has to start with https:// and contain {token}. Additionally the {user} placeholder can be used.')
		return
	}

	const target = window.location.origin + generateUrl('apps/bbb/b/$1')
	const url = new URL(value)
	const rewritePath = '^' + url.pathname.replace(/^\//, '').replace(/%7Buser%7D/g, '.+').replace(/%7Btoken%7D/g, '(.+)')
	const hostname = escapeHtml(url.hostname)
	const rule = escapeHtml(rewritePath)
	const escapedTarget = escapeHtml(target)

	exampleElement.innerHTML = `<p>${generateExampleShortener(value)}</p>
		<details>
		<summary>${escapeHtml(t('bbb', 'Example configuration for Apache and Nginx'))}</summary>
		<pre>#Apache with mod_rewrite
ServerName    ${hostname}
RewriteEngine on
RewriteRule   "${rule}"  "${escapedTarget}"  [R=307,L]

#Nginx config
server_name ${hostname};
rewrite ${rule} ${escapedTarget} last;
return 307;</pre></details>
		`
}

/**
 * Attach the event handlers of the admin settings.
 */
function init() {
	const apiForm = document.getElementById('bbb-api') as HTMLFormElement | null
	apiForm?.addEventListener('submit', (ev) => {
		ev.preventDefault()

		const apiUrl = apiForm.elements.namedItem('api.url') as HTMLInputElement | null
		const apiSecret = apiForm.elements.namedItem('api.secret') as HTMLInputElement | null
		if (!apiUrl || !apiSecret) {
			return
		}

		saveApiSettings(apiUrl.value, apiSecret.value).then(() => {
			showSuccessResult(apiForm)
		}).catch((err) => {
			let message = t('bbb', 'Unexpected error occurred')

			if (err === 'invalid-url') {
				message = t('bbb', 'API URL is invalid')
			} else if (err === 'invalid-secret') {
				message = t('bbb', 'API secret is invalid')
			}

			showWarningResult(apiForm, message)
		})
	})

	const shortenerForm = document.getElementById('bbb-shortener') as HTMLFormElement | null
	const shortenerInput = shortenerForm?.elements.namedItem('app.shortener') as HTMLInputElement | null

	shortenerForm?.addEventListener('submit', (ev) => {
		ev.preventDefault()

		if (!shortenerInput) {
			return
		}

		saveAppSettings(shortenerInput.value).then(() => {
			showSuccessResult(shortenerForm)
		}).catch((err) => {
			let message = t('bbb', 'Unexpected error occurred')

			if (err === 'https') {
				message = t('bbb', 'URL has to start with HTTPS')
			} else if (err === 'token') {
				message = t('bbb', 'URL has to contain the {token} placeholder')
			}

			logger.warn('Could not save app settings', { error: err })

			showWarningResult(shortenerForm, message)
		})
	})

	if (shortenerInput) {
		shortenerInput.addEventListener('keyup', () => updateShortenerExample(shortenerInput.value))
		updateShortenerExample(shortenerInput.value)
	}

	document.querySelectorAll<HTMLInputElement>('.bbb-setting[type="checkbox"]').forEach((inputElement) => {
		inputElement.addEventListener('change', () => {
			setAppConfigValue(inputElement.name, inputElement.checked.toString()).catch((err) => {
				logger.warn(`Could not save setting ${inputElement.name}`, { error: err })
			})
		})
	})
}

if (document.readyState === 'loading') {
	document.addEventListener('DOMContentLoaded', init)
} else {
	init()
}
