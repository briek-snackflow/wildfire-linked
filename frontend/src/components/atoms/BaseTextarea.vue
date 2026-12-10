<script setup lang="ts">
import { injectFieldRootContext } from 'reka-ui'

const model = defineModel<string>({ required: true })

withDefaults(
  defineProps<{
    rows?: number
    maxlength?: number
  }>(),
  {
    rows: 4,
    maxlength: undefined,
  },
)

const field = injectFieldRootContext(null)
</script>

<template>
  <textarea
    :id="field?.fieldId.value"
    v-model="model"
    class="textarea"
    :rows="rows"
    :maxlength="maxlength"
  ></textarea>
</template>

<style scoped lang="scss">
.textarea {
  width: 100%;
  min-height: 6rem;
  padding: spacing(2) spacing(3);
  color: $color-text;
  font: inherit;
  background-color: $color-white;
  border: 0.0625rem solid $color-border-strong;
  border-radius: $radius-md;
  resize: vertical;
  @include text-style('small');

  &:hover {
    border-color: $color-text;
  }

  &:focus-visible {
    @include focus-ring;
  }
}
</style>
