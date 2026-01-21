<script setup>
import { ref } from 'vue'
import VendorDashboardLayout from "@/components/layout/vendor/VendorDashboardLayout.vue"
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardDescription from "@/components/ui/card-description.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import Separator from "@/components/ui/separator.vue"
import { toast } from "sonner"
import ApiKeysTable from "@/components/advanced/ApiKeysTable.vue"
import GenerateApiKeyForm from "@/components/advanced/GenerateApiKeyForm.vue"

const apiKeys = ref([
  { id: "AK001", name: "Marketing CRM", key: "sk_live_********************", permissions: "read_write", lastUsed: "2023-11-05", status: "active" },
  { id: "AK002", name: "Inventory Sync", key: "sk_live_********************", permissions: "full_access", lastUsed: "2023-11-04", status: "active" },
  { id: "AK003", name: "Analytics Dashboard", key: "sk_live_********************", permissions: "read_only", lastUsed: "2023-10-20", status: "revoked" },
])

const handleGenerateApiKey = (newKeyData) => {
  const newKey = {
    id: `AK${Date.now()}`,
    ...newKeyData,
    key: newKeyData.key.replace(/.(?=.{4})/g, '*'),
    lastUsed: "Never",
    status: "active",
  }
  apiKeys.value = [...apiKeys.value, newKey]
  toast.success("New API key generated and added!")
}

const handleRevokeApiKey = (id) => {
  apiKeys.value = apiKeys.value.map(key => 
    key.id === id ? { ...key, status: "revoked" } : key
  )
  toast.info("API key revoked successfully!")
}

const handleCopyApiKey = (key) => {
  navigator.clipboard.writeText(key)
  toast.info("API key copied to clipboard!")
}
</script>

<template>
  <VendorDashboardLayout>
    <h2 class="text-2xl font-bold tracking-tight mb-6 text-gray-900 dark:text-gray-50">API Keys & Integrations</h2>

    <Card class="shadow-lg mb-6">
      <CardHeader>
        <CardTitle class="text-gray-900 dark:text-gray-50">Your API Keys</CardTitle>
        <CardDescription>Manage your API keys for secure external integrations.</CardDescription>
      </CardHeader>
      <CardContent>
        <ApiKeysTable
          :api-keys="apiKeys"
          :on-revoke="handleRevokeApiKey"
          :on-copy="handleCopyApiKey"
        />
      </CardContent>
    </Card>

    <Separator class="my-8" />

    <GenerateApiKeyForm :on-generate="handleGenerateApiKey" />
  </VendorDashboardLayout>
</template>


