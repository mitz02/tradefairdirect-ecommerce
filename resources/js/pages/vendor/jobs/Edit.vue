<script setup>
import { ref, computed, watch, onMounted, onUnmounted } from 'vue'
import { useForm, router } from '@inertiajs/vue3'
import VendorDashboardLayout from "@/components/layout/vendor/VendorDashboardLayout.vue"
import Button from "@/components/ui/button.vue"
import Input from "@/components/ui/input.vue"
import Label from "@/components/ui/label.vue"
import Textarea from "@/components/ui/textarea.vue"
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import Checkbox from "@/components/ui/checkbox.vue"
import Select from "@/components/ui/select.vue"
import SelectContent from "@/components/ui/select-content.vue"
import SelectItem from "@/components/ui/select-item.vue"
import SelectTrigger from "@/components/ui/select-trigger.vue"
import SelectValue from "@/components/ui/select-value.vue"
import { ArrowLeft, Save, Search, ChevronDown, X } from 'lucide-vue-next'

const props = defineProps({
  job: {
    type: Object,
    required: true
  },
  adminJobSettings: {
    type: Object,
    default: () => ({})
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

// Comprehensive list of all possible documents vendors might request
const allDocumentTypes = [
  // Core Application Documents
  'CV / Resume',
  'Cover Letter',
  'Portfolio',
  'Work Samples',
  'Reference Letters',
  
  // Identification Documents
  'ID Card',
  'National ID',
  'Passport',
  'Driver\'s License',
  'Voter\'s Card',
  'Birth Certificate',
  
  // Educational Documents
  'Educational Certificate',
  'Degree Certificate',
  'Diploma Certificate',
  'Transcript',
  'NYSC Certificate',
  'WAEC / NECO Certificate',
  'Professional Certification',
  'Training Certificate',
  
  // Employment & Financial Documents
  'Employment Letter',
  'Previous Employment Letter',
  'Bank Statement',
  'Proof of Income',
  'Tax Identification Number (TIN)',
  'Pension Statement',
  
  // Legal & Security Documents
  'Police Clearance Certificate',
  'Criminal Record Check',
  'Medical Certificate',
  'Health Certificate',
  'Guarantor Form',
  'Proof of Address',
  'Utility Bill'
]

const availableFileTypes = computed(() => {
  // Use admin settings if available, otherwise use comprehensive list
  const adminSuggested = props.adminJobSettings?.suggested_file_titles
  if (adminSuggested && Array.isArray(adminSuggested) && adminSuggested.length > 0) {
    // Merge admin suggestions with comprehensive list, removing duplicates
    const merged = [...new Set([...adminSuggested, ...allDocumentTypes])]
    return merged.sort()
  }
  return allDocumentTypes
})

const toggleFileType = (fileType) => {
  const index = form.required_file_types.indexOf(fileType)
  if (index > -1) {
    form.required_file_types.splice(index, 1)
  } else {
    form.required_file_types.push(fileType)
  }
}

// Helper function to categorize documents
const categorizeDocument = (doc) => {
  const docLower = doc.toLowerCase()
  
  // Core Application Documents
  if (['cv', 'resume', 'cover letter', 'portfolio', 'work sample', 'reference'].some(keyword => docLower.includes(keyword))) {
    return 'core'
  }
  
  // Identification Documents
  if (['id card', 'national id', 'passport', 'driver', 'voter', 'birth certificate'].some(keyword => docLower.includes(keyword))) {
    return 'identification'
  }
  
  // Educational Documents
  if (['certificate', 'degree', 'diploma', 'transcript', 'nysc', 'waec', 'neco', 'professional', 'training'].some(keyword => docLower.includes(keyword))) {
    return 'educational'
  }
  
  // Employment & Financial Documents
  if (['employment', 'bank', 'statement', 'income', 'tin', 'tax', 'pension'].some(keyword => docLower.includes(keyword))) {
    return 'employment'
  }
  
  // Legal & Security Documents
  if (['police', 'clearance', 'criminal', 'medical', 'health', 'guarantor', 'address', 'utility'].some(keyword => docLower.includes(keyword))) {
    return 'legal'
  }
  
  // Default to core if no match
  return 'core'
}

// Group documents by category
const documentsByCategory = computed(() => {
  const categories = {
    core: [],
    identification: [],
    educational: [],
    employment: [],
    legal: []
  }
  
  availableFileTypes.value.forEach(doc => {
    const category = categorizeDocument(doc)
    if (categories[category]) {
      categories[category].push(doc)
    }
  })
  
  return categories
})

const handleSubmit = () => {
  form.put(`/vendor/jobs/${props.job.id}`, {
    onSuccess: () => {
      router.visit('/vendor/jobs')
    },
    onError: (errors) => {
      console.error('Error updating job:', errors)
    }
  })
}
</script>

<template>
  <VendorDashboardLayout>
    <div class="container mx-auto p-6 max-w-4xl">
      <div class="mb-6 flex items-center justify-between">
        <h1 class="text-3xl font-bold text-gray-900 dark:text-white">Edit Job Posting</h1>
        <Button variant="outline" @click="router.visit('/vendor/jobs')">
          <ArrowLeft class="mr-2 h-4 w-4" /> Back to Jobs
        </Button>
      </div>

      <Card class="shadow-lg">
        <CardHeader>
          <CardTitle>Job Details</CardTitle>
        </CardHeader>
        <CardContent>
          <form @submit.prevent="handleSubmit" class="space-y-6">
            <!-- Title -->
            <div>
              <Label for="title" class="text-gray-700 dark:text-gray-300">
                Job Title <span class="text-red-500">*</span>
              </Label>
              <Input
                id="title"
                v-model="form.title"
                placeholder="e.g., Senior Software Developer"
                :class="{ 'border-red-500': form.errors.title }"
                required
                class="mt-1"
              />
              <p v-if="form.errors.title" class="mt-1 text-sm text-red-500">{{ form.errors.title }}</p>
            </div>

            <!-- Department - Searchable Dropdown -->
            <div class="relative">
              <Label for="department" class="text-gray-700 dark:text-gray-300">
                Department
              </Label>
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

            <!-- Location -->
            <div>
              <Label for="location" class="text-gray-700 dark:text-gray-300">
                Location
              </Label>
              <Input
                id="location"
                v-model="form.location"
                placeholder="e.g., Lagos, Nigeria or Remote"
                :class="{ 'border-red-500': form.errors.location }"
                class="mt-1"
              />
              <p v-if="form.errors.location" class="mt-1 text-sm text-red-500">{{ form.errors.location }}</p>
              <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                Enter the job location (e.g., city, state, or "Remote")
              </p>
            </div>

            <!-- Description -->
            <div>
              <Label for="description" class="text-gray-700 dark:text-gray-300">
                Job Description <span class="text-red-500">*</span>
              </Label>
              <Textarea
                id="description"
                v-model="form.description"
                :rows="10"
                placeholder="Describe the job requirements, responsibilities, qualifications, and any other relevant details..."
                :class="{ 'border-red-500': form.errors.description }"
                required
                class="mt-1"
              />
              <p v-if="form.errors.description" class="mt-1 text-sm text-red-500">{{ form.errors.description }}</p>
            </div>

            <!-- Salary -->
            <div>
              <Label class="text-gray-700 dark:text-gray-300 mb-2 block">
                Salary (Optional)
              </Label>
              <p class="text-sm text-gray-600 dark:text-gray-400 mb-3">
                Specify the salary for this position. You can set a fixed amount, a range, or leave it as negotiable.
              </p>
              
              <!-- Salary Type Selection -->
              <div class="mb-4">
                <Label for="salary_type" class="text-gray-700 dark:text-gray-300 mb-2 block">
                  Salary Type
                </Label>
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
                  <Label for="salary_amount" class="text-gray-700 dark:text-gray-300">
                    Salary Amount <span class="text-red-500">*</span>
                  </Label>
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
                  <p v-if="form.errors.salary_amount" class="mt-1 text-sm text-red-500">{{ form.errors.salary_amount }}</p>
                </div>
                <div>
                  <Label for="salary_currency" class="text-gray-700 dark:text-gray-300">
                    Currency
                  </Label>
                  <select
                    id="salary_currency"
                    v-model="form.salary_currency"
                    class="mt-1 w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-orange-500"
                    :class="{ 'border-red-500': form.errors.salary_currency }"
                  >
                    <option value="NGN">NGN (₦)</option>
                    <option value="USD">USD ($)</option>
                    <option value="GBP">GBP (£)</option>
                    <option value="EUR">EUR (€)</option>
                  </select>
                  <p v-if="form.errors.salary_currency" class="mt-1 text-sm text-red-500">{{ form.errors.salary_currency }}</p>
                </div>
              </div>

              <!-- Salary Range -->
              <div v-if="form.salary_type === 'range'" class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                  <Label for="salary_min" class="text-gray-700 dark:text-gray-300">
                    Minimum Salary <span class="text-red-500">*</span>
                  </Label>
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
                  <p v-if="form.errors.salary_min" class="mt-1 text-sm text-red-500">{{ form.errors.salary_min }}</p>
                </div>
                <div>
                  <Label for="salary_max" class="text-gray-700 dark:text-gray-300">
                    Maximum Salary <span class="text-red-500">*</span>
                  </Label>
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
                  <p v-if="form.errors.salary_max" class="mt-1 text-sm text-red-500">{{ form.errors.salary_max }}</p>
                </div>
                <div>
                  <Label for="salary_currency" class="text-gray-700 dark:text-gray-300">
                    Currency
                  </Label>
                  <select
                    id="salary_currency"
                    v-model="form.salary_currency"
                    class="mt-1 w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-orange-500"
                    :class="{ 'border-red-500': form.errors.salary_currency }"
                  >
                    <option value="NGN">NGN (₦)</option>
                    <option value="USD">USD ($)</option>
                    <option value="GBP">GBP (£)</option>
                    <option value="EUR">EUR (€)</option>
                  </select>
                  <p v-if="form.errors.salary_currency" class="mt-1 text-sm text-red-500">{{ form.errors.salary_currency }}</p>
                </div>
              </div>

              <!-- Negotiable (no input needed) -->
              <div v-if="form.salary_type === 'negotiable'" class="p-4 bg-gray-50 dark:bg-gray-800/50 rounded-lg border border-gray-200 dark:border-gray-700">
                <p class="text-sm text-gray-600 dark:text-gray-400">
                  Salary will be displayed as "Negotiable" for applicants.
                </p>
              </div>
            </div>

            <!-- Status -->
            <div>
              <Label for="status" class="text-gray-700 dark:text-gray-300">
                Status
              </Label>
              <Select v-model="form.status" class="mt-1">
                <SelectTrigger>
                  <SelectValue placeholder="Select job status" />
                </SelectTrigger>
                <SelectContent>
                  <SelectItem value="open">Open</SelectItem>
                  <SelectItem value="closed">Closed</SelectItem>
                </SelectContent>
              </Select>
              <p v-if="form.errors.status" class="mt-1 text-sm text-red-500">{{ form.errors.status }}</p>
            </div>

            <!-- Required File Types -->
            <div>
              <Label class="text-gray-700 dark:text-gray-300 mb-2 block text-lg font-semibold">
                Required Documents
              </Label>
              <p class="text-sm text-gray-600 dark:text-gray-400 mb-4">
                Select which documents applicants must submit with their application. You can select multiple documents.
              </p>
              
              <!-- Document Categories -->
              <div class="space-y-4">
                <!-- Core Application Documents -->
                <div v-if="documentsByCategory.core.length > 0" class="border border-gray-200 dark:border-gray-700 rounded-lg p-4 bg-gray-50 dark:bg-gray-800/50">
                  <h4 class="text-sm font-semibold text-gray-900 dark:text-gray-100 mb-3 flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-blue-500"></span>
                    Core Application Documents
                  </h4>
                  <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-2">
                    <div
                      v-for="fileType in documentsByCategory.core"
                      :key="fileType"
                      class="flex items-center space-x-2 p-2.5 border-2 rounded-lg hover:border-orange-400 dark:hover:border-orange-500 cursor-pointer transition-all duration-200"
                      :class="form.required_file_types.includes(fileType) 
                        ? 'border-orange-500 bg-orange-50 dark:bg-orange-900/20 shadow-sm' 
                        : 'border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 hover:bg-gray-50 dark:hover:bg-gray-700'"
                      @click="toggleFileType(fileType)"
                    >
                      <Checkbox
                        :id="`file-type-${fileType}`"
                        :checked="form.required_file_types.includes(fileType)"
                        @update:checked="toggleFileType(fileType)"
                        class="flex-shrink-0"
                      />
                      <Label :for="`file-type-${fileType}`" class="cursor-pointer flex-1 text-sm font-medium text-gray-700 dark:text-gray-300">
                        {{ fileType }}
                      </Label>
                    </div>
                  </div>
                </div>

                <!-- Identification Documents -->
                <div v-if="documentsByCategory.identification.length > 0" class="border border-gray-200 dark:border-gray-700 rounded-lg p-4 bg-gray-50 dark:bg-gray-800/50">
                  <h4 class="text-sm font-semibold text-gray-900 dark:text-gray-100 mb-3 flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-green-500"></span>
                    Identification Documents
                  </h4>
                  <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-2">
                    <div
                      v-for="fileType in documentsByCategory.identification"
                      :key="fileType"
                      class="flex items-center space-x-2 p-2.5 border-2 rounded-lg hover:border-orange-400 dark:hover:border-orange-500 cursor-pointer transition-all duration-200"
                      :class="form.required_file_types.includes(fileType) 
                        ? 'border-orange-500 bg-orange-50 dark:bg-orange-900/20 shadow-sm' 
                        : 'border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 hover:bg-gray-50 dark:hover:bg-gray-700'"
                      @click="toggleFileType(fileType)"
                    >
                      <Checkbox
                        :id="`file-type-${fileType}`"
                        :checked="form.required_file_types.includes(fileType)"
                        @update:checked="toggleFileType(fileType)"
                        class="flex-shrink-0"
                      />
                      <Label :for="`file-type-${fileType}`" class="cursor-pointer flex-1 text-sm font-medium text-gray-700 dark:text-gray-300">
                        {{ fileType }}
                      </Label>
                    </div>
                  </div>
                </div>

                <!-- Educational Documents -->
                <div v-if="documentsByCategory.educational.length > 0" class="border border-gray-200 dark:border-gray-700 rounded-lg p-4 bg-gray-50 dark:bg-gray-800/50">
                  <h4 class="text-sm font-semibold text-gray-900 dark:text-gray-100 mb-3 flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-purple-500"></span>
                    Educational Documents
                  </h4>
                  <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-2">
                    <div
                      v-for="fileType in documentsByCategory.educational"
                      :key="fileType"
                      class="flex items-center space-x-2 p-2.5 border-2 rounded-lg hover:border-orange-400 dark:hover:border-orange-500 cursor-pointer transition-all duration-200"
                      :class="form.required_file_types.includes(fileType) 
                        ? 'border-orange-500 bg-orange-50 dark:bg-orange-900/20 shadow-sm' 
                        : 'border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 hover:bg-gray-50 dark:hover:bg-gray-700'"
                      @click="toggleFileType(fileType)"
                    >
                      <Checkbox
                        :id="`file-type-${fileType}`"
                        :checked="form.required_file_types.includes(fileType)"
                        @update:checked="toggleFileType(fileType)"
                        class="flex-shrink-0"
                      />
                      <Label :for="`file-type-${fileType}`" class="cursor-pointer flex-1 text-sm font-medium text-gray-700 dark:text-gray-300">
                        {{ fileType }}
                      </Label>
                    </div>
                  </div>
                </div>

                <!-- Employment & Financial Documents -->
                <div v-if="documentsByCategory.employment.length > 0" class="border border-gray-200 dark:border-gray-700 rounded-lg p-4 bg-gray-50 dark:bg-gray-800/50">
                  <h4 class="text-sm font-semibold text-gray-900 dark:text-gray-100 mb-3 flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-yellow-500"></span>
                    Employment & Financial Documents
                  </h4>
                  <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-2">
                    <div
                      v-for="fileType in documentsByCategory.employment"
                      :key="fileType"
                      class="flex items-center space-x-2 p-2.5 border-2 rounded-lg hover:border-orange-400 dark:hover:border-orange-500 cursor-pointer transition-all duration-200"
                      :class="form.required_file_types.includes(fileType) 
                        ? 'border-orange-500 bg-orange-50 dark:bg-orange-900/20 shadow-sm' 
                        : 'border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 hover:bg-gray-50 dark:hover:bg-gray-700'"
                      @click="toggleFileType(fileType)"
                    >
                      <Checkbox
                        :id="`file-type-${fileType}`"
                        :checked="form.required_file_types.includes(fileType)"
                        @update:checked="toggleFileType(fileType)"
                        class="flex-shrink-0"
                      />
                      <Label :for="`file-type-${fileType}`" class="cursor-pointer flex-1 text-sm font-medium text-gray-700 dark:text-gray-300">
                        {{ fileType }}
                      </Label>
                    </div>
                  </div>
                </div>

                <!-- Legal & Security Documents -->
                <div v-if="documentsByCategory.legal.length > 0" class="border border-gray-200 dark:border-gray-700 rounded-lg p-4 bg-gray-50 dark:bg-gray-800/50">
                  <h4 class="text-sm font-semibold text-gray-900 dark:text-gray-100 mb-3 flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-red-500"></span>
                    Legal & Security Documents
                  </h4>
                  <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-2">
                    <div
                      v-for="fileType in documentsByCategory.legal"
                      :key="fileType"
                      class="flex items-center space-x-2 p-2.5 border-2 rounded-lg hover:border-orange-400 dark:hover:border-orange-500 cursor-pointer transition-all duration-200"
                      :class="form.required_file_types.includes(fileType) 
                        ? 'border-orange-500 bg-orange-50 dark:bg-orange-900/20 shadow-sm' 
                        : 'border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 hover:bg-gray-50 dark:hover:bg-gray-700'"
                      @click="toggleFileType(fileType)"
                    >
                      <Checkbox
                        :id="`file-type-${fileType}`"
                        :checked="form.required_file_types.includes(fileType)"
                        @update:checked="toggleFileType(fileType)"
                        class="flex-shrink-0"
                      />
                      <Label :for="`file-type-${fileType}`" class="cursor-pointer flex-1 text-sm font-medium text-gray-700 dark:text-gray-300">
                        {{ fileType }}
                      </Label>
                    </div>
                  </div>
                </div>

              </div>

              <!-- Selected Documents Summary -->
              <div v-if="form.required_file_types.length > 0" class="mt-4 p-3 bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-800 rounded-lg">
                <p class="text-sm font-semibold text-blue-900 dark:text-blue-300 mb-2">
                  Selected Documents ({{ form.required_file_types.length }}):
                </p>
                <div class="flex flex-wrap gap-2">
                  <span
                    v-for="selectedType in form.required_file_types"
                    :key="selectedType"
                    class="inline-flex items-center gap-1 px-2.5 py-1 text-xs font-medium bg-blue-100 dark:bg-blue-800 text-blue-800 dark:text-blue-200 rounded-full"
                  >
                    {{ selectedType }}
                    <button
                      type="button"
                      @click="toggleFileType(selectedType)"
                      class="ml-1 hover:text-blue-600 dark:hover:text-blue-400"
                    >
                      <X class="h-3 w-3" />
                    </button>
                  </span>
                </div>
              </div>

              <p class="mt-4 text-xs text-gray-500 dark:text-gray-400 bg-gray-50 dark:bg-gray-800/50 p-3 rounded-lg">
                <strong>Note:</strong> Applicants can upload up to {{ adminJobSettings?.max_buyer_files || 5 }} files and select which ones to include with their application.
              </p>
              
              <div v-if="form.errors.required_file_types || Object.keys(form.errors).some(key => key.startsWith('required_file_types.'))" class="mt-2 space-y-1">
                <p v-if="form.errors.required_file_types" class="text-sm text-red-500">
                  {{ Array.isArray(form.errors.required_file_types) ? form.errors.required_file_types.join(', ') : form.errors.required_file_types }}
                </p>
                <p v-for="(errorKey, index) in Object.keys(form.errors).filter(key => key.startsWith('required_file_types.'))" :key="index" class="text-sm text-red-500">
                  {{ form.errors[errorKey] }}
                </p>
              </div>
            </div>

            <!-- Submit Buttons -->
            <div class="flex justify-end gap-3 pt-4 border-t dark:border-gray-700">
              <Button type="button" variant="outline" @click="router.visit('/vendor/jobs')">
                Cancel
              </Button>
              <Button type="submit" :disabled="form.processing" class="bg-jumia-yellow hover:bg-jumia-yellow/80 text-black shadow-md">
                <Save class="mr-2 h-4 w-4" />
                {{ form.processing ? 'Saving...' : 'Save Changes' }}
              </Button>
            </div>
          </form>
        </CardContent>
      </Card>
    </div>
  </VendorDashboardLayout>
</template>

