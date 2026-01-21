<script setup>
import VendorDashboardLayout from "@/components/layout/vendor/VendorDashboardLayout.vue"
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardDescription from "@/components/ui/card-description.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import Separator from "@/components/ui/separator.vue"
import ReviewTrendChart from "@/components/reviews/ReviewTrendChart.vue"
import TopLowRatedProducts from "@/components/reviews/TopLowRatedProducts.vue"

const props = defineProps({
  reviewTrendData: {
    type: Array,
    default: () => []
  },
  topRatedProducts: {
    type: Array,
    default: () => []
  },
  lowRatedProducts: {
    type: Array,
    default: () => []
  }
})
</script>

<template>
  <VendorDashboardLayout>
    <h2 class="text-2xl font-bold tracking-tight mb-6 text-gray-900 dark:text-gray-50">Review Analytics</h2>

    <Card class="shadow-lg mb-6">
      <CardHeader>
        <CardTitle class="text-gray-900 dark:text-gray-50">Review Trends Over Time</CardTitle>
        <CardDescription>Monitor the volume and average rating of your product reviews.</CardDescription>
      </CardHeader>
      <CardContent>
        <ReviewTrendChart :data="reviewTrendData || []" />
      </CardContent>
    </Card>

    <Separator class="my-8" />

    <Card class="shadow-lg">
      <CardHeader>
        <CardTitle class="text-gray-900 dark:text-gray-50">Product Performance by Reviews</CardTitle>
        <CardDescription>Identify your best and worst-performing products based on customer feedback.</CardDescription>
      </CardHeader>
      <CardContent>
        <TopLowRatedProducts
          :top-rated="topRatedProducts || []"
          :low-rated="lowRatedProducts || []"
        />
      </CardContent>
    </Card>
  </VendorDashboardLayout>
</template>


