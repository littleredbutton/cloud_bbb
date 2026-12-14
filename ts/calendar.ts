import type { App } from 'vue'

import { showError } from '@nextcloud/dialogs'
import { translate as t } from '@nextcloud/l10n'
import { createApp, h } from 'vue'
import NcButton from '@nextcloud/vue/components/NcButton'
import iconBBBInline from '../img/app-dark.svg?raw'
import { api } from './Common/Api.ts'
import { logger } from './Common/logger.ts'
import { showSelectRoomDialog } from './Common/SelectRoomDialog.ts'

import './calendar.scss'

/**
 * Where to insert the button in one of the Calendar event editors, and how to
 * find the location field from the inserted button.
 *
 * Calendar exposes no extension point for its editors, so these rely on its
 * CSS classes (checked against Calendar 6.x).
 */
interface EditorTarget {
	anchor: string
	insert: (anchor: Element, host: HTMLElement) => void
	field: (host: HTMLElement) => HTMLElement | null
	compact: boolean
}

const HOST_CLASS = 'bbb-calendar-room'

const targets: EditorTarget[] = [
	{
		// Popover editor: the location field and the Talk button share a flex row.
		anchor: '.event-popover__location-row',
		insert: (anchor, host) => anchor.append(host),
		field: (host) => host.parentElement?.querySelector<HTMLElement>('.property-text') ?? null,
		compact: true,
	},
	{
		// Full editor: right column, below the Talk button when there is one.
		anchor: '.app-full-body__right',
		insert: (anchor, host) => {
			const talk = anchor.querySelector(':scope > .property-add-talk')
			if (talk) {
				talk.after(host)
			} else {
				anchor.prepend(host)
			}
		},
		field: (host) => host.closest('.app-full-body')?.querySelector<HTMLElement>('.property-location') ?? null,
		compact: false,
	},
]

const mounted = new Map<HTMLElement, App>()

/**
 * Wait until the callback returns a value, for a few animation frames at most.
 *
 * @param lookup - Callback returning the awaited value, or null
 * @param frames - Maximum number of frames to wait
 */
async function waitFor<T>(lookup: () => T | null, frames = 10): Promise<T | null> {
	for (let i = 0; i < frames; i++) {
		const value = lookup()
		if (value) {
			return value
		}
		await new Promise((resolve) => requestAnimationFrame(resolve))
	}

	return lookup()
}

/**
 * Write the value into the Calendar location field, so that Calendar picks it
 * up through its own input handler.
 *
 * @param field - Root element of the Calendar location field
 * @param value - New location
 */
async function setLocation(field: HTMLElement, value: string): Promise<boolean> {
	if (!field.querySelector('textarea')) {
		// A location holding a link is shown as a clickable text until clicked.
		field.querySelector<HTMLElement>('.property-text__readonly-value')?.click()
	}

	const textarea = await waitFor(() => field.querySelector('textarea'))
	if (!textarea) {
		return false
	}

	textarea.value = value
	textarea.dispatchEvent(new Event('input', { bubbles: true }))

	return true
}

/**
 * Let the user pick a room and use its URL as the event location.
 *
 * @param host - Element holding the button
 * @param target - Editor the button belongs to
 */
async function selectRoom(host: HTMLElement, target: EditorTarget): Promise<void> {
	const room = await showSelectRoomDialog()
	if (!room) {
		return
	}

	const field = host.isConnected ? target.field(host) : null
	if (!field || !await setLocation(field, api.getRoomUrl(room))) {
		logger.warn('Could not find the location field of the event editor')
		showError(t('bbb', 'The room could not be set as location of the event.'))
	}
}

/**
 * Add the button to the given editor, unless it is already there.
 *
 * @param anchor - Element of the editor the button is attached to
 * @param target - Editor description
 */
function addButton(anchor: Element, target: EditorTarget): void {
	if (anchor.querySelector(`:scope > .${HOST_CLASS}`)) {
		return
	}

	const host = document.createElement('div')
	host.classList.add(HOST_CLASS, target.compact ? `${HOST_CLASS}--compact` : `${HOST_CLASS}--full`)
	target.insert(anchor, host)

	const label = t('bbb', 'Select a BBB room')
	const icon = () => h('span', { class: `${HOST_CLASS}__icon`, innerHTML: iconBBBInline })
	const onClick = () => selectRoom(host, target)
	const app = createApp({
		render: () => (target.compact
			? h(NcButton, { variant: 'secondary', ariaLabel: label, title: label, onClick }, { icon })
			: [icon(), h(NcButton, { variant: 'secondary', wide: true, onClick }, { default: () => label })]),
	})
	app.mount(host)
	mounted.set(host, app)
}

/**
 * Unmount the buttons whose editor was closed.
 */
function cleanUp(): void {
	for (const [host, app] of mounted) {
		if (!host.isConnected) {
			app.unmount()
			mounted.delete(host)
		}
	}
}

/**
 * Add the button to every open editor and release those of closed editors.
 */
function update(): void {
	cleanUp()
	for (const target of targets) {
		document.querySelectorAll(target.anchor).forEach((anchor) => addButton(anchor, target))
	}
}

/**
 * Whether the mutations added or removed elements, the only changes that can
 * open or close an editor.
 *
 * @param mutations - Observed mutations
 */
function changesElements(mutations: MutationRecord[]): boolean {
	return mutations.some((mutation) => [...Array.from(mutation.addedNodes), ...Array.from(mutation.removedNodes)]
		.some((node) => node.nodeType === Node.ELEMENT_NODE && !(node as Element).classList.contains(HOST_CLASS)))
}

let scheduled = false
const observer = new MutationObserver((mutations) => {
	if (scheduled || !changesElements(mutations)) {
		return
	}
	scheduled = true
	requestAnimationFrame(() => {
		scheduled = false
		update()
	})
})

observer.observe(document.getElementById('content') ?? document.body, { childList: true, subtree: true })
update()
