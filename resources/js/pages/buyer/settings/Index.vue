<script setup>
import BuyerDashboardLayout from "@/components/layout/buyer/BuyerDashboardLayout.vue"
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import Button from "@/components/ui/button.vue"
import Input from "@/components/ui/input.vue"
import Label from "@/components/ui/label.vue"
import { useForm } from '@inertiajs/vue3'
import { User, Lock, Shield } from 'lucide-vue-next'
import { ref } from 'vue'

const props = defineProps({
  buyer: {
    type: Object,
    default: () => ({})
  }
})

const activeTab = ref('profile')

const profileForm = useForm({
  name: props.buyer.name || '',
  email: props.buyer.email || '',
  phone: props.buyer.phone || '',
  address: props.buyer.address || '',
})

const passwordForm = useForm({
  current_password: '',
  password: '',
  password_confirmation: '',
})

const updateProfile = () => {
  profileForm.put('/buyer/settings/profile', {
    preserveScroll: true,
  })
}

const updatePassword = () => {
  passwordForm.put('/buyer/settings/password', {
    preserveScroll: true,
    onSuccess: () => {
      passwordForm.reset()
    }
  })
}
</script>

<template>
  <BuyerDashboardLayout>
    <div class="p-4 lg:p-6">
      <div class="mb-6">
        <h1 class="text-3xl font-bold text-gray-900 dark:text-white mb-2">Account Settings</h1>
        <p class="text-gray-600 dark:text-gray-400">Manage your account information and preferences</p>
      </div>

      <div class="grid grid-cols-1 lg:grid-cols-4 gap-6">
        <!-- Sidebar -->
        <div>
          <Card>
            <CardContent class="pt-6">
              <nav class="space-y-2">
                <button
                  @click="activeTab = 'profile'"
                  :class="[
                    'w-full text-left px-4 py-2 rounded-lg transition-colors',
                    activeTab === 'profile'
                      ? 'bg-[#F68B1E] text-white'
                      : 'hover:bg-gray-100 dark:hover:bg-gray-800'
                  ]"
                >
                  <User class="h-4 w-4 inline mr-2" />
                  Profile
                </button>
                <button
                  @click="activeTab = 'password'"
                  :class="[
                    'w-full text-left px-4 py-2 rounded-lg transition-colors',
                    activeTab === 'password'
                      ? 'bg-[#F68B1E] text-white'
                      : 'hover:bg-gray-100 dark:hover:bg-gray-800'
                  ]"
                >
                  <Lock class="h-4 w-4 inline mr-2" />
                  Password
                </button>
                <button
                  @click="activeTab = 'privacy'"
                  :class="[
                    'w-full text-left px-4 py-2 rounded-lg transition-colors',
                    activeTab === 'privacy'
                      ? 'bg-[#F68B1E] text-white'
                      : 'hover:bg-gray-100 dark:hover:bg-gray-800'
                  ]"
                >
                  <Shield class="h-4 w-4 inline mr-2" />
                  Privacy
                </button>
              </nav>
            </CardContent>
          </Card>
        </div>

        <!-- Content -->
        <div class="lg:col-span-3">
          <!-- Profile Tab -->
          <Card v-if="activeTab === 'profile'">
            <CardHeader>
              <CardTitle>Profile Information</CardTitle>
            </CardHeader>
            <CardContent>
              <form @submit.prevent="updateProfile" class="space-y-4">
                <div>
                  <Label for="name">Full Name</Label>
                  <Input id="name" v-model="profileForm.name" required />
                  <p v-if="profileForm.errors.name" class="text-sm text-red-500">{{ profileForm.errors.name }}</p>
                </div>
                <div>
                  <Label for="email">Email</Label>
                  <Input id="email" type="email" v-model="profileForm.email" required />
                  <p v-if="profileForm.errors.email" class="text-sm text-red-500">{{ profileForm.errors.email }}</p>
                </div>
                <div>
                  <Label for="phone">Phone</Label>
                  <Input id="phone" v-model="profileForm.phone" />
                  <p v-if="profileForm.errors.phone" class="text-sm text-red-500">{{ profileForm.errors.phone }}</p>
                </div>
                <div>
                  <Label for="address">Address</Label>
                  <Input id="address" v-model="profileForm.address" />
                  <p v-if="profileForm.errors.address" class="text-sm text-red-500">{{ profileForm.errors.address }}</p>
                </div>
                <Button type="submit" class="bg-[#F68B1E] hover:bg-[#F68B1E]/90" :disabled="profileForm.processing">
                  Update Profile
                </Button>
              </form>
            </CardContent>
          </Card>

          <!-- Password Tab -->
          <Card v-if="activeTab === 'password'">
            <CardHeader>
              <CardTitle>Change Password</CardTitle>
            </CardHeader>
            <CardContent>
              <form @submit.prevent="updatePassword" class="space-y-4">
                <div>
                  <Label for="current_password">Current Password</Label>
                  <Input id="current_password" type="password" v-model="passwordForm.current_password" required />
                  <p v-if="passwordForm.errors.current_password" class="text-sm text-red-500">{{ passwordForm.errors.current_password }}</p>
                </div>
                <div>
                  <Label for="password">New Password</Label>
                  <Input id="password" type="password" v-model="passwordForm.password" required />
                  <p v-if="passwordForm.errors.password" class="text-sm text-red-500">{{ passwordForm.errors.password }}</p>
                </div>
                <div>
                  <Label for="password_confirmation">Confirm New Password</Label>
                  <Input id="password_confirmation" type="password" v-model="passwordForm.password_confirmation" required />
                  <p v-if="passwordForm.errors.password_confirmation" class="text-sm text-red-500">{{ passwordForm.errors.password_confirmation }}</p>
                </div>
                <Button type="submit" class="bg-[#F68B1E] hover:bg-[#F68B1E]/90" :disabled="passwordForm.processing">
                  Update Password
                </Button>
              </form>
            </CardContent>
          </Card>

          <!-- Privacy Tab -->
          <Card v-if="activeTab === 'privacy'">
            <CardHeader>
              <CardTitle>Privacy Settings</CardTitle>
            </CardHeader>
            <CardContent>
              <p class="text-gray-600 dark:text-gray-400">Privacy settings coming soon...</p>
            </CardContent>
          </Card>
        </div>
      </div>
    </div>
  </BuyerDashboardLayout>
</template>

