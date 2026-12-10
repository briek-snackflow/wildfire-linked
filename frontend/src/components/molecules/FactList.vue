<script setup lang="ts">
defineProps<{
  items: [string, string][]
}>()
</script>

<template>
  <dl class="facts">
    <div v-for="[term, value] in items" :key="term" class="facts_row">
      <dt>{{ term }}</dt>
      <dd>{{ value }}</dd>
    </div>
  </dl>
</template>

<style scoped lang="scss">
.facts {
  margin: 0;

  &_row {
    display: grid;
    grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
    gap: spacing(3);
    padding-block: spacing(2);
    @include text-style('small');

    & + & {
      border-top: 0.0625rem solid $color-border;
    }

    @include respond-to('sm') {
      grid-template-columns: minmax(0, 2fr) minmax(0, 3fr);
    }

    dt {
      color: $color-text-muted;
      overflow-wrap: anywhere;
    }

    dd {
      margin: 0;
      font-weight: $font-weight-bold;
      white-space: pre-line;
      overflow-wrap: anywhere;
    }
  }
}
</style>
