<script setup>
import { ref, computed } from 'vue'
import { Link, router, useForm } from '@inertiajs/vue3'
import VendorDashboardLayout from "@/components/layout/vendor/VendorDashboardLayout.vue"
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardDescription from "@/components/ui/card-description.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import Button from "@/components/ui/button.vue"
import Input from "@/components/ui/input.vue"
import Select from "@/components/ui/select.vue"
import SelectContent from "@/components/ui/select-content.vue"
import SelectItem from "@/components/ui/select-item.vue"
import SelectTrigger from "@/components/ui/select-trigger.vue"
import SelectValue from "@/components/ui/select-value.vue"
import { Search, Star, Check, X, Eye, EyeOff } from 'lucide-vue-next'
import { toast } from "sonner"
import ReviewResponseModal from "@/components/reviews/ReviewResponseModal.vue"

const props = defineProps({
  reviews: {
    type: Object,
    default: () => ({ data: [], links: [], meta: {} })
  },
  products: {
    type: Array,
    default: () => []
  }
})

const filterProduct = ref("all")
const filterRating = ref("all")
const filterStatus = ref("all")
const searchTerm = ref("")

const isResponseModalOpen = ref(false)
const selectedReview = ref(undefined)

const filteredReviews = computed(() => {
  if (!props.reviews.data) return []
  return props.reviews.data.filter(review => {
    const matchesProduct = filterProduct.value === "all" || review.product_id?.toString() === filterProduct.value
    const matchesRating = filterRating.value === "all" || review.rating?.toString() === filterRating.value
    const matchesStatus = filterStatus.value === "all" || 
      (filterStatus.value === "approved" && review.is_approved) ||
      (filterStatus.value === "pending" && !review.is_approved)
    const matchesSearch = !searchTerm.value || 
      (review.comment?.toLowerCase().includes(searchTerm.value.toLowerCase()) ||
       review.buyer?.name?.toLowerCase().includes(searchTerm.value.toLowerCase()) ||
       review.product?.name?.toLowerCase().includes(searchTerm.value.toLowerCase()))
    return matchesProduct && matchesRating && matchesStatus && matchesSearch
  })
})

const handleApproveReview = (id) => {
  router.post(`/vendor/reviews/${id}/approve`, {}, {
    preserveScroll: true,
    onSuccess: () => {
      toast.success("Review approved!")
    }
  })
}

const handleHideReview = (id) => {
  router.post(`/vendor/reviews/${id}/hide`, {}, {
    preserveScroll: true,
    onSuccess: () => {
      toast.info("Review hidden.")
    }
  })
}

const handleRespondToReview = (review) => {
  selectedReview.value = {
    ...review,
    reviewerName: review.buyer?.name || 'Anonymous',
    productName: review.product?.name || 'N/A',
    date: review.created_at ? new Date(review.created_at).toLocaleDateString() : ''
  }
  isResponseModalOpen.value = true
}

const handleSaveResponse = (reviewId, responseText) => {
  const form = useForm({
    response: responseText
  })
  
  form.post(`/vendor/reviews/${reviewId}/respond`, {
    preserveScroll: true,
    onSuccess: () => {
      toast.success("Response saved!")
      isResponseModalOpen.value = false
    }
  })
}
</script>

<template>
  <VendorDashboardLayout>
    <h2 class="text-2xl font-bold tracking-tight mb-6 text-gray-900 dark:text-gray-50">Product Reviews</h2>

    <Card class="shadow-lg mb-6">
      <CardHeader>
        <CardTitle class="text-gray-900 dark:text-gray-50">Manage Customer Reviews</CardTitle>
        <CardDescription>View, filter, and moderate reviews left by your customers.</CardDescription>
      </CardHeader>
      <CardContent>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
          <div class="flex items-center space-x-2">
            <Search class="h-4 w-4 text-muted-foreground" />
            <Input
              placeholder="Search reviews..."
              v-model="searchTerm"
              class="flex-1"
            />
          </div>
          <Select :model-value="filterProduct" @update:model-value="filterProduct = $event">
            <SelectTrigger>
              <SelectValue placeholder="Filter by Product" />
            </SelectTrigger>
            <SelectContent>
              <SelectItem value="all">All Products</SelectItem>
              <SelectItem v-for="product in products" :key="product.id" :value="product.id.toString()">{{ product.name }}</SelectItem>
            </SelectContent>
          </Select>
          <Select :model-value="filterRating" @update:model-value="filterRating = $event">
            <SelectTrigger>
              <SelectValue placeholder="Filter by Rating" />
            </SelectTrigger>
            <SelectContent>
              <SelectItem value="all">All Ratings</SelectItem>
              <SelectItem value="5">5 Stars</SelectItem>
              <SelectItem value="4">4 Stars</SelectItem>
              <SelectItem value="3">3 Stars</SelectItem>
              <SelectItem value="2">2 Stars</SelectItem>
              <SelectItem value="1">1 Star</SelectItem>
            </SelectContent>
          </Select>
          <Select :model-value="filterStatus" @update:model-value="filterStatus = $event">
            <SelectTrigger>
              <SelectValue placeholder="Filter by Status" />
            </SelectTrigger>
            <SelectContent>
              <SelectItem value="all">All Statuses</SelectItem>
              <SelectItem value="pending">Pending</SelectItem>
              <SelectItem value="approved">Approved</SelectItem>
            </SelectContent>
          </Select>
        </div>
        <div v-if="filteredReviews.length > 0" class="rounded-lg border shadow-sm overflow-auto">
          <table class="w-full">
            <thead>
              <tr class="border-b">
                <th class="text-left p-4 font-semibold text-gray-900 dark:text-gray-50">Product</th>
                <th class="text-left p-4 font-semibold text-gray-900 dark:text-gray-50">Reviewer</th>
                <th class="text-left p-4 font-semibold text-gray-900 dark:text-gray-50">Rating</th>
                <th class="text-left p-4 font-semibold text-gray-900 dark:text-gray-50">Comment</th>
                <th class="text-left p-4 font-semibold text-gray-900 dark:text-gray-50">Date</th>
                <th class="text-left p-4 font-semibold text-gray-900 dark:text-gray-50">Status</th>
                <th class="text-right p-4 font-semibold text-gray-900 dark:text-gray-50">Actions</th>
              </tr>
            </thead>
            <tbody>
              <tr
                v-for="review in filteredReviews"
                :key="review.id"
                class="border-b hover:bg-gray-50 dark:hover:bg-gray-800"
              >
                <td class="p-4 text-gray-900 dark:text-gray-50">
                  {{ review.product?.name || 'N/A' }}
                </td>
                <td class="p-4 text-gray-800 dark:text-gray-200">
                  {{ review.buyer?.name || 'Anonymous' }}
                </td>
                <td class="p-4">
                  <div class="flex items-center gap-1">
                    <Star v-for="i in 5" :key="i" 
                      :class="['h-4 w-4', i <= review.rating ? 'text-yellow-400 fill-yellow-400' : 'text-gray-300']" 
                    />
                    <span class="ml-1 text-sm text-gray-600 dark:text-gray-400">{{ review.rating }}</span>
                  </div>
                </td>
                <td class="p-4 text-gray-700 dark:text-gray-300 max-w-[300px] truncate">
                  {{ review.comment || review.title || 'No comment' }}
                </td>
                <td class="p-4 text-gray-700 dark:text-gray-300">
                  {{ new Date(review.created_at).toLocaleDateString() }}
                </td>
                <td class="p-4">
                  <span 
                    :class="[
                      'px-2 py-1 rounded text-xs font-medium',
                      review.is_approved ? 'bg-green-100 text-green-800 dark:bg-green-900/20 dark:text-green-300' : 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/20 dark:text-yellow-300'
                    ]"
                  >
                    {{ review.is_approved ? 'Approved' : 'Pending' }}
                  </span>
                </td>
                <td class="p-4 text-right">
                  <div class="flex items-center justify-end gap-2">
                    <Button
                      v-if="!review.is_approved"
                      variant="ghost"
                      size="sm"
                      @click="handleApproveReview(review.id)"
                      title="Approve"
                    >
                      <Check class="h-4 w-4 text-green-600" />
                    </Button>
                    <Button
                      v-if="review.is_approved"
                      variant="ghost"
                      size="sm"
                      @click="handleHideReview(review.id)"
                      title="Hide"
                    >
                      <EyeOff class="h-4 w-4 text-amber-600" />
                    </Button>
                    <Button
                      variant="ghost"
                      size="sm"
                      @click="handleRespondToReview(review)"
                      title="Respond"
                    >
                      <Eye class="h-4 w-4" />
                    </Button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
        <div v-else class="text-center py-12 text-gray-500 dark:text-gray-400">
          <p>No reviews found</p>
        </div>

        <!-- Pagination -->
        <div v-if="props.reviews?.links && props.reviews.links.length > 3" class="mt-6 flex justify-center gap-2 flex-wrap">
          <Link
            v-for="link in props.reviews.links"
            :key="link.label"
            :href="link.url || '#'"
            @click="(e) => { if (!link.url) e.preventDefault() }"
            :class="[
              'px-4 py-2 rounded-lg border text-sm font-medium transition-colors',
              link.active
                ? 'bg-primary text-primary-foreground border-primary'
                : link.url
                  ? 'bg-background hover:bg-accent border-input'
                  : 'opacity-50 cursor-not-allowed border-input'
            ]"
            v-html="link.label"
          />
        </div>
      </CardContent>
    </Card>

    <ReviewResponseModal
      :is-open="isResponseModalOpen"
      :on-close="() => isResponseModalOpen = false"
      :review="selectedReview"
      :on-save-response="handleSaveResponse"
    />
  </VendorDashboardLayout>
</template>


