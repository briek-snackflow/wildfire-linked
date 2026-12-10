<script setup lang="ts">
import { VisuallyHidden } from 'reka-ui'
import { computed } from 'vue'
import { STATUS_OPTIONS } from '@/constants/filters'
import { FLAME_COLORS, flameDataUri } from '@/helpers/map/flame'
import type { FireStatus } from '@/types/filters'

const props = defineProps<{
  status: FireStatus
}>()

const label = computed(
  () => STATUS_OPTIONS.find((option) => option.value === props.status)?.label ?? props.status,
)

const style = computed(() => {
  const colors = FLAME_COLORS[props.status]

  return {
    '--badge-background': colors.core,
    '--badge-border': colors.fill,
    '--badge-text': colors.stroke,
  }
})
</script>

<template>
  <span class="status-badge" :style="style">
    <img :src="flameDataUri(status)" alt="" />
    <VisuallyHidden>Status: </VisuallyHidden>{{ label }}
  </span>
</template>

<style scoped lang="scss">
.status-badge {
  display: inline-flex;
  align-items: center;
  gap: spacing(2);
  padding: spacing(1) spacing(3);
  color: var(--badge-text);
  background-color: var(--badge-background);
  border: 0.0625rem solid var(--badge-border);
  border-radius: $radius-md;
  @include text-style('small');
  font-weight: $font-weight-bold;

  img {
    width: 0.75rem;
    height: auto;
  }
}
</style>
