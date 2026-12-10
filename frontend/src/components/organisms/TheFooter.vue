<script setup lang="ts">
const year = new Date().getFullYear()
</script>

<template>
  <footer class="footer">
    <div class="container footer_inner">
      <p>&copy; {{ year }} Wildfire Cases Linked, met fictieve data</p>
      <RouterLink to="/feeds">RSS-feeds</RouterLink>
    </div>
  </footer>
</template>

<style scoped lang="scss">
.footer {
  margin-top: auto;
  color: $color-text-muted;
  background-color: $color-surface;
  border-top: 0.0625rem solid $color-border;

  &_inner {
    display: flex;
    flex-direction: column;
    gap: spacing(1);
    padding-block: spacing(6);
    @include text-style('small');

    @include respond-to('md') {
      flex-direction: row;
      justify-content: space-between;
    }
  }
}
</style>
