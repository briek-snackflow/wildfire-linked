<script setup lang="ts">
import BaseButton from '@/components/atoms/BaseButton.vue'
import ExtinguishedFlame from '@/components/atoms/ExtinguishedFlame.vue'
</script>

<template>
  <section class="container page not-found">
    <ExtinguishedFlame class="not-found_flame" />
    <h1>Pagina niet gevonden</h1>
    <p class="page_intro">Deze pagina is uitgedoofd. De pagina die je zoekt bestaat niet (meer).</p>
    <BaseButton to="/" class="not-found_button">Terug naar de kaart</BaseButton>
  </section>
</template>

<style scoped lang="scss">
.not-found {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: spacing(2);
  text-align: center;

  &_flame {
    margin-block: spacing(4);
  }

  &_button {
    margin-top: spacing(6);
  }
}
</style>
