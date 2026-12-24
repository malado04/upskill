<script setup>
import { router } from '@inertiajs/vue3';
import { FileText, Trash2 } from 'lucide-vue-next';

defineProps({ files: { type: Array, default: () => [] }, removable: Boolean });
const remove = (f) => router.delete(route('submissions.file.destroy', f.id), { preserveScroll: true });
</script>

<template>
    <div v-if="files.length" class="flex flex-wrap gap-2.5">
        <div v-for="(f, i) in files" :key="f.id" class="relative">
            <a :href="f.url" target="_blank" rel="noopener" class="block overflow-hidden rounded-xl border border-sand-300 bg-white hover:border-brand-500" :aria-label="`Ouvrir ${f.name}`">
                <img v-if="f.image" :src="f.url" :alt="`Page ${i + 1} : ${f.name}`" class="size-28 object-cover" loading="lazy" />
                <span v-else class="flex size-28 flex-col items-center justify-center gap-1.5 p-2 text-center">
                    <FileText class="size-8 text-brand-600" aria-hidden="true" />
                    <span class="line-clamp-2 text-xs font-semibold break-all">{{ f.name }}</span>
                    <span class="text-[11px] text-muted">{{ f.size }}</span>
                </span>
            </a>
            <span class="absolute top-1.5 left-1.5 rounded-md bg-black/60 px-1.5 text-[11px] font-bold text-white">{{ i + 1 }}</span>
            <button v-if="removable" type="button" class="absolute top-1 right-1 flex size-8 items-center justify-center rounded-lg bg-white/90 text-[#B3261E] shadow" :aria-label="`Retirer ${f.name}`" @click="remove(f)"><Trash2 class="size-4" /></button>
        </div>
    </div>
</template>
