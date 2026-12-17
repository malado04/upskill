<script setup>
import { usePage } from '@inertiajs/vue3';
import { CircleAlert, CircleCheck, X } from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';

const page = usePage();
const hidden = ref(false);
const flash = computed(() => page.props.flash ?? {});

watch(flash, () => (hidden.value = false));
</script>

<template>
    <div v-if="!hidden && (flash.success || flash.error)" class="fixed right-4 bottom-4 z-50 max-w-sm" role="status">
        <div
            class="flex items-start gap-3 rounded-2xl border bg-white p-4 shadow-[var(--shadow-card)]"
            :class="flash.error ? 'border-[#F2C1B6]' : 'border-brand-100'"
        >
            <CircleAlert v-if="flash.error" class="mt-0.5 size-5 shrink-0 text-[#B3261E]" aria-hidden="true" />
            <CircleCheck v-else class="mt-0.5 size-5 shrink-0 text-brand-600" aria-hidden="true" />
            <p class="flex-1 text-[15px]">{{ flash.error || flash.success }}</p>
            <button type="button" class="-m-2 p-2 text-muted hover:text-ink" aria-label="Fermer" @click="hidden = true">
                <X class="size-4" aria-hidden="true" />
            </button>
        </div>
    </div>
</template>
