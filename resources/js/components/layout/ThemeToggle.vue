<script setup>
import { ref, watchEffect, onMounted, inject } from 'vue'
import { Moon, Sun } from 'lucide-vue-next'
import Button from "@/components/ui/button.vue"
import DropdownMenu from "@/components/ui/dropdown-menu.vue"
import DropdownMenuContent from "@/components/ui/dropdown-menu-content.vue"
import DropdownMenuItem from "@/components/ui/dropdown-menu-item.vue"
import DropdownMenuTrigger from "@/components/ui/dropdown-menu-trigger.vue"

// Dark mode state
const isDark = ref(false)
const currentTheme = ref('system')
const dropdownMenu = inject('dropdownMenu', null)

// Initialize theme from localStorage or system preference
onMounted(() => {
  if (typeof window !== 'undefined') {
    const savedTheme = localStorage.getItem('theme') || 'system'
    currentTheme.value = savedTheme
    
    // Sync with app.js initialization
    const html = document.documentElement
    if (html.classList.contains('dark')) {
      isDark.value = true
    } else {
      isDark.value = false
    }
    
    // Apply theme if not already applied
    applyTheme(savedTheme)
  }
})

// Apply theme
const applyTheme = (theme) => {
  if (theme === 'light') {
    isDark.value = false
    document.documentElement.classList.remove('dark')
    localStorage.setItem('theme', 'light')
  } else if (theme === 'dark') {
    isDark.value = true
    document.documentElement.classList.add('dark')
    localStorage.setItem('theme', 'dark')
  } else if (theme === 'system') {
    const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches
    isDark.value = prefersDark
    if (prefersDark) {
      document.documentElement.classList.add('dark')
    } else {
      document.documentElement.classList.remove('dark')
    }
    localStorage.setItem('theme', 'system')
  }
  currentTheme.value = theme
}

// Function to set theme explicitly
const setTheme = (theme, event) => {
  if (event) {
    event.preventDefault()
    event.stopPropagation()
  }
  
  applyTheme(theme)
  
  // Force update the icon state
  isDark.value = theme === 'dark' || (theme === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches)
  
  // Close dropdown menu if open
  if (dropdownMenu && dropdownMenu.closeMenu) {
    setTimeout(() => {
      dropdownMenu.closeMenu()
    }, 100)
  }
}

// Watch for system theme changes
if (typeof window !== 'undefined') {
  window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', (e) => {
    if (currentTheme.value === 'system') {
      applyTheme('system')
    }
  })
}
</script>

<template>
  <DropdownMenu>
    <DropdownMenuTrigger as-child>
      <Button variant="ghost" size="icon" class="hover:bg-gray-100 dark:hover:bg-gray-800 relative cursor-pointer" style="pointer-events: auto;">
        <Sun class="h-5 w-5 rotate-0 scale-100 transition-all dark:-rotate-90 dark:scale-0 text-gray-700 dark:text-gray-300" />
        <Moon class="absolute h-5 w-5 rotate-90 scale-0 transition-all dark:rotate-0 dark:scale-100 text-gray-700 dark:text-gray-300" />
        <span class="sr-only">Toggle theme</span>
      </Button>
    </DropdownMenuTrigger>
    <DropdownMenuContent align="end">
      <DropdownMenuItem @click.stop="(e) => setTheme('light', e)" class="cursor-pointer hover:bg-gray-50 dark:hover:bg-gray-800">
        Light
      </DropdownMenuItem>
      <DropdownMenuItem @click.stop="(e) => setTheme('dark', e)" class="cursor-pointer hover:bg-gray-50 dark:hover:bg-gray-800">
        Dark
      </DropdownMenuItem>
      <DropdownMenuItem @click.stop="(e) => setTheme('system', e)" class="cursor-pointer hover:bg-gray-50 dark:hover:bg-gray-800">
        System
      </DropdownMenuItem>
    </DropdownMenuContent>
  </DropdownMenu>
</template>
