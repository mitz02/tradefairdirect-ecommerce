<script setup>
import { ref } from 'vue'
import VendorDashboardLayout from "@/components/layout/vendor/VendorDashboardLayout.vue"
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import CardDescription from "@/components/ui/card-description.vue"
import Button from "@/components/ui/button.vue"
import { PlusCircle } from 'lucide-vue-next'
import Separator from "@/components/ui/separator.vue"
import { toast } from "sonner"
import AffiliateProgramTable from "@/components/advanced/AffiliateProgramTable.vue"
import ReferralLinkGenerator from "@/components/advanced/ReferralLinkGenerator.vue"

const affiliatePrograms = ref([
  { id: "AP001", name: "Standard Affiliate Program", commissionRate: 10, status: "active", members: 120 },
  { id: "AP002", name: "Influencer Partnership", commissionRate: 15, status: "active", members: 15 },
  { id: "AP003", name: "Seasonal Promo Program", commissionRate: 8, status: "inactive", members: 50 },
])

const handleEditProgram = (program) => {
  toast.info(`Editing program: ${program.name}`)
  console.log("Edit program:", program)
}

const handleDeleteProgram = (id) => {
  affiliatePrograms.value = affiliatePrograms.value.filter(p => p.id !== id)
  toast.success("Affiliate program deleted!")
}

const handleAddProgram = () => {
  toast.info("Adding new affiliate program (simulated)")
  const newProgram = {
    id: `AP${Date.now()}`,
    name: "New Program",
    commissionRate: 5,
    status: "active",
    members: 0,
  }
  affiliatePrograms.value = [...affiliatePrograms.value, newProgram]
}
</script>

<template>
  <VendorDashboardLayout>
    <h2 class="text-2xl font-bold tracking-tight mb-6 text-gray-900 dark:text-gray-50">Affiliate & Referral Management</h2>

    <Card class="shadow-lg mb-6">
      <CardHeader class="flex flex-row items-center justify-between space-y-0 pb-2">
        <CardTitle class="text-gray-900 dark:text-gray-50">Affiliate Programs</CardTitle>
        <Button class="bg-jumia-yellow hover:bg-jumia-yellow/80 text-black shadow-md" @click="handleAddProgram">
          <PlusCircle class="mr-2 h-4 w-4" /> Add Program
        </Button>
      </CardHeader>
      <CardContent>
        <AffiliateProgramTable
          :programs="affiliatePrograms"
          :on-edit="handleEditProgram"
          :on-delete="handleDeleteProgram"
        />
      </CardContent>
    </Card>

    <Separator class="my-8" />

    <ReferralLinkGenerator base-store-url="https://yourstore.jumia.com" />
  </VendorDashboardLayout>
</template>


