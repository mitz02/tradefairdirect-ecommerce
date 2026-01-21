<script setup>
import { Link, router } from '@inertiajs/vue3'
import VendorDashboardLayout from "@/components/layout/vendor/VendorDashboardLayout.vue"
import Button from "@/components/ui/button.vue"
import { PlusCircle } from 'lucide-vue-next'
import CouponTable from "@/components/coupons/CouponTable.vue"
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import CardDescription from "@/components/ui/card-description.vue"

const props = defineProps({
  coupons: {
    type: Object,
    required: true
  }
})

const handleEditCoupon = (coupon) => {
  router.visit(`/vendor/coupons/${coupon.id}/edit`)
}

const handleDeleteCoupon = (id) => {
  if (confirm('Are you sure you want to delete this coupon?')) {
    router.delete(`/vendor/coupons/${id}`, {
      preserveScroll: true
    })
  }
}
</script>

<template>
  <VendorDashboardLayout>
    <h2 class="text-2xl font-bold tracking-tight mb-6 text-gray-900 dark:text-gray-50">Coupons & Promotions Overview</h2>

    <Card class="shadow-lg mb-6">
      <CardHeader class="flex flex-row items-center justify-between space-y-0 pb-2">
        <CardTitle class="text-gray-900 dark:text-gray-50">All Coupons</CardTitle>
        <Link href="/vendor/coupons/create">
          <Button class="bg-jumia-yellow hover:bg-jumia-yellow/80 text-black shadow-md">
            <PlusCircle class="mr-2 h-4 w-4" /> Create New Coupon
          </Button>
        </Link>
      </CardHeader>
      <CardContent>
        <CouponTable :coupons="props.coupons.data || []" :on-edit="handleEditCoupon" :on-delete="handleDeleteCoupon" />
      </CardContent>
    </Card>

    <Card class="shadow-lg">
      <CardHeader>
        <CardTitle class="text-gray-900 dark:text-gray-50">Promotions & Deals</CardTitle>
        <CardDescription>Manage your ongoing promotions and special offers.</CardDescription>
      </CardHeader>
      <CardContent>
        <p class="text-gray-700 dark:text-gray-300 mb-4">
          For a comprehensive view and management of all your promotions and deals, visit the dedicated section.
        </p>
        <Link href="/vendor/coupons/promotions-deals">
          <Button variant="outline" class="bg-jumia-orange hover:bg-jumia-orange/80 text-white shadow-md">
            View All Promotions
          </Button>
        </Link>
      </CardContent>
    </Card>
  </VendorDashboardLayout>
</template>


