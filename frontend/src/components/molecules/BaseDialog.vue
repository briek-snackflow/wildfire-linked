<script setup lang="ts">
import { X } from '@lucide/vue'
import {
  DialogClose,
  DialogContent,
  DialogDescription,
  DialogOverlay,
  DialogPortal,
  DialogRoot,
  DialogTitle,
} from 'reka-ui'
import BaseIconButton from '@/components/atoms/BaseIconButton.vue'
import { useInertApp } from '@/composables/useInertApp'
import { vDropEmptyAttrs } from '@/directives/dropEmptyAttrs'

const open = defineModel<boolean>('open', { required: true })

const props = defineProps<{
  title: string
  description?: string
  narrow?: boolean
}>()

useInertApp(open)

function focusAutofocusField(event: Event): void {
  const field = (event.target as HTMLElement | null)?.querySelector<HTMLElement>('[autofocus]')

  if (field) {
    event.preventDefault()
    field.focus()
  }
}
</script>

<template>
  <DialogRoot v-model:open="open">
    <DialogPortal>
      <DialogOverlay class="dialog_overlay" />
      <DialogContent
        v-drop-empty-attrs="['id']"
        class="dialog"
        :class="{ 'dialog--narrow': narrow }"
        v-bind="props.description ? {} : { 'aria-describedby': undefined }"
        @open-auto-focus="focusAutofocusField"
      >
        <header class="dialog_head">
          <div>
            <DialogTitle class="dialog_title">{{ title }}</DialogTitle>
            <DialogDescription v-if="description" class="dialog_description">
              {{ description }}
            </DialogDescription>
          </div>
          <DialogClose as-child>
            <BaseIconButton class="dialog_close" label="Sluiten" tooltip-side="bottom">
              <X aria-hidden="true" />
            </BaseIconButton>
          </DialogClose>
        </header>

        <div class="dialog_body">
          <slot />
        </div>

        <footer v-if="$slots.footer" class="dialog_footer">
          <slot name="footer" />
        </footer>
      </DialogContent>
    </DialogPortal>
  </DialogRoot>
</template>

<style scoped lang="scss">
.dialog {
  position: fixed;
  top: 50%;
  left: 50%;
  z-index: $z-modal;
  display: flex;
  flex-direction: column;
  width: min(40rem, calc(100vw - #{spacing(6)}));
  max-height: calc(100dvh - #{spacing(6)});
  background-color: $color-white;
  border-radius: $radius-md;
  box-shadow: $shadow-lg;
  transform: translate(-50%, -50%);

  &:focus {
    outline: none;
  }

  &--narrow {
    width: min(26rem, calc(100vw - #{spacing(6)}));
  }

  &_overlay {
    position: fixed;
    inset: 0;
    z-index: $z-modal;
    background-color: rgb(31 27 22 / 50%);
  }

  &_head {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: spacing(4);
    padding: spacing(4) spacing(4) spacing(3) spacing(6);
    border-bottom: 0.0625rem solid $color-border;
  }

  &_title {
    @include text-style('h3');
    font-weight: $font-weight-bold;
  }

  &_description {
    margin-top: spacing(1);
    color: $color-text-muted;
    @include text-style('small');
  }

  &_close {
    border-color: transparent;
  }

  &_body {
    padding: spacing(4) spacing(6) spacing(6);
    overflow-y: auto;
  }

  &_footer {
    display: flex;
    justify-content: flex-end;
    padding: spacing(3) spacing(6);
    border-top: 0.0625rem solid $color-border;
  }
}
</style>
