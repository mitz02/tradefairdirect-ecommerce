<script setup>
import Table from "@/components/ui/table.vue"
import TableBody from "@/components/ui/table-body.vue"
import TableCell from "@/components/ui/table-cell.vue"
import TableHead from "@/components/ui/table-head.vue"
import TableHeader from "@/components/ui/table-header.vue"
import TableRow from "@/components/ui/table-row.vue"
import Button from "@/components/ui/button.vue"
import { Edit, Trash2, CheckCircle, XCircle, Users } from 'lucide-vue-next'
import Badge from "@/components/ui/badge.vue"
import { cn } from "@/lib/utils"

defineProps({
  jobs: {
    type: Array,
    required: true
  },
  onEdit: {
    type: Function,
    required: true
  },
  onDelete: {
    type: Function,
    required: true
  },
  onToggleStatus: {
    type: Function,
    required: true
  },
  onViewApplications: {
    type: Function,
    default: null
  }
})

const getStatusBadgeClass = (status) => {
  switch (status) {
    case "open":
      return "bg-green-500 text-white"
    case "closed":
      return "bg-gray-500 text-white"
    default:
      return ""
  }
}

const getApprovalStatusBadgeClass = (approvalStatus) => {
  switch (approvalStatus) {
    case "pending":
      return "bg-yellow-500 text-white"
    case "approved":
      return "bg-green-500 text-white"
    case "rejected":
      return "bg-red-500 text-white"
    default:
      return "bg-gray-500 text-white"
  }
}
</script>

<template>
  <div class="rounded-lg border shadow-sm overflow-auto">
    <Table>
      <TableHeader>
        <TableRow>
          <TableHead>Title</TableHead>
          <TableHead>Department</TableHead>
          <TableHead>Status</TableHead>
          <TableHead>Approval Status</TableHead>
          <TableHead>Applicants</TableHead>
          <TableHead class="text-right">Actions</TableHead>
        </TableRow>
      </TableHeader>
      <TableBody>
        <TableRow v-for="job in jobs" :key="job.id" class="hover:bg-gray-50 dark:hover:bg-gray-800">
          <TableCell class="font-medium text-gray-900 dark:text-gray-50">{{ job.title }}</TableCell>
          <TableCell class="text-gray-800 dark:text-gray-200">{{ job.department }}</TableCell>
          <TableCell>
            <Badge :class="cn('capitalize shadow-sm', getStatusBadgeClass(job.status))">
              {{ job.status }}
            </Badge>
          </TableCell>
          <TableCell>
            <Badge :class="cn('capitalize shadow-sm', getApprovalStatusBadgeClass(job.approval_status))">
              {{ job.approval_status || 'pending' }}
            </Badge>
          </TableCell>
          <TableCell class="text-gray-800 dark:text-gray-200">
            <div class="flex items-center gap-2">
              <span>{{ job.applications_count || job.applicants || 0 }}</span>
              <Button 
                v-if="onViewApplications && (job.applications_count || job.applicants || 0) > 0"
                variant="ghost" 
                size="sm"
                @click="() => onViewApplications(job)" 
                class="text-blue-600 hover:text-blue-700 hover:bg-blue-50 text-xs"
                title="View Applications"
              >
                <Users class="h-3 w-3 mr-1" />
                View
              </Button>
            </div>
          </TableCell>
          <TableCell class="text-right">
            <Button variant="ghost" size="icon" @click="() => onEdit(job)" class="hover:bg-jumia-yellow/20" title="Edit Job">
              <Edit class="h-4 w-4 text-gray-600 hover:text-jumia-yellow" />
            </Button>
            <Button variant="ghost" size="icon" @click="() => onToggleStatus(job.id, job.status)" class="hover:bg-gray-100 dark:hover:bg-gray-700" :title="job.status === 'open' ? 'Close Job' : 'Open Job'">
              <XCircle v-if="job.status === 'open'" class="h-4 w-4 text-jumia-red" />
              <CheckCircle v-else class="h-4 w-4 text-green-500" />
            </Button>
            <Button variant="ghost" size="icon" @click="() => onDelete(job.id)" class="hover:bg-jumia-red/20" title="Delete Job">
              <Trash2 class="h-4 w-4 text-jumia-red" />
            </Button>
          </TableCell>
        </TableRow>
      </TableBody>
    </Table>
  </div>
</template>

