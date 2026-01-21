<script setup>
import { computed, ref } from 'vue'
import { usePage } from '@inertiajs/vue3'
import AdminSidebar from "./AdminSidebar.vue"
import AdminNavbar from "./AdminNavbar.vue"

const page = usePage()
const unreadNotifications = computed(() => {
  return page.props.stats?.unread_notifications || 0
})

const sidebarOpen = ref(false)
const toggleSidebar = () => {
  sidebarOpen.value = !sidebarOpen.value
}
const updateSidebarOpen = (value) => {
  sidebarOpen.value = value
}
</script>

<template>
  <div class="min-h-screen w-full bg-white dark:bg-gray-900 transition-colors duration-200">
    <!-- Sidebar -->
    <AdminSidebar :open="sidebarOpen" @update:open="updateSidebarOpen" />
    
    <!-- Main Content Area -->
    <div class="flex flex-col min-h-screen w-full lg:ml-[280px] lg:w-[calc(100%-280px)]">
      <!-- Header - Sticky at top -->
      <AdminNavbar :unread-notifications="unreadNotifications" @toggle-sidebar="toggleSidebar" />
      
      <!-- Main Content -->
      <main class="flex-1 w-full overflow-x-hidden bg-white dark:bg-gray-900 relative transition-colors duration-200">
        <div class="relative z-10">
          <slot />
        </div>
      </main>
    </div>
  </div>
</template>
