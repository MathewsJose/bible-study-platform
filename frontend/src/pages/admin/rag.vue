<template>
  <main class="min-h-screen bg-stone-50 px-5 py-10 text-stone-900 dark:bg-stone-950 dark:text-stone-100">
    <section class="mx-auto max-w-5xl space-y-8">
      <header>
        <p class="text-sm font-semibold uppercase tracking-widest text-amber-700 dark:text-amber-400">Administration</p>
        <h1 class="mt-2 text-3xl font-bold">RAG inspector</h1>
        <p class="mt-2 text-stone-600 dark:text-stone-400">Read-only overview of the Knowledge Service index and recorded runs.</p>
      </header>

      <form class="flex flex-col gap-3 rounded-xl border border-stone-200 bg-white p-5 shadow-sm dark:border-stone-800 dark:bg-stone-900 sm:flex-row" @submit.prevent="loadOverview">
        <label class="sr-only" for="admin-token">Admin bearer token</label>
        <input id="admin-token" v-model="token" type="password" autocomplete="current-password" placeholder="RAG admin bearer token" class="min-w-0 flex-1 rounded-lg border border-stone-300 bg-transparent px-4 py-3 dark:border-stone-700" required />
        <button type="submit" :disabled="loading" class="rounded-lg bg-amber-700 px-5 py-3 font-semibold text-white disabled:opacity-60">{{ loading ? 'Loading…' : 'Load overview' }}</button>
      </form>

      <p v-if="error" role="alert" class="rounded-lg border border-red-300 bg-red-50 p-4 text-red-800 dark:border-red-900 dark:bg-red-950 dark:text-red-200">{{ error }}</p>

      <section v-if="overview" aria-live="polite" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        <article v-for="card in cards" :key="card.label" class="rounded-xl border border-stone-200 bg-white p-5 shadow-sm dark:border-stone-800 dark:bg-stone-900">
          <h2 class="text-sm text-stone-600 dark:text-stone-400">{{ card.label }}</h2>
          <p class="mt-3 text-3xl font-bold">{{ card.value }}</p>
        </article>
        <article class="rounded-xl border border-stone-200 bg-white p-5 shadow-sm dark:border-stone-800 dark:bg-stone-900">
          <h2 class="text-sm text-stone-600 dark:text-stone-400">Embedding models</h2>
          <p class="mt-3">{{ overview.embeddings.models.join(', ') || 'None recorded' }}</p>
          <p class="mt-1 text-sm text-stone-500">Dimensions: {{ overview.embeddings.dimensions.join(', ') || 'Unknown' }}</p>
        </article>
        <article class="rounded-xl border border-stone-200 bg-white p-5 shadow-sm dark:border-stone-800 dark:bg-stone-900">
          <h2 class="text-sm text-stone-600 dark:text-stone-400">RAG run history</h2>
          <p class="mt-3 text-3xl font-bold">{{ overview.rag_runs.available ? overview.rag_runs.total : 'Not installed' }}</p>
        </article>
      </section>
      <p class="text-xs text-stone-500">The token stays in this page’s memory and is sent through the Nuxt server proxy. It is not saved in browser storage.</p>
    </section>
  </main>
</template>

<script setup>
import { computed, ref } from 'vue';

const token = ref('');
const overview = ref(null);
const error = ref('');
const loading = ref(false);

const cards = computed(() => overview.value ? [
  { label: 'Indexed documents', value: overview.value.documents.total },
  { label: 'Embeddings ready', value: overview.value.embeddings.ready },
  { label: 'Embeddings pending', value: overview.value.embeddings.pending },
  { label: 'Embedding failures', value: overview.value.embeddings.failed },
  { label: 'Recorded RAG runs', value: overview.value.rag_runs.total ?? 'Not installed' },
] : []);

async function loadOverview() {
  loading.value = true;
  error.value = '';
  try {
    const response = await $fetch('/api/admin/rag/overview', {
      headers: { Authorization: `Bearer ${token.value}` },
    });
    overview.value = response.data;
  } catch (requestError) {
    overview.value = null;
    error.value = requestError?.data?.statusMessage || requestError?.statusMessage || 'Unable to load the RAG overview.';
  } finally {
    loading.value = false;
  }
}
</script>
