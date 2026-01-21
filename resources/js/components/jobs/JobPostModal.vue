<script setup>
import { ref, watch, computed } from 'vue'
import { useForm } from '@inertiajs/vue3'
import Dialog from "@/components/ui/dialog.vue"
import DialogContent from "@/components/ui/dialog-content.vue"
import DialogDescription from "@/components/ui/dialog-description.vue"
import DialogFooter from "@/components/ui/dialog-footer.vue"
import DialogHeader from "@/components/ui/dialog-header.vue"
import DialogTitle from "@/components/ui/dialog-title.vue"
import Button from "@/components/ui/button.vue"
import Input from "@/components/ui/input.vue"
import Label from "@/components/ui/label.vue"
import Textarea from "@/components/ui/textarea.vue"
import Select from "@/components/ui/select.vue"
import SelectContent from "@/components/ui/select-content.vue"
import SelectItem from "@/components/ui/select-item.vue"
import SelectTrigger from "@/components/ui/select-trigger.vue"
import SelectValue from "@/components/ui/select-value.vue"
import Checkbox from "@/components/ui/checkbox.vue"

const props = defineProps({
  isOpen: {
    type: Boolean,
    required: true
  },
  onClose: {
    type: Function,
    required: true
  },
  onSave: {
    type: Function,
    required: true
  },
  initialData: {
    type: Object,
    default: null
  },
  adminJobSettings: {
    type: Object,
    default: () => ({})
  }
})

const form = useForm({
  title: '',
  department: '',
  description: '',
  status: 'open',
  required_file_types: [],
})

const availableFileTypes = computed(() => {
  return props.adminJobSettings?.suggested_file_titles || ['CV', 'Resume', 'Cover Letter', 'Portfolio', 'Certificate', 'Other']
})

watch(() => [props.initialData, props.isOpen], () => {
  if (props.isOpen) {
    if (props.initialData) {
      form.title = props.initialData.title || ''
      form.department = props.initialData.department || ''
      form.description = props.initialData.description || ''
      form.status = props.initialData.status || 'open'
      form.required_file_types = props.initialData.required_file_types || []
    } else {
      form.reset()
      form.status = 'open'
      form.required_file_types = []
    }
  }
}, { immediate: true })

const handleSubmit = () => {
  if (props.initialData) {
    form.put(`/vendor/jobs/${props.initialData.id}`, {
      onSuccess: () => {
        props.onClose()
      },
      onError: (e) => {
        console.error("Error updating job:", e)
      }
    })
  } else {
    form.post('/vendor/jobs', {
      onSuccess: () => {
        props.onClose()
      },
      onError: (e) => {
        console.error("Error creating job:", e)
      }
    })
  }
}
</script>

<template>
  <Dialog :open="isOpen" @update:open="(value) => !value && onClose()">
    <DialogContent class="sm:max-w-[600px] shadow-lg">
      <DialogHeader>
        <DialogTitle class="text-gray-900 dark:text-gray-50">{{ initialData ? 'Edit Job Posting' : 'Create New Job Posting' }}</DialogTitle>
        <DialogDescription>
          {{ initialData ? 'Update the details of this job.' : 'Post a new job opening for your team.' }}
        </DialogDescription>
      </DialogHeader>
      <form @submit.prevent="handleSubmit" class="grid gap-4 py-4">
        <div class="grid grid-cols-4 items-center gap-4">
          <Label for="title" class="text-right text-gray-700 dark:text-gray-300">
            Title <span class="text-red-500">*</span>
          </Label>
          <Input 
            id="title" 
            v-model="form.title" 
            class="col-span-3" 
            placeholder="e.g., Senior Software Developer" 
            :class="{ 'border-red-500': form.errors.title }"
            required 
          />
          <div v-if="form.errors.title" class="col-span-4 col-start-2 text-red-500 text-sm">{{ form.errors.title }}</div>
        </div>
        <div class="grid grid-cols-4 items-center gap-4">
          <Label for="department" class="text-right text-gray-700 dark:text-gray-300">
            Department
          </Label>
          <Input 
            id="department" 
            v-model="form.department" 
            class="col-span-3" 
            placeholder="e.g., Engineering"
            :class="{ 'border-red-500': form.errors.department }"
          />
          <div v-if="form.errors.department" class="col-span-4 col-start-2 text-red-500 text-sm">{{ form.errors.department }}</div>
        </div>
        <div class="grid grid-cols-4 items-start gap-4">
          <Label for="description" class="text-right pt-2 text-gray-700 dark:text-gray-300">
            Description <span class="text-red-500">*</span>
          </Label>
          <Textarea 
            id="description" 
            v-model="form.description" 
            class="col-span-3" 
            :rows="6" 
            placeholder="Describe the job requirements, responsibilities, and qualifications..."
            :class="{ 'border-red-500': form.errors.description }"
            required 
          />
          <div v-if="form.errors.description" class="col-span-4 col-start-2 text-red-500 text-sm">{{ form.errors.description }}</div>
        </div>
        <div class="grid grid-cols-4 items-start gap-4">
          <Label class="text-right pt-2 text-gray-700 dark:text-gray-300">
            Required Files
          </Label>
          <div class="col-span-3 space-y-2">
            <div v-for="fileType in availableFileTypes" :key="fileType" class="flex items-center">
              <Checkbox
                :id="`file-type-${fileType}`"
                :checked="form.required_file_types.includes(fileType)"
                @update:checked="checked => {
                  if (checked) {
                    form.required_file_types.push(fileType)
                  } else {
                    form.required_file_types = form.required_file_types.filter(t => t !== fileType)
                  }
                }"
              />
              <Label :for="`file-type-${fileType}`" class="ml-2">{{ fileType }}</Label>
            </div>
            <div v-if="form.errors.required_file_types" class="text-red-500 text-sm">{{ form.errors.required_file_types }}</div>
          </div>
        </div>
        <div v-if="initialData" class="grid grid-cols-4 items-center gap-4">
          <Label for="status" class="text-right text-gray-700 dark:text-gray-300">
            Status
          </Label>
          <Select v-model="form.status" class="col-span-3">
            <SelectTrigger>
              <SelectValue placeholder="Select job status" />
            </SelectTrigger>
            <SelectContent>
              <SelectItem value="open">Open</SelectItem>
              <SelectItem value="closed">Closed</SelectItem>
            </SelectContent>
          </Select>
          <div v-if="form.errors.status" class="col-span-4 col-start-2 text-red-500 text-sm">{{ form.errors.status }}</div>
        </div>

        <!-- Payment Notice -->
        <div v-if="adminJobSettings?.is_paid_posting_enabled && !initialData?.payment_status" class="col-span-4 bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-800 text-blue-800 dark:text-blue-300 p-3 rounded-lg text-sm">
          This job posting requires payment of ${{ parseFloat(adminJobSettings?.default_posting_price || 0).toFixed(2) }}. You will be redirected to the payment page after submission.
        </div>
        <div v-else-if="adminJobSettings?.requires_admin_approval && !initialData?.approved_at" class="col-span-4 bg-yellow-50 dark:bg-yellow-900/20 border border-yellow-200 dark:border-yellow-800 text-yellow-800 dark:text-yellow-300 p-3 rounded-lg text-sm">
          This job posting requires admin approval before it becomes visible to buyers.
        </div>

        <DialogFooter class="col-span-4 flex justify-end space-x-2 mt-4">
          <Button type="button" variant="outline" @click="onClose">Cancel</Button>
          <Button type="submit" :disabled="form.processing" class="bg-jumia-yellow hover:bg-jumia-yellow/80 text-black shadow-md">
            {{ initialData ? 'Save Changes' : 'Post Job' }}
          </Button>
        </DialogFooter>
      </form>
    </DialogContent>
  </Dialog>
</template>

