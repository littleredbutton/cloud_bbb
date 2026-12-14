import { createAppConfig } from '@nextcloud/vite-config'
import { join } from 'node:path'

export default createAppConfig({
	main: join(import.meta.dirname, 'ts', 'main.ts'),
	personal: join(import.meta.dirname, 'ts', 'personal.ts'),
	restrictions: join(import.meta.dirname, 'ts', 'Restrictions', 'index.ts'),
	admin: join(import.meta.dirname, 'ts', 'admin.ts'),
	filelist: join(import.meta.dirname, 'ts', 'filelist.ts'),
	calendar: join(import.meta.dirname, 'ts', 'calendar.ts'),
	join: join(import.meta.dirname, 'ts', 'join.ts'),
	waiting: join(import.meta.dirname, 'ts', 'waiting.ts'),
}, {
	inlineCSS: { relativeCSSInjection: true },
	extractLicenseInformation: {
		includeSourceMaps: true,
	},
})
