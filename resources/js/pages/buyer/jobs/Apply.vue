<script setup>
import { ref, computed, watch, onMounted } from 'vue'
import { router, useForm, Head, Link } from '@inertiajs/vue3'
import MainLayout from '@/components/layout/MainLayout.vue'
import { 
  ArrowLeft, Briefcase, Upload, XCircle, Send, Building2, 
  FileText, CheckCircle2
} from 'lucide-vue-next'
import Button from '@/components/ui/button.vue'

const props = defineProps({
  job: {
    type: Object,
    required: true
  },
  cartCount: { type: Number, default: 0 },
  favoriteCount: { type: Number, default: 0 },
  compareCount: { type: Number, default: 0 },
  categories: { type: Array, default: () => [] },
  jobsPreview: { type: Array, default: () => [] },
  logisticsAgentsPreview: { type: Array, default: () => [] },
  favoriteIds: { type: Array, default: () => [] },
  compareIds: { type: Array, default: () => [] },
  searchType: { type: String, default: 'jobs' },
  searchPlaceholder: { type: String, default: 'Search jobs...' },
  searchRoute: { type: String, default: '/jobs' },
})

const form = useForm({
  files: [],
  file_titles: [],
  application_data: {},
})

// Create a map for required file types - ONLY use vendor-selected types, no defaults
const requiredFileTypes = computed(() => {
  // Ensure we have valid data
  const fileTypes = props.job?.required_file_types
  
  // Return empty array if: null, undefined, not an array, or empty array
  if (!fileTypes || !Array.isArray(fileTypes) || fileTypes.length === 0) {
    return []
  }
  
  // Filter out any invalid entries (null, undefined, empty strings)
  const validTypes = fileTypes.filter(type => type && typeof type === 'string' && type.trim().length > 0)
  
  // Return only valid vendor-selected file types
  return validTypes
})

// Track uploaded files for each required type
const uploadedFilesByType = ref({})

// Initialize the structure for required file types - only when they exist
const initializeFileTypes = () => {
  uploadedFilesByType.value = {}
  if (requiredFileTypes.value && requiredFileTypes.value.length > 0) {
    requiredFileTypes.value.forEach(type => {
      uploadedFilesByType.value[type] = null
    })
  }
}

// Initialize when component mounts and watch for changes
onMounted(() => {
  initializeFileTypes()
})

watch(() => props.job.required_file_types, () => {
  initializeFileTypes()
}, { immediate: true, deep: true })

const handleFileSelect = (fileType, event) => {
  const file = event.target.files[0]
  
  if (!file) return
  
  // Validate file size
  if (file.size > 10 * 1024 * 1024) {
    alert(`File "${file.name}" is too large. Maximum size is 10MB.`)
    event.target.value = ''
    return
  }
  
  // Validate file type
  const allowedTypes = ['pdf', 'doc', 'docx', 'txt']
  const fileExtension = file.name.split('.').pop().toLowerCase()
  
  if (!allowedTypes.includes(fileExtension)) {
    alert(`File "${file.name}" has an invalid type. Allowed types: ${allowedTypes.join(', ')}`)
    event.target.value = ''
    return
  }
  
  // Store the file for this type
  uploadedFilesByType.value[fileType] = {
    file: file,
    title: fileType.charAt(0).toUpperCase() + fileType.slice(1),
    id: Date.now() + Math.random(),
  }
  
  // Reset file input
  event.target.value = ''
}

const removeFile = (fileType) => {
  uploadedFilesByType.value[fileType] = null
}

// Check if all required files are uploaded
const allRequiredFilesUploaded = computed(() => {
  // If no documents are required, disable the button
  if (requiredFileTypes.value.length === 0) {
    return false
  }
  
  // Check if all required types have files
  return requiredFileTypes.value.every(type => uploadedFilesByType.value[type] !== null)
})

// Get all uploaded files for submission
const getAllUploadedFiles = () => {
  return Object.values(uploadedFilesByType.value).filter(f => f !== null)
}

const apply = () => {
  if (requiredFileTypes.value.length > 0 && !allRequiredFilesUploaded.value) {
    alert('Please upload all required documents before submitting your application.')
    return
  }
  
  const allFiles = getAllUploadedFiles()
  
  // If no required files and no files uploaded, still allow submission
  if (allFiles.length === 0 && requiredFileTypes.value.length === 0) {
    form.files = []
    form.file_titles = []
  } else {
    // Prepare form data with files
    form.files = allFiles.map(f => f.file)
    form.file_titles = allFiles.map(f => f.title)
  }
  
  form.post(`/buyer/jobs/${props.job.id}/apply`, {
    preserveScroll: true,
    forceFormData: true,
    onSuccess: () => {
      router.visit(`/buyer/jobs/${props.job.id}`)
    }
  })
}
</script>

<template>
  <MainLayout
    :cart-count="cartCount"
    :favorite-count="favoriteCount"
    :compare-count="compareCount"
    :categories="categories"
    :jobs-preview="jobsPreview"
    :logistics-agents-preview="logisticsAgentsPreview"
    :search-type="searchType"
    :search-placeholder="searchPlaceholder"
    :search-route="searchRoute"
  >
    <Head :title="`Apply for ${job.title}`" />
    
    <div class="min-h-screen bg-gradient-to-br from-gray-50 via-white to-orange-50 pb-12">
      <!-- Hero Section -->
      <section class="relative overflow-hidden bg-gradient-to-br from-orange-500 via-orange-600 to-red-500 py-8 md:py-10">
        <div class="absolute inset-0 bg-gradient-to-r from-orange-600/50 via-transparent to-red-500/50 animate-pulse"></div>
        <div class="absolute top-0 right-0 w-48 h-48 bg-white/10 rounded-full blur-3xl -mr-24 -mt-24"></div>
        <div class="absolute bottom-0 left-0 w-64 h-64 bg-white/10 rounded-full blur-3xl -ml-32 -mb-32"></div>
        
        <div class="imart-container relative z-10">
          <Link 
            :href="`/jobs/${job.id}`" 
            class="inline-flex items-center gap-2 text-white/90 hover:text-white mb-4 transition-colors"
          >
            <ArrowLeft class="h-5 w-5" />
            <span class="font-medium">Back to Job Details</span>
          </Link>
          
          <div class="text-white">
            <div class="flex items-center gap-3 mb-2">
              <div class="bg-white/25 backdrop-blur-md p-3 rounded-xl shadow-lg border border-white/20">
                <Briefcase class="h-7 w-7 md:h-8 md:w-8" />
              </div>
              <div>
                <h1 class="text-2xl md:text-3xl lg:text-4xl font-extrabold tracking-tight mb-1">
                  Apply for {{ job.title }}
                </h1>
                <div class="flex items-center gap-2 text-orange-50/95">
                  <Building2 class="h-4 w-4" />
                  <span class="text-base font-semibold">{{ job.vendor?.store_name || 'Company' }}</span>
                </div>
              </div>
            </div>
          </div>
        </div>
      </section>

      <div class="imart-container -mt-6 md:-mt-8">
        <div class="max-w-4xl mx-auto">
          <!-- Application Form Card -->
          <div class="bg-white rounded-2xl shadow-xl border border-gray-100 overflow-hidden">
            <div class="bg-gradient-to-r from-orange-500 to-red-500 px-6 py-4">
              <h2 class="text-xl font-bold text-white">Application Form</h2>
            </div>
            
            <div class="p-6 md:p-8">
              <form @submit.prevent="apply" class="space-y-6">
                <!-- File Upload -->
                <div v-if="requiredFileTypes.length > 0">
                  <label class="block text-sm font-bold text-gray-900 mb-2">
                    Upload Required Documents <span class="text-red-500">*</span>
                  </label>
                  <p class="text-sm text-gray-600 mb-4">
                    Please upload all required documents below. Each document type requires a separate file (PDF, DOC, DOCX, TXT - Max 10MB each).
                  </p>
                  
                  <!-- Required File Types Upload Forms -->
                  <div class="space-y-4 mb-4">
                    <div
                      v-for="fileType in requiredFileTypes"
                      :key="fileType"
                      class="p-4 border-2 rounded-xl transition-all"
                      :class="uploadedFilesByType[fileType] ? 'border-green-300 bg-green-50' : 'border-gray-200 bg-gray-50'"
                    >
                      <div class="flex items-center justify-between mb-3">
                        <div class="flex items-center gap-2">
                          <FileText class="h-5 w-5" :class="uploadedFilesByType[fileType] ? 'text-green-600' : 'text-gray-400'" />
                          <label class="text-sm font-bold text-gray-900">
                            {{ fileType.charAt(0).toUpperCase() + fileType.slice(1) }} <span class="text-red-500">*</span>
                          </label>
                        </div>
                        <div v-if="uploadedFilesByType[fileType]" class="flex items-center gap-2">
                          <CheckCircle2 class="h-5 w-5 text-green-600" />
                          <span class="text-xs font-semibold text-green-700">Uploaded</span>
                        </div>
                      </div>
                      
                      <!-- Upload Area -->
                      <div v-if="!uploadedFilesByType[fileType]">
                        <label class="block">
                          <div class="p-6 border-2 border-dashed border-gray-300 rounded-lg bg-white hover:bg-gray-50 transition-colors cursor-pointer text-center">
                            <Upload class="h-10 w-10 text-gray-400 mx-auto mb-2" />
                            <p class="text-sm font-semibold text-gray-700 mb-1">Click to upload {{ fileType }}</p>
                            <p class="text-xs text-gray-500">PDF, DOC, DOCX, TXT (Max 10MB)</p>
                            <input
                              type="file"
                              accept=".pdf,.doc,.docx,.txt"
                              @change="handleFileSelect(fileType, $event)"
                              class="hidden"
                            />
                          </div>
                        </label>
                      </div>
                      
                      <!-- Uploaded File Display -->
                      <div v-else class="flex items-center space-x-3 p-3 bg-white rounded-lg border border-green-200">
                        <FileText class="h-5 w-5 text-green-600 flex-shrink-0" />
                        <div class="flex-1 min-w-0">
                          <p class="text-sm font-semibold text-gray-900 mb-1">{{ uploadedFilesByType[fileType].file.name }}</p>
                          <p class="text-xs text-gray-600">{{ (uploadedFilesByType[fileType].file.size / 1024 / 1024).toFixed(2) }} MB</p>
                        </div>
                        <button
                          type="button"
                          @click="removeFile(fileType)"
                          class="p-2 text-red-600 hover:text-red-700 hover:bg-red-50 rounded-lg transition-colors"
                        >
                          <XCircle class="h-5 w-5" />
                        </button>
                      </div>
                    </div>
                  </div>
                  
                  <p v-if="form.errors.files" class="mt-2 text-sm text-red-500">{{ form.errors.files }}</p>
                  <div class="mt-3 p-3 bg-blue-50 border border-blue-200 rounded-lg">
                    <p class="text-xs text-blue-800 font-semibold">
                      Progress: <span class="text-blue-600">{{ requiredFileTypes.filter(type => uploadedFilesByType[type] !== null).length }} / {{ requiredFileTypes.length }}</span> documents uploaded
                    </p>
                  </div>
                </div>
                
                <!-- No Required Files Message -->
                <div v-else class="p-8 border-2 border-dashed border-gray-300 rounded-xl bg-gray-50 text-center">
                  <FileText class="h-16 w-16 text-gray-400 mx-auto mb-4" />
                  <h3 class="text-lg font-semibold text-gray-900 mb-2">No Documents Required</h3>
                  <p class="text-sm text-gray-600 mb-4">
                    This job posting does not require any documents. You can submit your application directly.
                  </p>
                </div>
                
                <!-- Submit Buttons -->
                <div class="flex gap-3 pt-4 border-t border-gray-200">
                  <Button 
                    type="button" 
                    variant="outline" 
                    @click="router.visit(`/jobs/${job.id}`)" 
                    class="flex-1"
                  >
                    Cancel
                  </Button>
                  <Button 
                    type="submit" 
                    class="flex-1 bg-gradient-to-r from-orange-500 to-orange-600 hover:from-orange-600 hover:to-orange-700 text-white font-bold shadow-lg hover:shadow-xl disabled:opacity-50 disabled:cursor-not-allowed"
                    :disabled="form.processing || !allRequiredFilesUploaded"
                  >
                    <Send class="h-4 w-4 mr-2 inline" />
                    {{ form.processing ? 'Submitting...' : 'Submit Application' }}
                  </Button>
                </div>
              </form>
            </div>
          </div>
        </div>
      </div>
    </div>
  </MainLayout>
</template>

<style scoped>
.custom-scrollbar::-webkit-scrollbar {
  width: 6px;
}

.custom-scrollbar::-webkit-scrollbar-track {
  background: #f1f1f1;
  border-radius: 10px;
}

.custom-scrollbar::-webkit-scrollbar-thumb {
  background: #f97316;
  border-radius: 10px;
}

.custom-scrollbar::-webkit-scrollbar-thumb:hover {
  background: #ea580c;
}
</style>

