<script setup lang="ts">
import { useId } from 'vue'

defineProps<{
  title: string
  description?: string
}>()

const headingId = useId()
</script>

<template>
  <section class="detail-card" :aria-labelledby="headingId">
    <header class="detail-card_head">
      <div>
        <h2 :id="headingId" class="detail-card_title">{{ title }}</h2>
        <p v-if="description" class="detail-card_description">{{ description }}</p>
      </div>
      <slot name="action" />
    </header>
    <slot />
  </section>
</template>

<style scoped lang="scss">
.detail-card {
  display: flex;
  flex-direction: column;
  gap: spacing(4);
  min-width: 0;
  padding: spacing(4);
  background-color: $color-white;
  border: 0.0625rem solid $color-border;
  border-radius: $radius-md;

  @include respond-to('sm') {
    padding: spacing(5);
  }

  &_head {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: spacing(3);
  }

  &_title {
    font-size: 1.125rem;
    line-height: 1.3;
  }

  &_description {
    margin-top: spacing(1);
    color: $color-text-muted;
    @include text-style('small');
  }
}
</style>
