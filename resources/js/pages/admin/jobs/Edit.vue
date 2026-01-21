<script setup>
import AdminDashboardLayout from "@/components/layout/admin/AdminDashboardLayout.vue"
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import Button from "@/components/ui/button.vue"
import Input from "@/components/ui/input.vue"
import Label from "@/components/ui/label.vue"
import { router, useForm } from '@inertiajs/vue3'
import { Briefcase, ArrowLeft, Save, Search, ChevronDown, X } from 'lucide-vue-next'
import { ref, computed, watch, onMounted, onUnmounted } from 'vue'
import { toast } from 'sonner'

const props = defineProps({
  job: {
    type: Object,
    required: true
  }
})

// Determine salary type from existing data
const getInitialSalaryType = () => {
  if (props.job.salary_amount) return 'fixed'
  if (props.job.salary_min || props.job.salary_max) return 'range'
  return 'negotiable'
}

const form = useForm({
  title: props.job.title || '',
  department: props.job.department || '',
  location: props.job.location || '',
  description: props.job.description || '',
  status: props.job.status || 'open',
  approval_status: props.job.approval_status || 'pending',
  rejection_reason: props.job.rejection_reason || '',
  required_file_types: props.job.required_file_types || [],
  salary_type: props.job.salary_type || getInitialSalaryType(),
  salary_amount: props.job.salary_amount || '',
  salary_min: props.job.salary_min || '',
  salary_max: props.job.salary_max || '',
  salary_currency: props.job.salary_currency || 'NGN',
})

// Comprehensive list of departments
const allDepartments = [
  'Sales & Marketing',
  'Sales Girl',
  'Sales Boy',
  'Sales Representative',
  'Sales Manager',
  'Sales Executive',
  'Sales Associate',
  'Accountant',
  'Senior Accountant',
  'Junior Accountant',
  'Accounting Assistant',
  'Accounting Clerk',
  'Auditor',
  'Internal Auditor',
  'External Auditor',
  'Audit Manager',
  'Marketer',
  'Digital Marketer',
  'Marketing Manager',
  'Marketing Executive',
  'Marketing Assistant',
  'Social Media Marketer',
  'Content Marketer',
  'Customer Service',
  'Customer Service Representative',
  'Customer Support',
  'Customer Care',
  'Call Center Agent',
  'IT & Software',
  'Software Developer',
  'Web Developer',
  'Frontend Developer',
  'Backend Developer',
  'Full Stack Developer',
  'Mobile App Developer',
  'UI/UX Designer',
  'Graphic Designer',
  'System Administrator',
  'Network Administrator',
  'Database Administrator',
  'IT Support',
  'Operations',
  'Operations Manager',
  'Operations Assistant',
  'Operations Coordinator',
  'Warehouse Supervisor',
  'Warehouse Worker',
  'Inventory Clerk',
  'Logistics Coordinator',
  'Supply Chain Manager',
  'Finance & Accounting',
  'Finance Manager',
  'Financial Analyst',
  'Bookkeeper',
  'Payroll Officer',
  'Billing Clerk',
  'Cashier',
  'Human Resources',
  'HR Manager',
  'HR Assistant',
  'HR Coordinator',
  'Recruiter',
  'Payroll Administrator',
  'Design & Creative',
  'Product Designer',
  'Interior Designer',
  'Fashion Designer',
  'Photographer',
  'Video Editor',
  'Animator',
  'Illustrator',
  'Engineering',
  'Mechanical Engineer',
  'Electrical Engineer',
  'Civil Engineer',
  'Chemical Engineer',
  'Project Engineer',
  'Maintenance Engineer',
  'Management',
  'General Manager',
  'Operations Manager',
  'Project Manager',
  'Team Leader',
  'Supervisor',
  'Assistant Manager',
  'Branch Manager',
  'Store Manager',
  'Logistics & Supply Chain',
  'Logistics Manager',
  'Supply Chain Coordinator',
  'Procurement Officer',
  'Shipping Clerk',
  'Dispatch Rider',
  'Delivery Driver',
  'Fleet Manager',
  'Administration',
  'Administrative Assistant',
  'Office Manager',
  'Secretary',
  'Receptionist',
  'Data Entry Clerk',
  'Executive Assistant',
  'Personal Assistant',
  'Healthcare',
  'Nurse',
  'Pharmacist',
  'Medical Doctor',
  'Laboratory Technician',
  'Medical Assistant',
  'Healthcare Administrator',
  'Education',
  'Teacher',
  'Lecturer',
  'Tutor',
  'Education Administrator',
  'Librarian',
  'Security',
  'Security Guard',
  'Security Officer',
  'Security Supervisor',
  'Cleaning & Maintenance',
  'Cleaner',
  'Janitor',
  'Maintenance Worker',
  'Handyman',
  'Electrician',
  'Plumber',
  'Carpenter',
  'Hospitality',
  'Chef',
  'Cook',
  'Waiter',
  'Waitress',
  'Bartender',
  'Hotel Receptionist',
  'Housekeeper',
  'Retail',
  'Retail Sales Associate',
  'Store Cashier',
  'Store Assistant',
  'Merchandiser',
  'Stock Clerk',
  'Other'
]

const departmentSearch = ref(props.job.department || '')
const showDepartmentDropdown = ref(false)
const filteredDepartments = computed(() => {
  if (!departmentSearch.value) {
    return allDepartments
  }
  const search = departmentSearch.value.toLowerCase()
  return allDepartments.filter(dept => 
    dept.toLowerCase().includes(search)
  )
})

const selectDepartment = (dept) => {
  form.department = dept
  departmentSearch.value = dept
  showDepartmentDropdown.value = false
}

// Sync departmentSearch with form.department when form is initialized or updated externally
watch(() => form.department, (newValue) => {
  if (newValue && departmentSearch.value !== newValue) {
    departmentSearch.value = newValue
  }
})

const clearDepartment = () => {
  form.department = ''
  departmentSearch.value = ''
  showDepartmentDropdown.value = false
}

// Close dropdown when clicking outside
const handleClickOutside = (event) => {
  const target = event.target
  const departmentInput = document.getElementById('department')
  const dropdown = document.querySelector('.department-dropdown-container')
  
  if (departmentInput && !departmentInput.contains(target) && 
      dropdown && !dropdown.contains(target)) {
    showDepartmentDropdown.value = false
  }
}

onMounted(() => {
  document.addEventListener('click', handleClickOutside)
})

onUnmounted(() => {
  document.removeEventListener('click', handleClickOutside)
})

const fileTypeOptions = ['cv', 'resume', 'cover_letter', 'portfolio', 'certificate']
const selectedFileTypes = ref([...form.required_file_types])

const toggleFileType = (type) => {
  const index = selectedFileTypes.value.indexOf(type)
  if (index > -1) {
    selectedFileTypes.value.splice(index, 1)
  } else {
    selectedFileTypes.value.push(type)
  }
  form.required_file_types = [...selectedFileTypes.value]
}

const submit = () => {
  form.put(`/admin/jobs/${props.job.id}`, {
    preserveScroll: true,
    onSuccess: () => {
      toast.success('Job updated successfully!')
    },
    onError: () => {
      toast.error('Failed to update job.')
    }
  })
}
</script>

<template>
  <AdminDashboardLayout>
    <div class="p-4 lg:p-6 bg-gradient-to-br from-orange-50 via-white to-red-50 min-h-screen">
      <div class="flex items-center justify-between mb-6">
        <div class="flex items-center gap-4">
          <Button variant="ghost" @click="router.visit('/admin/jobs')" class="hover:bg-orange-100">
            <ArrowLeft class="h-4 w-4 mr-2" />
            Back to Jobs
          </Button>
          <div>
            <h1 class="text-3xl font-bold tracking-tight text-gray-900 dark:text-white">Edit Job</h1>
            <p class="text-gray-600 dark:text-gray-400 mt-1">Update job details</p>
          </div>
        </div>
      </div>

      <Card class="shadow-lg max-w-4xl">
        <CardHeader>
          <CardTitle class="text-gray-900 dark:text-white">Job Information</CardTitle>
        </CardHeader>
        <CardContent>
          <form @submit.prevent="submit" class="space-y-6">
            <!-- Basic Information -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
              <div>
                <Label for="title">Job Title <span class="text-red-500">*</span></Label>
                <Input
                  id="title"
                  v-model="form.title"
                  required
                  class="mt-1"
                  :class="{ 'border-red-500': form.errors.title }"
                />
                <p v-if="form.errors.title" class="text-red-500 text-xs mt-1">{{ form.errors.title }}</p>
              </div>
              <div class="relative">
                <Label for="department">Department</Label>
                <div class="relative mt-1">
                  <div class="relative">
                    <Search class="absolute left-3 top-1/2 transform -translate-y-1/2 h-4 w-4 text-gray-400" />
                    <Input
                      id="department"
                      v-model="departmentSearch"
                      @focus="showDepartmentDropdown = true"
                      @input="showDepartmentDropdown = true"
                      placeholder="Search or select department (e.g., Sales Girl, Accountant, Marketer)"
                      :class="{ 'border-red-500': form.errors.department }"
                      class="pl-10 pr-10"
                    />
                    <div v-if="form.department" class="absolute right-10 top-1/2 transform -translate-y-1/2">
                      <button
                        type="button"
                        @click="clearDepartment"
                        class="p-1 hover:bg-gray-100 dark:hover:bg-gray-800 rounded-full transition-colors"
                      >
                        <X class="h-4 w-4 text-gray-400 hover:text-gray-600" />
                      </button>
                    </div>
                    <button
                      type="button"
                      @click="showDepartmentDropdown = !showDepartmentDropdown"
                      class="absolute right-3 top-1/2 transform -translate-y-1/2 p-1 hover:bg-gray-100 dark:hover:bg-gray-800 rounded-full transition-colors"
                    >
                      <ChevronDown 
                        class="h-4 w-4 text-gray-400 transition-transform"
                        :class="{ 'rotate-180': showDepartmentDropdown }"
                      />
                    </button>
                  </div>
                  
                  <!-- Dropdown -->
                  <div
                    v-if="showDepartmentDropdown"
                    class="department-dropdown-container absolute z-50 w-full mt-1 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-lg shadow-lg max-h-60 overflow-y-auto"
                  >
                    <div
                      v-if="filteredDepartments.length === 0"
                      class="p-4 text-center text-gray-500 text-sm"
                    >
                      No departments found
                    </div>
                    <div
                      v-for="dept in filteredDepartments"
                      :key="dept"
                      @click="selectDepartment(dept)"
                      class="px-4 py-2 hover:bg-orange-50 dark:hover:bg-gray-700 cursor-pointer transition-colors border-b border-gray-100 dark:border-gray-700 last:border-b-0"
                      :class="{ 'bg-orange-100 dark:bg-gray-700': form.department === dept }"
                    >
                      <div class="flex items-center justify-between">
                        <span class="text-sm text-gray-900 dark:text-gray-100">{{ dept }}</span>
                        <span v-if="form.department === dept" class="text-orange-600 dark:text-orange-400 text-xs">✓</span>
                      </div>
                    </div>
                  </div>
                </div>
                <p v-if="form.errors.department" class="mt-1 text-sm text-red-500">{{ form.errors.department }}</p>
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                  Type to search or click to browse departments
                </p>
              </div>
            </div>

            <!-- Location -->
            <div>
              <Label for="location">Location</Label>
              <Input
                id="location"
                v-model="form.location"
                class="mt-1"
                placeholder="e.g., Lagos, Nigeria or Remote"
                :class="{ 'border-red-500': form.errors.location }"
              />
              <p v-if="form.errors.location" class="text-red-500 text-xs mt-1">{{ form.errors.location }}</p>
              <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                Enter the job location (e.g., city, state, or "Remote")
              </p>
            </div>

            <div>
              <Label for="description">Description <span class="text-red-500">*</span></Label>
              <textarea
                id="description"
                v-model="form.description"
                required
                rows="6"
                class="w-full mt-1 px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-orange-500"
                :class="{ 'border-red-500': form.errors.description }"
              ></textarea>
              <p v-if="form.errors.description" class="text-red-500 text-xs mt-1">{{ form.errors.description }}</p>
            </div>

            <!-- Salary -->
            <div>
              <Label>Salary (Optional)</Label>
              <p class="text-xs text-gray-500 dark:text-gray-400 mb-2">
                Specify the salary for this position. You can set a fixed amount, a range, or leave it as negotiable.
              </p>
              
              <!-- Salary Type Selection -->
              <div class="mb-4">
                <Label for="salary_type" class="mb-2 block">Salary Type</Label>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                  <label class="flex items-center space-x-2 p-3 border-2 rounded-lg cursor-pointer transition-all"
                    :class="form.salary_type === 'negotiable' 
                      ? 'border-orange-500 bg-orange-50 dark:bg-orange-900/20' 
                      : 'border-gray-300 dark:border-gray-600 hover:border-orange-300'">
                    <input
                      type="radio"
                      v-model="form.salary_type"
                      value="negotiable"
                      class="text-orange-500 focus:ring-orange-500"
                    />
                    <span class="text-sm font-medium text-gray-700 dark:text-gray-300">Negotiable</span>
                  </label>
                  <label class="flex items-center space-x-2 p-3 border-2 rounded-lg cursor-pointer transition-all"
                    :class="form.salary_type === 'fixed' 
                      ? 'border-orange-500 bg-orange-50 dark:bg-orange-900/20' 
                      : 'border-gray-300 dark:border-gray-600 hover:border-orange-300'">
                    <input
                      type="radio"
                      v-model="form.salary_type"
                      value="fixed"
                      class="text-orange-500 focus:ring-orange-500"
                    />
                    <span class="text-sm font-medium text-gray-700 dark:text-gray-300">Fixed Amount</span>
                  </label>
                  <label class="flex items-center space-x-2 p-3 border-2 rounded-lg cursor-pointer transition-all"
                    :class="form.salary_type === 'range' 
                      ? 'border-orange-500 bg-orange-50 dark:bg-orange-900/20' 
                      : 'border-gray-300 dark:border-gray-600 hover:border-orange-300'">
                    <input
                      type="radio"
                      v-model="form.salary_type"
                      value="range"
                      class="text-orange-500 focus:ring-orange-500"
                    />
                    <span class="text-sm font-medium text-gray-700 dark:text-gray-300">Salary Range</span>
                  </label>
                </div>
              </div>

              <!-- Fixed Amount -->
              <div v-if="form.salary_type === 'fixed'" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                  <Label for="salary_amount">Salary Amount <span class="text-red-500">*</span></Label>
                  <Input
                    id="salary_amount"
                    v-model="form.salary_amount"
                    type="number"
                    step="0.01"
                    min="0"
                    placeholder="e.g., 75000"
                    :class="{ 'border-red-500': form.errors.salary_amount }"
                    class="mt-1"
                    required
                  />
                  <p v-if="form.errors.salary_amount" class="text-red-500 text-xs mt-1">{{ form.errors.salary_amount }}</p>
                </div>
                <div>
                  <Label for="salary_currency">Currency</Label>
                  <select
                    id="salary_currency"
                    v-model="form.salary_currency"
                    class="w-full mt-1 px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-orange-500"
                    :class="{ 'border-red-500': form.errors.salary_currency }"
                  >
                    <option value="NGN">NGN (₦)</option>
                    <option value="USD">USD ($)</option>
                    <option value="GBP">GBP (£)</option>
                    <option value="EUR">EUR (€)</option>
                  </select>
                  <p v-if="form.errors.salary_currency" class="text-red-500 text-xs mt-1">{{ form.errors.salary_currency }}</p>
                </div>
              </div>

              <!-- Salary Range -->
              <div v-if="form.salary_type === 'range'" class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                  <Label for="salary_min">Minimum Salary <span class="text-red-500">*</span></Label>
                  <Input
                    id="salary_min"
                    v-model="form.salary_min"
                    type="number"
                    step="0.01"
                    min="0"
                    placeholder="e.g., 50000"
                    :class="{ 'border-red-500': form.errors.salary_min }"
                    class="mt-1"
                    required
                  />
                  <p v-if="form.errors.salary_min" class="text-red-500 text-xs mt-1">{{ form.errors.salary_min }}</p>
                </div>
                <div>
                  <Label for="salary_max">Maximum Salary <span class="text-red-500">*</span></Label>
                  <Input
                    id="salary_max"
                    v-model="form.salary_max"
                    type="number"
                    step="0.01"
                    min="0"
                    placeholder="e.g., 100000"
                    :class="{ 'border-red-500': form.errors.salary_max }"
                    class="mt-1"
                    required
                  />
                  <p v-if="form.errors.salary_max" class="text-red-500 text-xs mt-1">{{ form.errors.salary_max }}</p>
                </div>
                <div>
                  <Label for="salary_currency">Currency</Label>
                  <select
                    id="salary_currency"
                    v-model="form.salary_currency"
                    class="w-full mt-1 px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-orange-500"
                    :class="{ 'border-red-500': form.errors.salary_currency }"
                  >
                    <option value="NGN">NGN (₦)</option>
                    <option value="USD">USD ($)</option>
                    <option value="GBP">GBP (£)</option>
                    <option value="EUR">EUR (€)</option>
                  </select>
                  <p v-if="form.errors.salary_currency" class="text-red-500 text-xs mt-1">{{ form.errors.salary_currency }}</p>
                </div>
              </div>

              <!-- Negotiable (no input needed) -->
              <div v-if="form.salary_type === 'negotiable'" class="p-4 bg-gray-50 dark:bg-gray-800/50 rounded-lg border border-gray-200 dark:border-gray-700">
                <p class="text-sm text-gray-600 dark:text-gray-400">
                  Salary will be displayed as "Negotiable" for applicants.
                </p>
              </div>
            </div>

            <!-- Status and Approval -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
              <div>
                <Label for="status">Status <span class="text-red-500">*</span></Label>
                <select
                  id="status"
                  v-model="form.status"
                  required
                  class="w-full mt-1 px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-orange-500"
                >
                  <option value="open">Open</option>
                  <option value="closed">Closed</option>
                </select>
              </div>
              <div>
                <Label for="approval_status">Approval Status <span class="text-red-500">*</span></Label>
                <select
                  id="approval_status"
                  v-model="form.approval_status"
                  required
                  class="w-full mt-1 px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-orange-500"
                >
                  <option value="pending">Pending</option>
                  <option value="approved">Approved</option>
                  <option value="rejected">Rejected</option>
                </select>
              </div>
            </div>

            <!-- Rejection Reason (if rejected) -->
            <div v-if="form.approval_status === 'rejected'">
              <Label for="rejection_reason">Rejection Reason</Label>
              <textarea
                id="rejection_reason"
                v-model="form.rejection_reason"
                rows="3"
                class="w-full mt-1 px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-orange-500"
                placeholder="Reason for rejection..."
              ></textarea>
            </div>

            <!-- Required File Types -->
            <div>
              <Label>Required File Types</Label>
              <div class="mt-2 flex flex-wrap gap-2">
                <button
                  v-for="type in fileTypeOptions"
                  :key="type"
                  type="button"
                  @click="toggleFileType(type)"
                  :class="[
                    'px-4 py-2 rounded-lg text-sm font-semibold transition-colors',
                    selectedFileTypes.includes(type)
                      ? 'bg-[#F68B1E] text-white'
                      : 'bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-gray-600'
                  ]"
                >
                  {{ type.replace('_', ' ').replace(/\b\w/g, l => l.toUpperCase()) }}
                </button>
              </div>
            </div>

            <!-- Vendor Info (Read-only) -->
            <div class="border-t pt-4">
              <h3 class="text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">Vendor Information</h3>
              <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                <div>
                  <span class="text-gray-500 dark:text-gray-400">Store Name:</span>
                  <span class="ml-2 text-gray-900 dark:text-white font-medium">{{ job.vendor?.store_name || 'N/A' }}</span>
                </div>
                <div>
                  <span class="text-gray-500 dark:text-gray-400">Vendor Name:</span>
                  <span class="ml-2 text-gray-900 dark:text-white font-medium">{{ job.vendor?.user?.name || 'N/A' }}</span>
                </div>
              </div>
            </div>

            <!-- Actions -->
            <div class="flex items-center justify-end gap-4 pt-4 border-t">
              <Button type="button" variant="outline" @click="router.visit('/admin/jobs')">
                Cancel
              </Button>
              <Button type="submit" :disabled="form.processing" class="bg-[#F68B1E] hover:bg-[#F68B1E]/90 text-white">
                <Save class="h-4 w-4 mr-2" />
                {{ form.processing ? 'Saving...' : 'Save Changes' }}
              </Button>
            </div>
          </form>
        </CardContent>
      </Card>
    </div>
  </AdminDashboardLayout>
</template>

