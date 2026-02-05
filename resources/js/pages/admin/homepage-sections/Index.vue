<script setup>
import AdminDashboardLayout from '@/components/layout/admin/AdminDashboardLayout.vue'
import Card from '@/components/ui/card.vue'
import CardContent from '@/components/ui/card-content.vue'
import CardHeader from '@/components/ui/card-header.vue'
import CardTitle from '@/components/ui/card-title.vue'
import CardDescription from '@/components/ui/card-description.vue'
import Button from '@/components/ui/button.vue'
import Badge from '@/components/ui/badge.vue'
import { Head, router, usePage } from '@inertiajs/vue3'
import { Grid3x3, Plus, Edit, Trash2, Power, PowerOff, Package, PackagePlus, ImageIcon, LayoutGrid, Rows2 } from 'lucide-vue-next'

const props = defineProps({
  sections: { type: Array, default: () => [] },
})

const page = usePage()
const flashSuccess = () => page.props.flash?.success || ''

const deleteSection = (section) => {
  if (confirm(`Delete section "${section.name}"? Products in this section will not be deleted.`)) {
    router.delete(`/admin/homepage-sections/${section.id}`, { preserveScroll: true })
  }
}
</script>

<template>
  <AdminDashboardLayout>
    <Head title="Homepage Sections" />
    <div class="min-h-screen bg-gradient-to-b from-gray-50 to-gray-100 dark:from-gray-900 dark:to-gray-800">
      <div class="p-4 sm:p-6 lg:p-8 max-w-6xl mx-auto">
        <!-- Header -->
        <div class="mb-6 sm:mb-8">
          <h1 class="text-2xl sm:text-3xl font-bold text-gray-900 dark:text-white mb-1 sm:mb-2">
            Homepage Sections
          </h1>
          <p class="text-sm sm:text-base text-gray-600 dark:text-gray-400 max-w-2xl">
            Create product sections or advert banner sections (1 or 2 columns). When active, each section appears on the homepage.
          </p>
        </div>

        <!-- Action buttons: primary + banner options -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6 sm:mb-8">
          <div class="flex flex-wrap items-center gap-2 sm:gap-3">
            <Button
              size="default"
              class="bg-orange-500 hover:bg-orange-600 text-white shadow-md"
              @click="router.visit('/admin/homepage-sections/create')"
            >
              <Plus class="h-4 w-4 mr-2 shrink-0" />
              <span class="hidden xs:inline">New product section</span>
              <span class="xs:hidden">Product section</span>
            </Button>
            <div class="flex flex-wrap gap-2 border-l border-gray-200 dark:border-gray-600 pl-2 sm:pl-3 ml-0 sm:ml-1">
              <Button
                variant="outline"
                size="default"
                class="border-orange-200 dark:border-orange-800 text-orange-700 dark:text-orange-300 hover:bg-orange-50 dark:hover:bg-orange-900/20"
                @click="router.visit('/admin/homepage-sections/create?section_type=advert_banner&advert_layout=one_column')"
              >
                <LayoutGrid class="h-4 w-4 mr-2 shrink-0" />
                Banner (1 col)
              </Button>
              <Button
                variant="outline"
                size="default"
                class="border-orange-200 dark:border-orange-800 text-orange-700 dark:text-orange-300 hover:bg-orange-50 dark:hover:bg-orange-900/20"
                @click="router.visit('/admin/homepage-sections/create?section_type=advert_banner&advert_layout=two_column')"
              >
                <Rows2 class="h-4 w-4 mr-2 shrink-0" />
                Banner (2 cols)
              </Button>
            </div>
          </div>
        </div>

        <!-- Flash -->
        <div
          v-if="flashSuccess()"
          class="mb-6 rounded-xl border border-green-200 dark:border-green-800 bg-green-50 dark:bg-green-900/20 px-4 py-3 text-green-800 dark:text-green-200 text-sm"
        >
          {{ flashSuccess() }}
        </div>

        <!-- Card -->
        <Card class="shadow-lg border-0 overflow-hidden rounded-2xl">
          <CardHeader class="bg-white dark:bg-gray-800/50 border-b border-gray-100 dark:border-gray-700 px-4 sm:px-6 py-4 sm:py-5">
            <CardTitle class="flex items-center gap-2 text-lg sm:text-xl font-semibold text-gray-900 dark:text-white">
              <Grid3x3 class="h-5 w-5 text-orange-500 shrink-0" />
              All Sections
            </CardTitle>
            <CardDescription class="text-gray-500 dark:text-gray-400 text-sm mt-0.5">
              Activate a section to show it on the homepage. Edit or add products/banners from each row.
            </CardDescription>
          </CardHeader>
          <CardContent class="p-4 sm:p-6">
            <div v-if="sections.length" class="space-y-4">
              <div
                v-for="s in sections"
                :key="s.id"
                class="rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800/50 p-4 sm:p-5 shadow-sm hover:shadow-md transition-shadow"
              >
                <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                  <div class="flex flex-col sm:flex-row sm:items-center gap-4 min-w-0">
                    <div class="shrink-0">
                      <img
                        v-if="s.image"
                        :src="s.image"
                        :alt="s.name"
                        class="h-16 w-16 sm:h-14 sm:w-14 rounded-xl object-cover bg-gray-100 dark:bg-gray-700 ring-2 ring-gray-100 dark:ring-gray-700"
                      />
                      <div
                        v-else
                        class="h-16 w-16 sm:h-14 sm:w-14 rounded-xl bg-gradient-to-br from-orange-100 to-orange-200 dark:from-orange-900/30 dark:to-orange-800/30 flex items-center justify-center ring-2 ring-orange-100 dark:ring-orange-900/50"
                      >
                        <ImageIcon v-if="(s.section_type || 'products') === 'advert_banner'" class="h-7 w-7 text-orange-600 dark:text-orange-400" />
                        <Grid3x3 v-else class="h-7 w-7 text-orange-600 dark:text-orange-400" />
                      </div>
                    </div>
                    <div class="min-w-0">
                      <p class="font-semibold text-gray-900 dark:text-white truncate">{{ s.name }}</p>
                      <p class="text-sm text-gray-500 dark:text-gray-400 truncate">{{ s.slug }}</p>
                      <div class="flex flex-wrap items-center gap-2 mt-2">
                        <Badge :variant="s.is_active ? 'default' : 'secondary'" class="text-xs">
                          {{ s.is_active ? 'Active' : 'Inactive' }}
                        </Badge>
                        <Badge
                          v-if="(s.section_type || 'products') === 'advert_banner'"
                          variant="outline"
                          class="text-xs border-orange-300 dark:border-orange-700 text-orange-700 dark:text-orange-300"
                        >
                          {{ s.advert_layout === 'two_column' ? '2 cols' : '1 col' }}
                        </Badge>
                        <span v-if="(s.section_type || 'products') === 'products'" class="text-xs text-gray-500 dark:text-gray-400 flex items-center gap-1">
                          <Package class="h-3.5 w-3.5" /> {{ s.products_count }} products
                        </span>
                      </div>
                    </div>
                  </div>
                  <div class="flex flex-wrap items-center gap-2 lg:shrink-0">
                    <Button
                      v-if="(s.section_type || 'products') === 'products'"
                      variant="outline"
                      size="sm"
                      class="order-2 sm:order-1"
                      @click="router.visit(`/admin/homepage-sections/${s.id}/add-products`)"
                    >
                      <PackagePlus class="h-4 w-4 mr-1 sm:mr-1.5 shrink-0" />
                      <span class="hidden sm:inline">Add products</span>
                    </Button>
                    <Button
                      variant="outline"
                      size="sm"
                      @click="router.post(`/admin/homepage-sections/${s.id}/toggle-active`)"
                    >
                      <Power v-if="!s.is_active" class="h-4 w-4 sm:mr-1.5 shrink-0" />
                      <PowerOff v-else class="h-4 w-4 sm:mr-1.5 shrink-0" />
                      <span class="hidden sm:inline">{{ s.is_active ? 'Deactivate' : 'Activate' }}</span>
                    </Button>
                    <Button variant="outline" size="sm" @click="router.visit(`/admin/homepage-sections/${s.id}/edit`)">
                      <Edit class="h-4 w-4 sm:mr-1.5 shrink-0" />
                      <span class="hidden sm:inline">Edit</span>
                    </Button>
                    <Button variant="destructive" size="sm" @click="deleteSection(s)">
                      <Trash2 class="h-4 w-4 sm:mr-1.5 shrink-0" />
                      <span class="hidden sm:inline">Delete</span>
                    </Button>
                  </div>
                </div>
              </div>
            </div>
            <div
              v-else
              class="rounded-xl border-2 border-dashed border-gray-200 dark:border-gray-700 bg-gray-50/50 dark:bg-gray-800/30 py-12 sm:py-16 px-4 text-center"
            >
              <Grid3x3 class="h-12 w-12 sm:h-14 sm:w-14 mx-auto mb-4 text-gray-400 dark:text-gray-500" />
              <p class="text-gray-600 dark:text-gray-400 text-sm sm:text-base mb-2">No sections yet</p>
              <p class="text-gray-500 dark:text-gray-500 text-xs sm:text-sm mb-6 max-w-sm mx-auto">
                Create a product section or a banner section (1 or 2 columns) to show on the homepage.
              </p>
              <div class="flex flex-col sm:flex-row flex-wrap justify-center gap-3">
                <Button
                  class="bg-orange-500 hover:bg-orange-600"
                  @click="router.visit('/admin/homepage-sections/create')"
                >
                  <Plus class="h-4 w-4 mr-2" />
                  New product section
                </Button>
                <Button
                  variant="outline"
                  @click="router.visit('/admin/homepage-sections/create?section_type=advert_banner&advert_layout=one_column')"
                >
                  <LayoutGrid class="h-4 w-4 mr-2" />
                  Banner (1 column)
                </Button>
                <Button
                  variant="outline"
                  @click="router.visit('/admin/homepage-sections/create?section_type=advert_banner&advert_layout=two_column')"
                >
                  <Rows2 class="h-4 w-4 mr-2" />
                  Banner (2 columns)
                </Button>
              </div>
            </div>
          </CardContent>
        </Card>
      </div>
    </div>
  </AdminDashboardLayout>
</template>
