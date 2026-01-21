<script setup>
import { ref } from 'vue'
import VendorDashboardLayout from "@/components/layout/vendor/VendorDashboardLayout.vue"
import Button from "@/components/ui/button.vue"
import { PlusCircle } from 'lucide-vue-next'
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import CardDescription from "@/components/ui/card-description.vue"
import { toast } from "sonner"
import PromotionDealTable from "@/components/coupons/PromotionDealTable.vue"
import PromotionDealModal from "@/components/coupons/PromotionDealModal.vue"

const promotions = ref([
  { id: "P001", name: "Holiday Sale", type: "discount", discountValue: "25% off all items", startDate: "2023-12-01", endDate: "2023-12-31", status: "scheduled" },
  { id: "P002", name: "Buy 1 Get 1 Free", type: "bogo", discountValue: "BOGO on selected apparel", startDate: "2023-11-01", endDate: "2023-11-15", status: "active" },
  { id: "P003", name: "Free Shipping Weekend", type: "free_shipping", discountValue: "Free shipping on all orders", startDate: "2023-10-20", endDate: "2023-10-22", status: "expired" },
])

const isModalOpen = ref(false)
const editingPromotion = ref(undefined)

const handleCreatePromotion = () => {
  editingPromotion.value = undefined
  isModalOpen.value = true
}

const handleEditPromotion = (promotion) => {
  editingPromotion.value = promotion
  isModalOpen.value = true
}

const handleDeletePromotion = (id) => {
  promotions.value = promotions.value.filter((promo) => promo.id !== id)
  toast.success("Promotion deleted successfully!")
}

const handleSavePromotion = (promotion) => {
  if (editingPromotion.value) {
    promotions.value = promotions.value.map((promo) => (promo.id === promotion.id ? promotion : promo))
    toast.success("Promotion updated successfully!")
  } else {
    promotions.value = [...promotions.value, { ...promotion, id: `promo-${Date.now()}` }]
    toast.success("Promotion created successfully!")
  }
}
</script>

<template>
  <VendorDashboardLayout>
    <h2 class="text-2xl font-bold tracking-tight mb-6 text-gray-900 dark:text-gray-50">Promotions & Deals</h2>

    <Card class="shadow-lg">
      <CardHeader class="flex flex-row items-center justify-between space-y-0 pb-2">
        <CardTitle class="text-gray-900 dark:text-gray-50">Manage Your Promotions</CardTitle>
        <Button class="bg-jumia-yellow hover:bg-jumia-yellow/80 text-black shadow-md" @click="handleCreatePromotion">
          <PlusCircle class="mr-2 h-4 w-4" /> Add Promotion
        </Button>
      </CardHeader>
      <CardContent>
        <PromotionDealTable :promotions="promotions" :on-edit="handleEditPromotion" :on-delete="handleDeletePromotion" />
      </CardContent>
    </Card>
    <PromotionDealModal
      :is-open="isModalOpen"
      :on-close="() => isModalOpen = false"
      :on-save="handleSavePromotion"
      :initial-data="editingPromotion"
    />
  </VendorDashboardLayout>
</template>


