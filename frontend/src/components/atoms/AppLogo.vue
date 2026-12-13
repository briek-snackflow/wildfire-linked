<script setup lang="ts">
// Het logo van Wildfire Cases Linked: een vlam met drie verbonden bolletjes (een kleine graaf, zoals
// de linked data achter elke brand), en de naam als gewone tekst. Tekst blijft scherp op elk scherm
// en een schermlezer leest ze gewoon voor.
</script>

<template>
  <span class="logo">
    <svg class="logo_mark" viewBox="0 0 48 48" aria-hidden="true" focusable="false">
      <path
        class="logo_flame"
        d="M20 3c1.5 6.5 9 10.5 9 20.5a10.5 10.5 0 0 1-21 0c0-5.2 2.8-8.6 4.9-11.2.6 4 2.6 6.4 4.8 6.9-.9-6.2.6-11.5 2.3-16.2Z"
      />
      <path
        class="logo_flame-core"
        d="M18.6 21.5c2.6 3 5.4 4.6 5.4 8.5a5.5 5.5 0 0 1-11 0c0-3.1 2.3-5 3.6-6.3.4 1.8 1.3 2.9 2.4 3.2-.6-2-.6-3.6-.4-5.4Z"
      />
      <path class="logo_edge" d="M31 33.5 40.5 27M31 33.5l9.5 7.5" />
      <circle class="logo_node" cx="31" cy="33.5" r="3.5" />
      <circle class="logo_node" cx="41" cy="26.5" r="3.5" />
      <circle class="logo_node" cx="41" cy="41" r="3.5" />
    </svg>
    <span class="logo_name">
      <!-- De spatie ertussen: anders leest een schermlezer "CasesLinked". -->
      <span class="logo_main">Wildfire Cases</span>{{ ' ' }}<span class="logo_sub">Linked</span>
    </span>
  </span>
</template>

<style scoped lang="scss">
.logo {
  display: inline-flex;
  gap: spacing(2);
  align-items: center;
  color: $color-text;

  &_mark {
    flex-shrink: 0;
    width: 2.5rem;
    height: 2.5rem;

    @include respond-to('md') {
      width: 3rem;
      height: 3rem;
    }
  }

  &_flame {
    fill: $color-primary;
  }

  &_flame-core {
    fill: $color-primary-light;
  }

  &_edge {
    fill: none;
    stroke: $color-secondary;
    stroke-width: 2.25;
    stroke-linecap: round;
  }

  &_node {
    fill: $color-secondary;
    stroke: $color-white;
    stroke-width: 1.5;
  }

  &_name {
    display: flex;
    flex-direction: column;
    line-height: 1.05;
  }

  &_main {
    font-size: 1.0625rem;
    font-weight: 800;
    letter-spacing: -0.01em;

    @include respond-to('md') {
      font-size: 1.25rem;
    }
  }

  &_sub {
    color: $color-primary-dark;
    font-size: 0.8125rem;
    font-weight: 700;
    letter-spacing: 0.12em;
    text-transform: uppercase;

    @include respond-to('md') {
      font-size: 0.9375rem;
    }
  }
}
</style>
