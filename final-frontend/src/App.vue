<script setup>
import { computed } from 'vue';
import { RouterView, useRoute } from 'vue-router';

const route = useRoute();
const pageTitle = computed(
  () => route.meta?.screenTitle || 'No2 Quản lý giảng đường'
);
</script>

<template>
  <header id="bar">
    <h2>{{ pageTitle }}</h2>
  </header>
  <main id="stage">
    <RouterView />
  </main>
</template>
