<script setup>
import { ref, computed, watch } from 'vue'
import { useForm, router, usePage } from '@inertiajs/vue3'
import { toast } from 'vue-sonner'
import VendorDashboardLayout from "@/components/layout/vendor/VendorDashboardLayout.vue"
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardDescription from "@/components/ui/card-description.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import Button from "@/components/ui/button.vue"
import Input from "@/components/ui/input.vue"
import Label from "@/components/ui/label.vue"
import Separator from "@/components/ui/separator.vue"
import { Upload, Download, AlertCircle, X, CheckCircle2 } from 'lucide-vue-next'

const page = usePage()
const importFile = ref(null)
const exportFormat = ref("csv")
const showErrors = ref(false)
const importErrors = ref([])
const importStats = ref(null)

const exportFormats = [
  { value: "csv", label: "CSV (Comma Separated Values)" },
  { value: "xlsx", label: "Excel (XLSX)" },
  { value: "json", label: "JSON" },
  { value: "pdf", label: "PDF" },
]

const form = useForm({
  file: null,
})

// Check for errors from previous import
const checkFlashErrors = () => {
  const flash = page.props.flash
  if (flash?.import_errors && Array.isArray(flash.import_errors) && flash.import_errors.length > 0) {
    importErrors.value = flash.import_errors
    showErrors.value = true
  }
  if (flash?.import_stats) {
    importStats.value = flash.import_stats
  } else if (flash?.success) {
    // Extract stats from success message as fallback
    const message = flash.success
    const importedMatch = message.match(/(\d+) products imported/)
    const updatedMatch = message.match(/(\d+) products updated/)
    const errorsMatch = message.match(/(\d+) error\(s\) occurred/)
    
    importStats.value = {
      imported: importedMatch ? parseInt(importedMatch[1]) : 0,
      updated: updatedMatch ? parseInt(updatedMatch[1]) : 0,
      errors: errorsMatch ? parseInt(errorsMatch[1]) : 0,
    }
  }
}

// Check on mount
checkFlashErrors()

// Watch for page updates
watch(() => page.props.flash, () => {
  checkFlashErrors()
}, { deep: true })

const handleFileChange = (event) => {
  const target = event.target
  if (target.files && target.files.length > 0) {
    importFile.value = target.files[0]
    form.file = target.files[0]
    
    // Validate file type
    const extension = target.files[0].name.split('.').pop().toLowerCase()
    if (!['csv', 'txt'].includes(extension)) {
      toast.error('Please select a CSV file (.csv or .txt)')
      importFile.value = null
      form.file = null
      target.value = ''
      return
    }
    
    // Validate file size (max 10MB)
    if (target.files[0].size > 10 * 1024 * 1024) {
      toast.error('File size must be less than 10MB')
      importFile.value = null
      form.file = null
      target.value = ''
      return
    }
  } else {
    importFile.value = null
    form.file = null
  }
  
  // Reset errors when new file is selected
  importErrors.value = []
  showErrors.value = false
  importStats.value = null
}

const handleImport = () => {
  if (!importFile.value) {
    toast.error("Please select a file to import.")
    return
  }
  
  form.file = importFile.value
  
  form.post('/vendor/products/import', {
    forceFormData: true,
    preserveScroll: true,
    onSuccess: (responsePage) => {
      const successMessage = responsePage.props?.flash?.success || "Products imported successfully!"
      
      // Get stats from flash data
      if (responsePage.props?.flash?.import_stats) {
        importStats.value = responsePage.props.flash.import_stats
      } else {
        // Extract stats from success message as fallback
        const importedMatch = successMessage.match(/(\d+) products imported/)
        const updatedMatch = successMessage.match(/(\d+) products updated/)
        const errorsMatch = successMessage.match(/(\d+) error\(s\) occurred/)
        
        importStats.value = {
          imported: importedMatch ? parseInt(importedMatch[1]) : 0,
          updated: updatedMatch ? parseInt(updatedMatch[1]) : 0,
          errors: errorsMatch ? parseInt(errorsMatch[1]) : 0,
        }
      }
      
      // Check for errors
      if (responsePage.props?.flash?.import_errors && Array.isArray(responsePage.props.flash.import_errors)) {
        importErrors.value = responsePage.props.flash.import_errors
        if (importErrors.value.length > 0) {
          showErrors.value = true
          toast.warning(`${importErrors.value.length} error(s) occurred during import. See details below.`)
        } else {
          toast.success(successMessage)
        }
      } else {
        toast.success(successMessage)
      }
      
      // Reset form
      importFile.value = null
      form.file = null
      form.reset()
      const fileInput = document.getElementById('import-file')
      if (fileInput) {
        fileInput.value = ''
      }
    },
    onError: (errors) => {
      const errorMessage = errors.file?.[0] || errors.message || "Import failed. Please check your file format."
      toast.error(errorMessage)
      
      // Collect all errors
      const allErrors = []
      if (errors.file) {
        allErrors.push(...(Array.isArray(errors.file) ? errors.file : [errors.file]))
      }
      if (errors.message) {
        allErrors.push(errors.message)
      }
      if (allErrors.length > 0) {
        importErrors.value = allErrors
        showErrors.value = true
      }
    }
  })
}

const handleExport = () => {
  if (exportFormat.value === 'xlsx' || exportFormat.value === 'pdf') {
    toast.info(`${exportFormat.value.toUpperCase()} export requires backend processing. Please use CSV or JSON for now.`)
    return
  }
  
  if (!exportFormat.value || !['csv', 'json'].includes(exportFormat.value)) {
    toast.error('Please select a valid export format (CSV or JSON)')
    return
  }
  
  toast.loading(`Generating ${exportFormat.value.toUpperCase()} export file...`)
  
  // Use form submission for file download (Inertia doesn't handle file downloads)
  const form = document.createElement('form')
  form.method = 'POST'
  form.action = '/vendor/products/export'
  form.target = '_blank'
  
  const formatInput = document.createElement('input')
  formatInput.type = 'hidden'
  formatInput.name = 'format'
  formatInput.value = exportFormat.value
  
  const csrfInput = document.createElement('input')
  csrfInput.type = 'hidden'
  csrfInput.name = '_token'
  csrfInput.value = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
  
  form.appendChild(formatInput)
  form.appendChild(csrfInput)
  document.body.appendChild(form)
  
  // Submit form
  form.submit()
  
  // Clean up after a delay
  setTimeout(() => {
    document.body.removeChild(form)
    toast.success(`Products exported successfully as ${exportFormat.value.toUpperCase()}!`)
  }, 2000)
}

const closeErrors = () => {
  showErrors.value = false
}
</script>

<template>
  <VendorDashboardLayout>
    <div class="p-4 lg:p-6 bg-[#FFF8F0] dark:bg-gray-900 min-h-screen">
      <div class="mb-6">
        <h1 class="text-3xl font-bold text-gray-900 dark:text-white">Bulk Import/Export Products</h1>
        <p class="text-gray-600 dark:text-gray-400 mt-1">Import or export products in bulk using CSV files</p>
      </div>

    <div class="grid gap-6 lg:grid-cols-2">
        <!-- Import Section -->
      <Card class="shadow-lg">
        <CardHeader>
            <CardTitle class="text-gray-900 dark:text-white">Import Products</CardTitle>
            <CardDescription>Upload a CSV file to add or update products in bulk.</CardDescription>
        </CardHeader>
          <CardContent class="space-y-4">
          <div class="grid gap-2">
              <Label for="import-file" class="text-gray-700 dark:text-gray-300">Select CSV File</Label>
              <Input 
                id="import-file" 
                type="file" 
                accept=".csv,.txt" 
                @change="handleFileChange"
                :class="{ 'border-red-500': form.errors.file }"
              />
              <p v-if="importFile" class="text-sm text-gray-600 dark:text-gray-400 mt-1">
                Selected: <span class="font-medium">{{ importFile.name }}</span> ({{ (importFile.size / 1024).toFixed(2) }} KB)
              </p>
              <p v-if="form.errors.file" class="text-sm text-red-500 mt-1">{{ form.errors.file }}</p>
          </div>
            
          <Button
            @click="handleImport"
              :disabled="!importFile || form.processing"
              class="bg-[#F68B1E] hover:bg-[#F68B1E]/90 text-white w-fit"
            >
              <Upload class="mr-2 h-4 w-4" />
              {{ form.processing ? 'Importing...' : 'Import Products' }}
            </Button>

            <!-- Import Stats -->
            <div v-if="importStats" class="p-4 bg-green-50 dark:bg-green-900/20 rounded-lg border border-green-200 dark:border-green-800">
              <div class="flex items-center gap-2 mb-2">
                <CheckCircle2 class="h-5 w-5 text-green-600 dark:text-green-400" />
                <p class="font-semibold text-green-900 dark:text-green-100">Import Summary</p>
              </div>
              <div class="grid grid-cols-3 gap-2 text-sm">
                <div>
                  <p class="text-green-700 dark:text-green-300">Imported</p>
                  <p class="text-lg font-bold text-green-900 dark:text-green-100">{{ importStats.imported }}</p>
                </div>
                <div>
                  <p class="text-green-700 dark:text-green-300">Updated</p>
                  <p class="text-lg font-bold text-green-900 dark:text-green-100">{{ importStats.updated }}</p>
                </div>
                <div>
                  <p class="text-red-700 dark:text-red-300">Errors</p>
                  <p class="text-lg font-bold text-red-900 dark:text-red-100">{{ importStats.errors }}</p>
                </div>
              </div>
            </div>

            <!-- Import Errors -->
            <div v-if="showErrors && importErrors.length > 0" class="p-4 bg-red-50 dark:bg-red-900/20 rounded-lg border border-red-200 dark:border-red-800">
              <div class="flex items-center justify-between mb-3">
                <div class="flex items-center gap-2">
                  <AlertCircle class="h-5 w-5 text-red-600 dark:text-red-400" />
                  <p class="font-semibold text-red-900 dark:text-red-100">
                    Import Errors ({{ importErrors.length }})
                  </p>
                </div>
                <Button 
                  variant="ghost" 
                  size="sm" 
                  @click="closeErrors"
                  class="h-6 w-6 p-0 text-red-600 hover:text-red-700"
                >
                  <X class="h-4 w-4" />
          </Button>
              </div>
              <div class="max-h-64 overflow-y-auto space-y-1">
                <div 
                  v-for="(error, index) in importErrors" 
                  :key="index"
                  class="text-sm text-red-800 dark:text-red-200 p-2 bg-red-100 dark:bg-red-900/30 rounded"
                >
                  {{ error }}
                </div>
              </div>
            </div>

          <Separator />

          <div class="space-y-2">
            <CardDescription class="font-medium text-gray-700 dark:text-gray-300">
              Download Sample Templates:
            </CardDescription>
            <div class="flex flex-col gap-2">
              <a 
                :href="`/vendor/products/sample/csv`" 
                class="text-blue-600 dark:text-blue-400 hover:underline text-sm flex items-center gap-1"
                  target="_blank"
              >
                <Download class="h-4 w-4" />
                Download Sample CSV Template
              </a>
              <p class="text-xs text-gray-500 dark:text-gray-400">
                The sample includes examples for simple, virtual, and variable products with all required fields.
              </p>
            </div>
          </div>

            <div class="p-3 bg-blue-50 dark:bg-blue-900/20 rounded-lg border border-blue-200 dark:border-blue-800">
            <p class="text-xs font-medium text-blue-900 dark:text-blue-200 mb-1">Import Tips:</p>
            <ul class="text-xs text-blue-800 dark:text-blue-300 space-y-1 list-disc list-inside">
              <li>Required fields: Name</li>
              <li>SKU will be auto-generated if not provided</li>
              <li>Type must be: simple, variable, or virtual</li>
              <li>Status must be: draft, pending, active, or inactive</li>
              <li>Categories and tags should be comma-separated</li>
              <li>Products with existing SKUs will be updated</li>
                <li>Maximum file size: 10MB</li>
            </ul>
          </div>
        </CardContent>
      </Card>

        <!-- Export Section -->
      <Card class="shadow-lg">
        <CardHeader>
            <CardTitle class="text-gray-900 dark:text-white">Export Products</CardTitle>
          <CardDescription>Download your product data in a chosen format.</CardDescription>
        </CardHeader>
          <CardContent class="space-y-4">
          <div class="grid gap-2">
            <Label for="export-format" class="text-gray-700 dark:text-gray-300">Export Format</Label>
              <select 
                id="export-format"
                v-model="exportFormat"
                class="flex h-10 w-full rounded-md border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 px-3 py-2 text-sm text-gray-900 dark:text-gray-100 focus:outline-none focus:ring-2 focus:ring-[#F68B1E] focus:border-transparent"
              >
                <option v-for="format in exportFormats" :key="format.value" :value="format.value">
                  {{ format.label }}
                </option>
              </select>
              <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                <span v-if="exportFormat === 'xlsx' || exportFormat === 'pdf'" class="text-orange-600 dark:text-orange-400">
                Note: {{ exportFormat.toUpperCase() }} export requires backend processing and may take longer.
              </span>
              <span v-else>
                Select your preferred export format
              </span>
            </p>
          </div>
            
          <Button
            @click="handleExport"
              class="bg-[#F68B1E] hover:bg-[#F68B1E]/90 text-white w-fit"
          >
            <Download class="mr-2 h-4 w-4" /> Export Products
          </Button>

            <div class="p-3 bg-gray-50 dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700">
              <p class="text-xs font-medium text-gray-900 dark:text-gray-100 mb-1">Export Information:</p>
              <ul class="text-xs text-gray-600 dark:text-gray-400 space-y-1 list-disc list-inside">
                <li>All active products will be exported</li>
                <li>CSV format is recommended for Excel compatibility</li>
                <li>JSON format includes all product details</li>
                <li>Exported file includes categories, tags, and images</li>
              </ul>
            </div>
        </CardContent>
      </Card>
      </div>
    </div>
  </VendorDashboardLayout>
</template>
