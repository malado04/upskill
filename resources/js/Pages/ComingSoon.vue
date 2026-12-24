<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import LearnerLayout from '@/Layouts/LearnerLayout.vue';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { Hourglass } from 'lucide-vue-next';
import { computed } from 'vue';

const props = defineProps({
    layout: { type: String, default: 'public' },
    title: String,
    text: String,
    group: { type: String, default: null },
});

const component = computed(() => ({ admin: AdminLayout, learner: LearnerLayout, public: PublicLayout })[props.layout]);
const layoutProps = computed(() => (props.layout === 'admin' ? { title: props.title, breadcrumb: props.group } : {}));
</script>

<template>
    <Head :title="title" />
    <component :is="component" v-bind="layoutProps">
        <div :class="layout === 'public' ? 'mx-auto max-w-[1240px] px-6 py-20' : ''">
            <h1 v-if="layout !== 'admin'" class="mb-6 text-[28px] font-extrabold sm:text-3xl">{{ title }}</h1>
            <div class="card flex flex-col items-center gap-4 px-6 py-16 text-center">
                <span class="flex size-14 items-center justify-center rounded-2xl bg-amber-100 text-amber-700"><Hourglass class="size-7" aria-hidden="true" /></span>
                <p class="text-lg font-semibold">Bientôt disponible</p>
                <p class="max-w-md text-[15px] text-muted">{{ text }}</p>
                <Link v-if="layout !== 'admin'" href="/cours" class="btn-primary mt-2">Voir les cours</Link>
            </div>
        </div>
    </component>
</template>
