<template>
  <div :class="isReaderPage ? 'reader-app-shell' : 'min-h-screen px-4 pb-8 pt-4 sm:px-6 lg:px-8'">
    <TopBar :wide="isReaderPage" />

    <main :class="isReaderPage ? 'mx-auto mt-3 w-full xl:flex xl:min-h-0 xl:flex-1 xl:flex-col' : 'mx-auto mt-3 w-full max-w-[1500px]'">
      <slot />
    </main>
  </div>
</template>

<script setup>
import { computed } from 'vue';
import { useRoute } from '#imports';
import TopBar from './TopBar.vue';

const route = useRoute();
const isReaderPage = computed(() => route.path === '/' || route.path === '/bible');
</script>
