<script setup lang="ts">
import { Copy, ExternalLink } from '@lucide/vue'
import { VisuallyHidden } from 'reka-ui'
import { ref } from 'vue'
import BaseButton from '@/components/atoms/BaseButton.vue'
import BaseToast from '@/components/atoms/BaseToast.vue'
import { openStreetMapUrl, toDecimal, toDms } from '@/helpers/fireDetail'

const props = defineProps<{
  label: string
  coordinates: [number, number]
}>()

const copied = ref(false)
const failed = ref(false)

async function copy(): Promise<void> {
  try {
    await navigator.clipboard.writeText(toDecimal(props.coordinates))
    copied.value = true
  } catch {
    failed.value = true
  }
}
</script>

<template>
  <div class="coordinates">
    <p class="coordinates_label">{{ label }}</p>
    <p class="coordinates_decimal">{{ toDecimal(coordinates) }}</p>
    <p class="coordinates_dms">{{ toDms(coordinates) }}</p>
    <div class="coordinates_actions">
      <BaseButton variant="secondary" size="sm" @click="copy">
        <Copy aria-hidden="true" />
        Kopieer
      </BaseButton>
      <a
        class="coordinates_link"
        :href="openStreetMapUrl(coordinates)"
        target="_blank"
        rel="noopener noreferrer"
      >
        <ExternalLink aria-hidden="true" />
        OpenStreetMap
        <VisuallyHidden>(opent in een nieuw venster)</VisuallyHidden>
      </a>
    </div>

    <BaseToast
      v-model:open="copied"
      :title="`${label} gekopieerd`"
      :text="toDecimal(coordinates)"
    />
    <BaseToast
      v-model:open="failed"
      error
      title="Kopiëren lukte niet"
      text="Selecteer de coördinaten en kopieer ze zelf."
    />
  </div>
</template>

<style scoped lang="scss">
.coordinates {
  display: flex;
  flex-direction: column;
  gap: spacing(1);
  padding: spacing(3) spacing(4);
  background-color: $color-surface;
  border: 0.0625rem solid $color-border;
  border-radius: $radius-md;

  &_label {
    color: $color-text-muted;
    font-weight: $font-weight-bold;
    font-size: 0.75rem;
  }

  &_decimal {
    font-family: ui-monospace, 'SFMono-Regular', Consolas, monospace;
    font-size: 1rem;
    font-weight: $font-weight-bold;
    overflow-wrap: anywhere;
  }

  &_dms {
    color: $color-text-muted;
    font-family: ui-monospace, 'SFMono-Regular', Consolas, monospace;
    font-size: 0.75rem;
  }

  &_actions {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: spacing(2) spacing(4);
    margin-top: spacing(2);

    svg {
      width: 1rem;
      height: 1rem;
    }
  }

  &_link {
    display: inline-flex;
    align-items: center;
    gap: spacing(2);
    min-height: 2.75rem;
    color: $color-primary-dark;
    @include text-style('small');
    font-weight: $font-weight-bold;
  }
}
</style>
