<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { Plus, Route } from 'lucide-vue-next';

defineProps({ paths: Array });
</script>

<template>
    <Head title="Parcours" />
    <AdminLayout title="Parcours" breadcrumb="Formation">
        <template #actions>
            <Link href="/admin/parcours/create" class="btn-primary"><Plus class="size-4" aria-hidden="true" /> Nouveau parcours</Link>
        </template>
        <p class="-mt-2 text-[15px] text-muted">Un parcours enchaîne des cours, TD et TP pour un objectif : un métier, une licence, un examen. Il est proposé aux élèves dont l’objectif correspond.</p>
        <p v-if="!paths.length" class="card flex items-center gap-3 p-8 text-muted"><Route class="size-6" aria-hidden="true" /> Aucun parcours pour l’instant.</p>
        <div class="grid grid-cols-[repeat(auto-fill,minmax(300px,1fr))] gap-4">
            <Link v-for="p in paths" :key="p.slug" :href="`/admin/parcours/${p.slug}/edit`" class="card card-hover flex flex-col gap-3 !rounded-[18px] p-5 text-ink">
                <div class="flex items-center gap-3">
                    <span class="size-10 shrink-0 rounded-xl" :style="{ background: p.color }" aria-hidden="true" />
                    <b class="flex-1 text-[16px] font-bold">{{ p.title }}</b>
                    <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold" :class="p.status === 'published' ? 'bg-brand-50 text-brand-700' : 'bg-sand-200 text-muted'">{{ p.status === 'published' ? 'Publié' : 'Brouillon' }}</span>
                </div>
                <p class="text-sm text-muted">{{ p.summary }}</p>
                <p class="mt-auto text-sm text-muted">{{ p.goal_type }}<template v-if="p.level"> · {{ p.level }}</template> · {{ p.steps }} étape{{ p.steps > 1 ? 's' : '' }} · {{ p.followers }} élève{{ p.followers > 1 ? 's' : '' }}</p>
            </Link>
        </div>
    </AdminLayout>
</template>
