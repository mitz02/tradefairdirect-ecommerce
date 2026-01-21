<script setup>
import LogisticsDashboardLayout from "@/components/layout/logistics/LogisticsDashboardLayout.vue"
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import Button from "@/components/ui/button.vue"
import Input from "@/components/ui/input.vue"
import Label from "@/components/ui/label.vue"
import { router, useForm } from '@inertiajs/vue3'
import { User, Mail, Phone, Lock, ToggleLeft, ToggleRight, CheckCircle } from 'lucide-vue-next'
import { ref } from 'vue'

const props = defineProps({
  logisticsUser: {
    type: Object,
    required: true
  },
  user: {
    type: Object,
    required: true
  }
})

const profileForm = useForm({
  name: props.user.name,
  email: props.user.email,
  phone: props.logisticsUser.phone,
})

const availabilityForm = useForm({
  is_online: props.logisticsUser.is_online || false,
  accepting_orders: props.logisticsUser.accepting_orders !== false,
})

const passwordForm = useForm({
  current_password: '',
  password: '',
  password_confirmation: '',
})

const updateProfile = () => {
  profileForm.put('/logistics/settings/profile', {
    preserveScroll: true,
  })
}

const updateAvailability = () => {
  availabilityForm.put('/logistics/settings/availability', {
    preserveScroll: true,
  })
}

const changePassword = () => {
  passwordForm.put('/logistics/settings/password', {
    preserveScroll: true,
    onSuccess: () => {
      passwordForm.reset()
    },
  })
}

const sendEmailVerification = () => {
  router.post('/logistics/verify/email/send', {}, {
    preserveScroll: true,
  })
}

const sendPhoneOtp = async () => {
  try {
    const response = await fetch('/logistics/verify/phone/send-otp', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content'),
      },
    })
    const data = await response.json()
    if (data.success) {
      alert('OTP sent! Check your phone. ' + (data.otp ? `OTP: ${data.otp}` : ''))
      showPhoneOtpInput.value = true
    } else {
      alert('Failed to send OTP: ' + (data.message || 'Unknown error'))
    }
  } catch (error) {
    alert('Error: ' + error.message)
  }
}

const verifyPhoneForm = useForm({
  otp: '',
})

const showPhoneOtpInput = ref(false)

const verifyPhone = () => {
  verifyPhoneForm.post('/logistics/verify/phone', {
    preserveScroll: true,
    onSuccess: () => {
      showPhoneOtpInput.value = false
      verifyPhoneForm.reset()
    },
  })
}
</script>

<template>
  <LogisticsDashboardLayout>
    <div class="p-4 lg:p-6">
      <div class="mb-6">
        <h1 class="text-3xl font-bold text-gray-900 dark:text-white mb-2">Settings</h1>
        <p class="text-gray-600 dark:text-gray-400">Manage your account settings</p>
      </div>

      <div class="space-y-6">
        <!-- Profile Settings -->
        <Card>
          <CardHeader>
            <CardTitle>Profile Information</CardTitle>
          </CardHeader>
          <CardContent>
            <form @submit.prevent="updateProfile" class="space-y-4">
              <div>
                <Label for="name">Full Name</Label>
                <Input
                  id="name"
                  v-model="profileForm.name"
                  type="text"
                  required
                  :class="{ 'border-red-500': profileForm.errors.name }"
                />
                <p v-if="profileForm.errors.name" class="text-sm text-red-500 mt-1">{{ profileForm.errors.name }}</p>
              </div>

              <div>
                <Label for="email">Email Address</Label>
                <div class="flex gap-2">
                  <Input
                    id="email"
                    v-model="profileForm.email"
                    type="email"
                    required
                    class="flex-1"
                    :class="{ 'border-red-500': profileForm.errors.email }"
                  />
                  <Button
                    v-if="!user.email_verified_at"
                    @click="sendEmailVerification"
                    type="button"
                    variant="outline"
                  >
                    Verify Email
                  </Button>
                  <div v-else class="flex items-center text-green-600 px-3">
                    <CheckCircle class="h-5 w-5 mr-1" />
                    Verified
                  </div>
                </div>
                <p v-if="profileForm.errors.email" class="text-sm text-red-500 mt-1">{{ profileForm.errors.email }}</p>
              </div>

              <div>
                <Label for="phone">Phone Number</Label>
                <div class="flex gap-2">
                  <Input
                    id="phone"
                    v-model="profileForm.phone"
                    type="tel"
                    required
                    class="flex-1"
                    :class="{ 'border-red-500': profileForm.errors.phone }"
                  />
                  <Button
                    v-if="!logisticsUser.phone_verified_at"
                    @click="sendPhoneOtp"
                    type="button"
                    variant="outline"
                  >
                    Verify Phone
                  </Button>
                  <div v-else class="flex items-center text-green-600 px-3">
                    <CheckCircle class="h-5 w-5 mr-1" />
                    Verified
                  </div>
                </div>
                <p v-if="profileForm.errors.phone" class="text-sm text-red-500 mt-1">{{ profileForm.errors.phone }}</p>
                
                <div v-if="showPhoneOtpInput" class="mt-3 p-4 bg-gray-50 dark:bg-gray-800 rounded-lg">
                  <Label>Enter OTP</Label>
                  <div class="flex gap-2 mt-2">
                    <Input
                      v-model="verifyPhoneForm.otp"
                      type="text"
                      placeholder="000000"
                      maxlength="6"
                      class="flex-1"
                    />
                    <Button @click="verifyPhone" :disabled="verifyPhoneForm.processing">
                      Verify
                    </Button>
                  </div>
                </div>
              </div>

              <Button
                type="submit"
                :disabled="profileForm.processing"
                class="bg-[#F68B1E] hover:bg-[#F68B1E]/90"
              >
                {{ profileForm.processing ? 'Updating...' : 'Update Profile' }}
              </Button>
            </form>
          </CardContent>
        </Card>

        <!-- Availability Settings -->
        <Card>
          <CardHeader>
            <CardTitle>Availability Settings</CardTitle>
          </CardHeader>
          <CardContent>
            <form @submit.prevent="updateAvailability" class="space-y-4">
              <div class="flex items-center justify-between">
                <div>
                  <p class="font-medium text-gray-900 dark:text-white">Go Online</p>
                  <p class="text-sm text-gray-500 dark:text-gray-400">Make yourself available for orders</p>
                </div>
                <label class="relative inline-flex items-center cursor-pointer">
                  <input
                    v-model="availabilityForm.is_online"
                    type="checkbox"
                    class="sr-only peer"
                  />
                  <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-[#F68B1E]/20 dark:peer-focus:ring-[#F68B1E]/30 rounded-full peer dark:bg-gray-700 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all dark:border-gray-600 peer-checked:bg-[#F68B1E]"></div>
                </label>
              </div>

              <div class="flex items-center justify-between">
                <div>
                  <p class="font-medium text-gray-900 dark:text-white">Accepting Orders</p>
                  <p class="text-sm text-gray-500 dark:text-gray-400">Allow new order requests</p>
                </div>
                <label class="relative inline-flex items-center cursor-pointer">
                  <input
                    v-model="availabilityForm.accepting_orders"
                    type="checkbox"
                    class="sr-only peer"
                  />
                  <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-[#F68B1E]/20 dark:peer-focus:ring-[#F68B1E]/30 rounded-full peer dark:bg-gray-700 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all dark:border-gray-600 peer-checked:bg-[#F68B1E]"></div>
                </label>
              </div>

              <Button
                type="submit"
                :disabled="availabilityForm.processing"
                class="bg-[#F68B1E] hover:bg-[#F68B1E]/90"
              >
                {{ availabilityForm.processing ? 'Updating...' : 'Update Availability' }}
              </Button>
            </form>
          </CardContent>
        </Card>

        <!-- Change Password -->
        <Card>
          <CardHeader>
            <CardTitle>Change Password</CardTitle>
          </CardHeader>
          <CardContent>
            <form @submit.prevent="changePassword" class="space-y-4">
              <div>
                <Label for="current_password">Current Password</Label>
                <Input
                  id="current_password"
                  v-model="passwordForm.current_password"
                  type="password"
                  required
                  :class="{ 'border-red-500': passwordForm.errors.current_password }"
                />
                <p v-if="passwordForm.errors.current_password" class="text-sm text-red-500 mt-1">{{ passwordForm.errors.current_password }}</p>
              </div>

              <div>
                <Label for="password">New Password</Label>
                <Input
                  id="password"
                  v-model="passwordForm.password"
                  type="password"
                  required
                  :class="{ 'border-red-500': passwordForm.errors.password }"
                />
                <p v-if="passwordForm.errors.password" class="text-sm text-red-500 mt-1">{{ passwordForm.errors.password }}</p>
              </div>

              <div>
                <Label for="password_confirmation">Confirm New Password</Label>
                <Input
                  id="password_confirmation"
                  v-model="passwordForm.password_confirmation"
                  type="password"
                  required
                />
              </div>

              <Button
                type="submit"
                :disabled="passwordForm.processing"
                class="bg-[#F68B1E] hover:bg-[#F68B1E]/90"
              >
                {{ passwordForm.processing ? 'Changing...' : 'Change Password' }}
              </Button>
            </form>
          </CardContent>
        </Card>
      </div>
    </div>
  </LogisticsDashboardLayout>
</template>

