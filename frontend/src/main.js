import { createApp } from 'vue'
import App from './App.vue'
import router from './router'

// ✅ global styles
import './styles/base.css'
import './styles/table.css'
import './styles/modal.css'

import vSelect from 'vs-vue3-select'
import 'vs-vue3-select/dist/vs-vue3-select.css'

const app = createApp(App)

app.use(router)
app.component('v-select', vSelect)

app.mount('#app')
