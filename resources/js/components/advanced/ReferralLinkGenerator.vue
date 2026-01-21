<script setup>
import { ref } from 'vue'
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardDescription from "@/components/ui/card-description.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import Button from "@/components/ui/button.vue"
import Input from "@/components/ui/input.vue"
import Label from "@/components/ui/label.vue"
import { Copy } from 'lucide-vue-next'
import { toast } from "sonner"

defineProps({
  baseStoreUrl: {
    type: String,
    required: true
  }
})

const referralCode = ref("")
const generatedLink = ref("")

const handleGenerateLink = () => {
  if (!referralCode.value.trim()) {
    toast.error("Please enter a referral code.")
    return
  }
  const link = `${baseStoreUrl}?ref=${referralCode.value.trim()}`
  generatedLink.value = link
  toast.success("Referral link generated!")
}

const handleCopyLink = () => {
  if (generatedLink.value) {
    navigator.clipboard.writeText(generatedLink.value)
    toast.info("Referral link copied to clipboard!")
  }
}
</script>

<template>
  <Card class="shadow-lg">
    <CardHeader>
      <CardTitle class="text-gray-900 dark:text-gray-50">Generate Referral Links</CardTitle>
      <CardDescription>Create unique referral links for your partners or promotions.</CardDescription>
    </CardHeader>
    <CardContent class="grid gap-4">
      <div class="grid gap-2">
        <Label for="referral-code" class="text-gray-700 dark:text-gray-300">Referral Code</Label>
        <Input
          id="referral-code"
          v-model="referralCode"
          placeholder="e.g., FRIEND20, PARTNERXYZ"
        />
      </div>
      <Button @click="handleGenerateLink" class="bg-jumia-yellow hover:bg-jumia-yellow/80 text-black shadow-md w-fit">
        Generate Link
      </Button>
      <div v-if="generatedLink" class="grid gap-2 mt-4">
        <Label class="text-gray-700 dark:text-gray-300">Your Referral Link</Label>
        <div class="flex items-center space-x-2">
          <Input :value="generatedLink" readonly class="flex-1 bg-gray-100 dark:bg-gray-700" />
          <Button variant="outline" size="icon" @click="handleCopyLink">
            <Copy class="h-4 w-4" />
          </Button>
        </div>
        <p class="text-sm text-muted-foreground">Share this link to track referrals.</p>
      </div>
    </CardContent>
  </Card>
</template>


