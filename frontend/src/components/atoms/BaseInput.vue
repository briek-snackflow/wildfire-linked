<script setup lang="ts">
const model = defineModel<string>({ default: '' })

withDefaults(
  defineProps<{
    type?: 'text' | 'search' | 'email' | 'password' | 'number' | 'date'
    invalid?: boolean
  }>(),
  {
    type: 'text',
    invalid: false,
  },
)
</script>

<template>
  <input
    v-model="model"
    :type="type"
    :aria-invalid="invalid || undefined"
    class="input"
    :class="{ 'input--invalid': invalid }"
  />
</template>

<style scoped lang="scss">
.input {
  width: 100%;
  padding: spacing(2) spacing(3);
  background-color: $color-white;
  border: 0.0625rem solid $color-border-strong;
  border-radius: $radius-md;
  transition: border-color $transition-fast;

  &::placeholder {
    color: $color-text-muted;
  }

  &:hover {
    border-color: $color-text;
  }

  &--invalid {
    border-color: $color-danger;
  }
}
</style>
