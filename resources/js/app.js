import './bootstrap';
import '../css/app.css';
import 'bootstrap-icons/font/bootstrap-icons.css';
import 'vue-sonner/style.css';

import { createApp, h } from 'vue'
import { createInertiaApp } from '@inertiajs/vue3'
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers'
import AppWrapper from './components/AppWrapper.vue'

// Initialize dark mode on page load
if (typeof window !== 'undefined') {
  const savedTheme = localStorage.getItem('theme') || 'system'
  const html = document.documentElement
  
  if (savedTheme === 'dark') {
    html.classList.add('dark')
  } else if (savedTheme === 'light') {
    html.classList.remove('dark')
  } else if (savedTheme === 'system') {
    const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches
    if (prefersDark) {
      html.classList.add('dark')
    } else {
      html.classList.remove('dark')
    }
  }
  
  // Watch for system theme changes
  window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', (e) => {
    if (localStorage.getItem('theme') === 'system') {
      if (e.matches) {
        html.classList.add('dark')
      } else {
        html.classList.remove('dark')
      }
    }
  })
}

createInertiaApp({
    title: (title) => `${title} - Vendor Dashboard`,
    resolve: (name) =>
        resolvePageComponent(
            `./pages/${name}.vue`,
            import.meta.glob('./pages/**/*.vue')
        ),
    setup({ el, App, props, plugin }) {
        const app = createApp({ 
            render: () => h(AppWrapper, {}, {
                default: () => h(App, props)
            })
        })
            .use(plugin)
        
        return app.mount(el)
    },
    progress: {
        color: '#f97316',
        showSpinner: false,
    },
})

