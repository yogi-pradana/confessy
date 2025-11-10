import { createApp, h } from 'vue'
import Dashboard from './components/Dashboard.vue'
import Submit from './components/Submit.vue'

// Simple router: mount Dashboard on /dashboard or /, Submit on /r/slug
const path = window.location.pathname || '/'

const app = createApp({
  render() {
    if (path.startsWith('/r/')) {
      return h(Submit)
    }
    return h(Dashboard)
  }
})

app.mount('#vue-app')
