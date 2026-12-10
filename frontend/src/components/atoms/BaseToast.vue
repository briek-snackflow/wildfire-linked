<script setup lang="ts">
import { X } from '@lucide/vue'
import { ToastClose, ToastDescription, ToastRoot, ToastTitle } from 'reka-ui'

const open = defineModel<boolean>('open', { required: true })

withDefaults(
  defineProps<{
    title: string
    text?: string
    error?: boolean
    duration?: number
  }>(),
  {
    text: undefined,
    error: false,
    duration: 5000,
  },
)
</script>

<template>
  <ToastRoot
    v-model:open="open"
    class="toast"
    :class="{ 'toast--error': error }"
    :duration="duration"
  >
    <ToastTitle class="toast_title">{{ title }}</ToastTitle>
    <ToastDescription v-if="text" class="toast_text">{{ text }}</ToastDescription>
    <ToastClose class="toast_close" aria-label="Melding sluiten">
      <X aria-hidden="true" />
    </ToastClose>
  </ToastRoot>
</template>
