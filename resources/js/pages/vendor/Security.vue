<script setup>
import { ref } from 'vue'
import VendorDashboardLayout from "@/components/layout/vendor/VendorDashboardLayout.vue"
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardDescription from "@/components/ui/card-description.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import Button from "@/components/ui/button.vue"
import Input from "@/components/ui/input.vue"
import Label from "@/components/ui/label.vue"
import Switch from "@/components/ui/switch.vue"
import Separator from "@/components/ui/separator.vue"
import { toast } from "sonner"

const currentPassword = ref("")
const newPassword = ref("")
const confirmNewPassword = ref("")
const twoFactorEnabled = ref(false)

const handleChangePassword = () => {
  if (!currentPassword.value || !newPassword.value || !confirmNewPassword.value) {
    toast.error("Please fill in all password fields.")
    return
  }
  if (newPassword.value !== confirmNewPassword.value) {
    toast.error("New password and confirmation do not match.")
    return
  }
  if (newPassword.value.length < 8) {
    toast.error("New password must be at least 8 characters long.")
    return
  }
  toast.success("Password changed successfully! (Simulated)")
  console.log("Password change request:", { currentPassword: currentPassword.value, newPassword: newPassword.value })
  currentPassword.value = ""
  newPassword.value = ""
  confirmNewPassword.value = ""
}

const handleToggleTwoFactor = (checked) => {
  twoFactorEnabled.value = checked
  if (checked) {
    toast.success("Two-factor authentication enabled! (Simulated)")
  } else {
    toast.info("Two-factor authentication disabled! (Simulated)")
  }
  console.log("2FA status:", checked)
}
</script>

<template>
  <VendorDashboardLayout>
    <h2 class="text-2xl font-bold tracking-tight mb-6 text-gray-900 dark:text-gray-50">Security Settings</h2>

    <Card class="shadow-lg mb-6 max-w-2xl mx-auto">
      <CardHeader>
        <CardTitle class="text-gray-900 dark:text-gray-50">Change Password</CardTitle>
        <CardDescription>Update your account password for enhanced security.</CardDescription>
      </CardHeader>
      <CardContent class="grid gap-6">
        <div class="grid gap-2">
          <Label for="current-password">Current Password</Label>
          <Input id="current-password" type="password" v-model="currentPassword" />
        </div>
        <div class="grid gap-2">
          <Label for="new-password">New Password</Label>
          <Input id="new-password" type="password" v-model="newPassword" />
        </div>
        <div class="grid gap-2">
          <Label for="confirm-new-password">Confirm New Password</Label>
          <Input id="confirm-new-password" type="password" v-model="confirmNewPassword" />
        </div>
        <Button @click="handleChangePassword" class="bg-jumia-yellow hover:bg-jumia-yellow/80 text-black shadow-md w-fit">
          Change Password
        </Button>
      </CardContent>
    </Card>

    <Card class="shadow-lg max-w-2xl mx-auto">
      <CardHeader>
        <CardTitle class="text-gray-900 dark:text-gray-50">Two-Factor Authentication (2FA)</CardTitle>
        <CardDescription>Add an extra layer of security to your account.</CardDescription>
      </CardHeader>
      <CardContent>
        <div class="flex items-center justify-between space-x-2">
          <Label for="two-factor-toggle" class="flex flex-col space-y-1 text-gray-700 dark:text-gray-300">
            <span>Enable Two-Factor Authentication</span>
            <span class="font-normal leading-snug text-muted-foreground">
              Require a verification code in addition to your password when signing in.
            </span>
          </Label>
          <Switch
            id="two-factor-toggle"
            :checked="twoFactorEnabled"
            @update:checked="handleToggleTwoFactor"
          />
        </div>
      </CardContent>
    </Card>
  </VendorDashboardLayout>
</template>


