<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import LearnerLayout from '@/Layouts/LearnerLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { BookOpen, Bell, ClipboardList, Sparkles, Video, HandHelping } from 'lucide-vue-next';
import { computed } from 'vue';

const props = defineProps({ items: Array, layout: { type: String, default: 'learner' } });
const Layout = computed(() => (props.layout === 'admin' ? AdminLayout : LearnerLayout));
const icons = { travail: ClipboardList, lecon: BookOpen, cours: Sparkles, visio: Video, soutien: HandHelping };
</script>

<template>
    <Head title="Notifications" />
    <component :is="Layout">
        <div class="mx-auto flex w-full max-w-3xl flex-col gap-5">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h1 class="text-[28px] font-extrabold">Notifications</h1>
                    <p class="text-muted">Nouveaux travaux et leçons de vos classes, nouveaux cours dans vos domaines.</p>
                </div>
                <Link href="/espace/profil#alertes" class="text-sm font-semibold text-brand-600 hover:text-brand-700">Choisir mes alertes (e-mail, WhatsApp)</Link>
            </div>
            <section class="card flex flex-col !rounded-[18px]">
                <p v-if="!items.length" class="flex items-center gap-3 p-6 text-muted"><Bell class="size-5" aria-hidden="true" /> Aucune notification pour l’instant.</p>
                <component
                    :is="n.url ? Link : 'div'"
                    v-for="n in items"
                    :key="n.id"
                    :href="n.url ?? undefined"
                    class="flex items-start gap-3.5 border-b border-sand-200 px-5 py-4 last:border-b-0 hover:bg-sand-50"
                    :class="n.unread ? 'bg-brand-50/60' : ''"
                >
                    <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-600"><component :is="icons[n.type] ?? Bell" class="size-5" aria-hidden="true" /></span>
                    <span class="flex min-w-0 flex-1 flex-col gap-0.5">
                        <b class="font-semibold">{{ n.title }}</b>
                        <span class="text-[15px] text-muted">{{ n.body }}</span>
                        <span class="text-[13px] text-muted">{{ n.when }}</span>
                    </span>
                    <span v-if="n.unread" class="mt-2 size-2.5 shrink-0 rounded-full bg-[#D14B2B]" aria-label="Non lue" />
                </component>
            </section>
        </div>
    </component>
</template>
