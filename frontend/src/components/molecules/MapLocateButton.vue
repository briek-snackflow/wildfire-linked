<script setup lang="ts">
import { Locate, LocateFixed, X } from '@lucide/vue'
import {
  Toggle,
  ToastClose,
  ToastDescription,
  ToastRoot,
  ToastTitle,
  VisuallyHidden,
} from 'reka-ui'
import { computed } from 'vue'
import BaseIconButton from '@/components/atoms/BaseIconButton.vue'
import type { LocationStatus } from '@/types/map'

const props = defineProps<{
  status: LocationStatus
  error: string | null
}>()

const emit = defineEmits<{
  toggle: []
  dismiss: []
}>()

const active = computed(() => props.status === 'active')
const failed = computed({
  get: () => props.status === 'error',
  set: (open: boolean) => {
    if (!open) emit('dismiss')
  },
})
</script>

<template>
  <div class="locate">
    <Toggle as-child :model-value="active" @update:model-value="emit('toggle')">
      <BaseIconButton class="locate_button" label="Mijn locatie" :aria-busy="status === 'locating'">
        <LocateFixed v-if="active" aria-hidden="true" />
        <Locate v-else aria-hidden="true" />
      </BaseIconButton>
    </Toggle>

    <div class="locate_status" aria-live="polite">
      <p v-if="status === 'locating'" class="locate_note">Locatie bepalen…</p>
      <VisuallyHidden v-else-if="active" as="p">
        Je locatie staat als blauw punt op de kaart.
      </VisuallyHidden>
    </div>

    <ToastRoot v-model:open="failed" class="toast toast--error" :duration="8000">
      <ToastTitle class="toast_title">Mijn locatie</ToastTitle>
      <ToastDescription class="toast_text">{{ error }}</ToastDescription>
      <ToastClose class="toast_close" aria-label="Melding sluiten">
        <X aria-hidden="true" />
      </ToastClose>
    </ToastRoot>
  </div>
</template>

<style scoped lang="scss">
.locate {
  position: relative;

  &_button {
    box-shadow: $shadow-md;
  }

  &_status {
    position: absolute;
    top: 0;
    right: calc(100% + #{spacing(2)});
    z-index: $z-map-menu;
    width: max-content;
    max-width: min(18rem, calc(100vw - #{spacing(20)}));

    @include short-screen {
      position: fixed;
      top: spacing(3);
      right: auto;
      left: spacing(3);
    }
  }

  &_note {
    @include floating-panel;
    display: flex;
    align-items: flex-start;
    gap: spacing(2);
    padding: spacing(2) spacing(3);
    @include text-style('small');
  }
}
</style>
