<script setup lang="ts">
import { Check, ChevronDown, Languages } from '@lucide/vue'
import { storeToRefs } from 'pinia'
import {
  DropdownMenuContent,
  DropdownMenuItemIndicator,
  DropdownMenuPortal,
  DropdownMenuRadioGroup,
  DropdownMenuRadioItem,
  DropdownMenuRoot,
  DropdownMenuTrigger,
  VisuallyHidden,
} from 'reka-ui'
import { LOCALES } from '@/constants/locales'
import { useLocaleStore } from '@/stores/locale'
import type { Locale } from '@/types/locale'

const localeStore = useLocaleStore()
const { locale } = storeToRefs(localeStore)
</script>

<template>
  <DropdownMenuRoot :modal="false">
    <DropdownMenuTrigger class="language_toggle" title="Taal kiezen">
      <Languages aria-hidden="true" />
      <span>{{ locale.toUpperCase() }}</span>
      <VisuallyHidden>, taal kiezen</VisuallyHidden>
      <ChevronDown class="language_chevron" aria-hidden="true" />
    </DropdownMenuTrigger>

    <DropdownMenuPortal>
      <DropdownMenuContent
        class="language_menu"
        align="end"
        :side-offset="4"
        :collision-padding="12"
      >
        <DropdownMenuRadioGroup
          :model-value="locale"
          @update:model-value="localeStore.setLocale($event as Locale)"
        >
          <DropdownMenuRadioItem
            v-for="option in LOCALES"
            :key="option.value"
            :value="option.value"
            :lang="option.value"
            class="language_item"
          >
            <span class="language_code" aria-hidden="true">{{ option.value.toUpperCase() }}</span>
            {{ option.label }}
            <DropdownMenuItemIndicator class="language_check">
              <Check aria-hidden="true" />
            </DropdownMenuItemIndicator>
          </DropdownMenuRadioItem>
        </DropdownMenuRadioGroup>
      </DropdownMenuContent>
    </DropdownMenuPortal>
  </DropdownMenuRoot>
</template>

<style scoped lang="scss">
.language {
  &_toggle {
    @include floating-panel;
    display: flex;
    align-items: center;
    gap: spacing(1);
    height: $control-size;
    padding-inline: spacing(2);
    color: $color-text;
    font-weight: $font-weight-medium;
    @include text-style('small');
    transition: border-color $transition-fast;

    &:hover,
    &[data-state='open'] {
      border-color: $color-primary;
    }

    svg {
      width: 1.125rem;
      height: 1.125rem;
    }
  }

  &_chevron {
    color: $color-text-muted;
    transition: transform $transition-fast;

    .language_toggle[data-state='open'] & {
      transform: rotate(180deg);
    }
  }

  &_item {
    display: flex;
    align-items: center;
    gap: spacing(2);
    width: 100%;
    padding: spacing(2);
    color: $color-text;
    border-radius: $radius-sm;
    cursor: pointer;
    outline: none;
    @include text-style('small');

    &[data-highlighted] {
      background-color: $color-surface;
    }

    &[data-state='checked'] {
      font-weight: $font-weight-bold;
    }
  }

  &_code {
    width: 2.5ch;
    color: $color-text-muted;
    font-size: 0.75rem;
    font-weight: $font-weight-bold;
  }

  &_check {
    display: flex;
    margin-left: auto;
    color: $color-primary-dark;

    svg {
      width: 1.125rem;
      height: 1.125rem;
    }
  }
}
</style>

<style lang="scss">
.language_menu {
  @include floating-panel;
  z-index: $z-popover;
  min-width: 11.875rem;
  max-height: var(--reka-dropdown-menu-content-available-height);
  overflow-y: auto;
  padding: spacing(1);
}
</style>
