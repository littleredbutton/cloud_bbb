import { n } from '@nextcloud/l10n'

import './waiting.scss'

let countdown = 30

const interval = window.setInterval(() => {
	countdown--

	const element = document.getElementById('bbb-waiting-text')
	if (element) {
		element.textContent = n(
			'bbb',
			'This room is not open yet. We will try it again in %n second. Please wait.',
			'This room is not open yet. We will try it again in %n seconds. Please wait.',
			countdown,
		)
	}

	if (countdown === 0) {
		window.clearInterval(interval)
		window.location.reload()
	}
}, 1000)
