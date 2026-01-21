<script setup>
import { useForm, Head } from '@inertiajs/vue3'
import AdminDashboardLayout from '@/components/layout/admin/AdminDashboardLayout.vue'
import { Settings, Save, Info } from 'lucide-vue-next'
import Button from '@/components/ui/button.vue'
import Input from '@/components/ui/input.vue'
import Label from '@/components/ui/label.vue'

const props = defineProps({
  settings: {
    type: Object,
    required: true
  }
})

const form = useForm({
  job_posting_is_paid: props.settings.job_posting_is_paid ?? false,
  job_posting_price: props.settings.job_posting_price ?? 0.00,
  max_buyer_files: props.settings.max_buyer_files ?? 5,
  allowed_file_types: props.settings.allowed_file_types ?? ['pdf', 'doc', 'docx', 'txt'],
  auto_delete_enabled: props.settings.auto_delete_enabled ?? false,
  auto_delete_period_value: props.settings.auto_delete_period_value ?? 1,
  auto_delete_period_unit: props.settings.auto_delete_period_unit ?? 'weeks',
})

const fileTypes = ['pdf', 'doc', 'docx', 'txt']
const periodUnits = [
  { value: 'days', label: 'Days' },
  { value: 'weeks', label: 'Weeks' },
  { value: 'months', label: 'Months' },
]

const toggleFileType = (type) => {
  const index = form.allowed_file_types.indexOf(type)
  if (index > -1) {
    form.allowed_file_types.splice(index, 1)
  } else {
    form.allowed_file_types.push(type)
  }
}

const submit = () => {
  form.post('/admin/jobs/settings', {
    preserveScroll: true,
  })
}
</script>

<template>
  <AdminDashboardLayout>
    <Head title="Job Settings" />
    
    <div class="space-y-6">
      <div class="flex items-center justify-between">
        <div>
          <h1 class="text-3xl font-bold text-gray-900 dark:text-gray-100">Job Settings</h1>
          <p class="text-gray-600 dark:text-gray-400 mt-1">Configure job posting and auto-deletion settings</p>
        </div>
        <div class="p-3 bg-orange-100 dark:bg-orange-900/20 rounded-lg">
          <Settings class="h-6 w-6 text-orange-600 dark:text-orange-400" />
        </div>
      </div>

      <form @submit.prevent="submit" class="space-y-6">
        <!-- Job Posting Settings -->
        <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md border border-gray-200 dark:border-gray-700 p-6">
          <h2 class="text-xl font-semibold text-gray-900 dark:text-gray-100 mb-4">Job Posting Settings</h2>
          
          <div class="space-y-4">
            <div class="flex items-center justify-between">
              <div class="flex-1">
                <Label for="job_posting_is_paid" class="text-base font-medium">Enable Paid Job Postings</Label>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Require vendors to pay for job postings</p>
              </div>
              <label class="relative inline-flex items-center cursor-pointer">
                <input
                  type="checkbox"
                  v-model="form.job_posting_is_paid"
                  class="sr-only peer"
                />
                <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-orange-300 dark:peer-focus:ring-orange-800 rounded-full peer dark:bg-gray-700 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all dark:border-gray-600 peer-checked:bg-orange-600"></div>
              </label>
            </div>

            <div v-if="form.job_posting_is_paid">
              <Label for="job_posting_price">Job Posting Price</Label>
              <Input
                id="job_posting_price"
                v-model.number="form.job_posting_price"
                type="number"
                step="0.01"
                min="0"
                class="mt-1"
                required
              />
            </div>

            <div>
              <Label for="max_buyer_files">Maximum Buyer Files</Label>
              <Input
                id="max_buyer_files"
                v-model.number="form.max_buyer_files"
                type="number"
                min="1"
                max="10"
                class="mt-1"
                required
              />
              <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Maximum number of files a buyer can upload for job applications</p>
            </div>

            <div>
              <Label>Allowed File Types</Label>
              <div class="flex flex-wrap gap-3 mt-2">
                <label
                  v-for="type in fileTypes"
                  :key="type"
                  class="flex items-center space-x-2 cursor-pointer"
                >
                  <input
                    type="checkbox"
                    :checked="form.allowed_file_types.includes(type)"
                    @change="toggleFileType(type)"
                    class="w-4 h-4 text-orange-600 bg-gray-100 border-gray-300 rounded focus:ring-orange-500"
                  />
                  <span class="text-sm font-medium text-gray-700 dark:text-gray-300 uppercase">{{ type }}</span>
                </label>
              </div>
            </div>
          </div>
        </div>

        <!-- Auto-Delete Settings -->
        <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md border border-gray-200 dark:border-gray-700 p-6">
          <div class="flex items-start gap-3 mb-4">
            <div class="p-2 bg-blue-100 dark:bg-blue-900/20 rounded-lg">
              <Info class="h-5 w-5 text-blue-600 dark:text-blue-400" />
            </div>
            <div class="flex-1">
              <h2 class="text-xl font-semibold text-gray-900 dark:text-gray-100">Auto-Delete Settings</h2>
              <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
                Automatically delete expired jobs and all related data (applications, documents) after a specified period
              </p>
            </div>
          </div>
          
          <div class="space-y-4">
            <div class="flex items-center justify-between">
              <div class="flex-1">
                <Label for="auto_delete_enabled" class="text-base font-medium">Enable Auto-Delete</Label>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Automatically delete jobs after expiration period</p>
              </div>
              <label class="relative inline-flex items-center cursor-pointer">
                <input
                  type="checkbox"
                  v-model="form.auto_delete_enabled"
                  class="sr-only peer"
                />
                <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-orange-300 dark:peer-focus:ring-orange-800 rounded-full peer dark:bg-gray-700 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all dark:border-gray-600 peer-checked:bg-orange-600"></div>
              </label>
            </div>

            <div v-if="form.auto_delete_enabled" class="grid grid-cols-1 md:grid-cols-2 gap-4 p-4 bg-blue-50 dark:bg-blue-900/10 rounded-lg border border-blue-200 dark:border-blue-800">
              <div>
                <Label for="auto_delete_period_value">Period Value</Label>
                <Input
                  id="auto_delete_period_value"
                  v-model.number="form.auto_delete_period_value"
                  type="number"
                  min="1"
                  max="365"
                  class="mt-1"
                  required
                />
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Number of days/weeks/months</p>
              </div>

              <div>
                <Label for="auto_delete_period_unit">Period Unit</Label>
                <select
                  id="auto_delete_period_unit"
                  v-model="form.auto_delete_period_unit"
                  class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 shadow-sm focus:border-orange-500 focus:ring-orange-500 dark:bg-gray-700 dark:text-gray-300"
                  required
                >
                  <option v-for="unit in periodUnits" :key="unit.value" :value="unit.value">
                    {{ unit.label }}
                  </option>
                </select>
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Time period unit</p>
              </div>

              <div class="md:col-span-2">
                <div class="p-3 bg-yellow-50 dark:bg-yellow-900/20 border border-yellow-200 dark:border-yellow-800 rounded-lg">
                  <p class="text-sm text-yellow-800 dark:text-yellow-300">
                    <strong>Note:</strong> Jobs created more than 
                    <strong>{{ form.auto_delete_period_value }} {{ form.auto_delete_period_unit }}</strong> ago will be automatically deleted along with all applications and documents. 
                    This action runs daily and cannot be undone.
                  </p>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Submit Button -->
        <div class="flex justify-end">
          <Button
            type="submit"
            :disabled="form.processing"
            class="bg-orange-600 hover:bg-orange-700 text-white"
          >
            <Save class="h-4 w-4 mr-2" />
            {{ form.processing ? 'Saving...' : 'Save Settings' }}
          </Button>
        </div>
      </form>
    </div>
  </AdminDashboardLayout>
</template>

