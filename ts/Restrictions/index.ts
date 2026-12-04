import { createApp } from 'vue'
import App from './App.vue'

import '../Manager/App.scss'

const root = document.getElementById('bbb-restrictions')
if (root) {
	createApp(App).mount(root)
}
