<script setup lang="ts">
import { ToastProvider, ToastViewport } from 'reka-ui'
import { storeToRefs } from 'pinia'
import { computed, nextTick, onBeforeUnmount } from 'vue'
import { START_LOCATION, useRoute, useRouter } from 'vue-router'
import BaseToast from '@/components/atoms/BaseToast.vue'
import SkipLink from '@/components/atoms/SkipLink.vue'
import TheFooter from '@/components/organisms/TheFooter.vue'
import TheHeader from '@/components/organisms/TheHeader.vue'
import { focusPageHeading } from '@/helpers/focus'
import { useNoticeStore } from '@/stores/notice'

const { notice, open: noticeOpen } = storeToRefs(useNoticeStore())
const route = useRoute()
const fullscreen = computed(() => route.meta.fullscreen === true)

const stopWatchingRoute = useRouter().afterEach(async (to, from) => {
  if (from !== START_LOCATION && to.path !== from.path) {
    await nextTick()
    focusPageHeading()
  }
})

onBeforeUnmount(stopWatchingRoute)
</script>

<template>
  <ToastProvider label="Melding" swipe-direction="right">
    <SkipLink v-if="!fullscreen" target="main">Naar de inhoud</SkipLink>
    <TheHeader v-if="!fullscreen" />

    <main id="main" tabindex="-1">
      <RouterView />
    </main>

    <TheFooter v-if="!fullscreen" />
    <BaseToast
      v-if="notice"
      v-model:open="noticeOpen"
      :title="notice.title"
      :text="notice.text"
      :error="notice.error"
    />
    <ToastViewport class="toasts" label="Meldingen ({hotkey})" />
  </ToastProvider>
</template>
