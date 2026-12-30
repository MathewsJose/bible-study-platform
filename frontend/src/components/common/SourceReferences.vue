<template>
  <section
    v-if="normalizedReferences.length"
    class="rounded-xl border border-[var(--stroke)] bg-slate-50/80 px-3.5 py-3 dark:bg-slate-900/60"
    aria-label="Sources"
  >
    <p class="text-[10px] font-semibold uppercase tracking-[0.18em] text-[var(--accent)]" title="Sources">
      <svg
        role="img"
        aria-label="Sources"
        xmlns="http://www.w3.org/2000/svg"
        viewBox="0 0 20 20"
        fill="none"
        class="h-4 w-4"
      >
        <path d="M10 5.25C8.55 4.12 6.35 3.75 3 4.25v11c3.35-.5 5.55-.13 7 1 1.45-1.13 3.65-1.5 7-1v-11c-3.35-.5-5.55-.13-7 1Z" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
        <path d="M10 5.5v10.5M5.5 7.25c1.2-.08 2.2.02 3 .3M5.5 10c1.2-.08 2.2.02 3 .3M14.5 7.25c-1.2-.08-2.2.02-3 .3M14.5 10c-1.2-.08-2.2.02-3 .3" stroke="currentColor" stroke-width="1.25" stroke-linecap="round" />
      </svg>
    </p>
    <ul class="mt-2 space-y-1.5">
      <li v-for="(source, index) in normalizedReferences" :key="`${source.reference}-${index}`" class="text-xs leading-5 text-slate-600 dark:text-slate-300">
        <a
          v-if="source.sourceUrl"
          :href="source.sourceUrl"
          target="_blank"
          rel="noopener noreferrer"
          class="font-medium text-slate-700 underline decoration-slate-300 underline-offset-2 hover:text-[var(--accent)] dark:text-slate-200"
        >{{ source.sourceName }}</a>
        <span v-else class="font-medium text-slate-700 dark:text-slate-200">{{ source.sourceName }}</span>
        <span aria-hidden="true"> · </span>
        <span>{{ source.reference }}</span>
        <template v-if="source.licenseUrl">
          <span aria-hidden="true"> · </span>
          <a :href="source.licenseUrl" target="_blank" rel="noopener noreferrer" class="underline decoration-slate-300 underline-offset-2 hover:text-[var(--accent)]">CC BY-SA 4.0</a>
        </template>
        <figure v-if="source.imageUrl" class="mt-2 overflow-hidden rounded-lg border border-[var(--stroke)] bg-white dark:bg-slate-800">
          <img
            :src="source.imageUrl"
            :alt="source.imageAlt"
            loading="lazy"
            class="max-h-44 w-full object-cover"
          >
          <figcaption class="px-2.5 py-2 text-[11px] leading-4 text-slate-500 dark:text-slate-400">
            {{ source.imageCaption }}
            <span class="block mt-1">
              <a :href="source.imageSourceUrl" target="_blank" rel="noopener noreferrer" class="underline underline-offset-2">Photo credit: {{ source.imageCredit }}</a>
              <span aria-hidden="true"> · </span>
              <a :href="source.imageLicenseUrl" target="_blank" rel="noopener noreferrer" class="underline underline-offset-2">{{ source.imageLicenseLabel }}</a>
            </span>
          </figcaption>
        </figure>
        <details v-if="source.videoEmbedUrl" class="mt-2 overflow-hidden rounded-lg border border-[var(--stroke)] bg-white dark:bg-slate-800">
          <summary class="cursor-pointer px-2.5 py-2 text-[11px] font-medium text-slate-700 hover:text-[var(--accent)] dark:text-slate-200">
            Watch: {{ source.videoTitle }}
          </summary>
          <div class="aspect-video w-full bg-slate-950">
            <iframe
              :src="source.videoEmbedUrl"
              :title="source.videoTitle"
              loading="lazy"
              referrerpolicy="strict-origin-when-cross-origin"
              allow="encrypted-media; picture-in-picture; fullscreen"
              allowfullscreen
              class="h-full w-full"
            />
          </div>
          <p v-if="source.videoNote" class="px-2.5 py-2 text-[11px] leading-4 text-slate-500 dark:text-slate-400">
            {{ source.videoNote }}
            <a :href="source.videoPageUrl" target="_blank" rel="noopener noreferrer" class="ml-1 underline underline-offset-2">Open on YouTube</a>
          </p>
        </details>
      </li>
    </ul>
  </section>
</template>

<script setup>
import { computed } from 'vue';

const props = defineProps({
  references: { type: Array, default: () => [] },
});

const normalizedReferences = computed(() => props.references
  .map((entry) => typeof entry === 'string'
    ? { reference: entry, sourceName: /^CCC\s/i.test(entry) ? 'Catechism of the Catholic Church' : 'Bible' }
    : {
        reference: entry?.reference || '',
        sourceName: entry?.source_name || entry?.sourceName || (/^CCC\s/i.test(entry?.reference || '')
          ? 'Catechism of the Catholic Church'
          : 'Bible'),
        sourceUrl: /^https:\/\//i.test(entry?.source_url || entry?.sourceUrl || entry?.metadata?.source_url || '')
          ? (entry.source_url || entry.sourceUrl || entry.metadata.source_url)
          : '',
        licenseUrl: /^https:\/\//i.test(entry?.license_url || entry?.metadata?.license_url || '')
          ? (entry.license_url || entry.metadata.license_url)
          : '',
        imageUrl: /^https:\/\//i.test(entry?.image_url || '') ? entry.image_url : '',
        imageAlt: entry?.image_alt || '',
        imageCaption: entry?.image_caption || '',
        imageCredit: entry?.image_credit || '',
        imageSourceUrl: /^https:\/\//i.test(entry?.image_source_url || '') ? entry.image_source_url : '',
        imageLicenseUrl: /^https:\/\//i.test(entry?.image_license_url || '') ? entry.image_license_url : '',
        imageLicenseLabel: entry?.image_license_label || 'CC BY-SA 4.0',
        videoTitle: entry?.video_title || '',
        videoEmbedUrl: /^https:\/\/www\.youtube-nocookie\.com\/embed\/[\w-]+(?:\?[^\s]*)?$/i.test(entry?.video_embed_url || '') ? entry.video_embed_url : '',
        videoPageUrl: /^https:\/\//i.test(entry?.video_page_url || '') ? entry.video_page_url : '',
        videoNote: entry?.video_note || '',
      })
  .filter((entry) => entry.reference));
</script>
