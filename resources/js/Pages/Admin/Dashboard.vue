<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { Plus } from 'lucide-vue-next';
import { computed } from 'vue';

const props = defineProps({ period: Number, kpis: Array, weeks: Array, categories: Array, courses: Array });

const max = computed(() => Math.max(1, ...props.weeks.map((w) => Math.max(w.enrollments, w.completed))));
const height = (n) => `${Math.max(2, Math.round((n / max.value) * 100))}%`;
const changePeriod = (e) => router.get('/admin', { jours: e.target.value }, { preserveScroll: true });
</script>

<template>
    <Head title="Administration" />
    <AdminLayout title="Vue d’ensemble" breadcrumb="Tableau de bord">
        <template #actions>
            <label class="flex items-center gap-2 text-sm text-muted">
                Période
                <select :value="period" class="rounded-[10px] border border-sand-400 bg-white px-3 py-2.5 text-sm text-ink" @change="changePeriod">
                    <option :value="30">30 derniers jours</option>
                    <option :value="365">12 derniers mois</option>
                </select>
            </label>
            <Link href="/admin/cours/create" class="btn-primary"><Plus class="size-4" aria-hidden="true" /> Nouveau cours</Link>
        </template>

        <div class="grid grid-cols-[repeat(auto-fit,minmax(200px,1fr))] gap-4">
            <div v-for="k in kpis" :key="k.label" class="card flex flex-col gap-1.5 !rounded-2xl px-5 py-4.5">
                <span class="text-sm text-muted">{{ k.label }}</span>
                <span class="font-display text-[28px] font-extrabold">{{ new Intl.NumberFormat('fr-FR').format(k.value) }}</span>
                <span class="text-[13px] font-semibold text-brand-600">{{ k.sub }}</span>
            </div>
        </div>

        <div class="flex flex-wrap items-stretch gap-5.5">
            <section class="card flex min-w-0 flex-[2_1_460px] flex-col gap-4 !rounded-[18px] p-5.5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-lg font-bold">Inscriptions par semaine</h2>
                    <div class="flex gap-4 text-[13px] text-muted">
                        <span class="flex items-center gap-1.5"><span class="size-2.5 rounded-[3px] bg-brand-600" /> Inscriptions</span>
                        <span class="flex items-center gap-1.5"><span class="size-2.5 rounded-[3px] bg-amber-300" /> Cours terminés</span>
                    </div>
                </div>
                <div class="flex h-[220px] items-end gap-3.5 border-b border-sand-300 pb-1" role="img" aria-label="Inscriptions et cours terminés sur les 8 dernières semaines">
                    <div v-for="w in weeks" :key="w.label" class="flex h-full flex-1 flex-col items-center justify-end gap-2">
                        <div class="flex h-[190px] w-full items-end gap-1">
                            <span class="flex-1 rounded-t-md bg-brand-600" :style="{ height: height(w.enrollments) }" :title="`${w.enrollments} inscriptions`" />
                            <span class="flex-1 rounded-t-md bg-amber-300" :style="{ height: height(w.completed) }" :title="`${w.completed} terminés`" />
                        </div>
                        <span class="text-xs text-muted">{{ w.label }}</span>
                    </div>
                </div>
            </section>
            <section class="card flex min-w-0 flex-[1_1_280px] flex-col gap-3.5 !rounded-[18px] p-5.5">
                <h2 class="text-lg font-bold">Inscriptions par catégorie</h2>
                <div v-for="c in categories" :key="c.name" class="flex flex-col gap-1.5 text-sm">
                    <div class="flex justify-between"><span>{{ c.name }}</span><b class="font-semibold">{{ c.percent }} %</b></div>
                    <div class="h-2 rounded-full bg-sand-200"><div class="h-2 rounded-full bg-brand-600" :style="{ width: `${c.percent}%` }" /></div>
                </div>
            </section>
        </div>

        <section class="card overflow-hidden !rounded-[18px]">
            <div class="flex flex-wrap items-center justify-between gap-2.5 px-5.5 py-4.5">
                <h2 class="text-lg font-bold">Cours récents</h2>
                <Link href="/admin/cours" class="text-sm font-semibold text-brand-600 hover:text-brand-700">Gérer les cours</Link>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[720px] text-left text-sm">
                    <thead class="bg-sand-50 text-xs font-semibold tracking-[.05em] text-muted uppercase">
                        <tr>
                            <th scope="col" class="px-4 py-3.5">Cours</th>
                            <th scope="col" class="px-4 py-3.5">Formateur</th>
                            <th scope="col" class="px-4 py-3.5">Apprenants</th>
                            <th scope="col" class="px-4 py-3.5">Taux de réussite</th>
                            <th scope="col" class="px-4 py-3.5">Statut</th>
                            <th scope="col" class="px-4 py-3.5"><span class="sr-only">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="c in courses" :key="c.slug" class="border-t border-sand-200">
                            <th scope="row" class="px-4 py-3.5 font-semibold">{{ c.title }}</th>
                            <td class="px-4 py-3.5">{{ c.instructor ?? '—' }}</td>
                            <td class="px-4 py-3.5">{{ c.students }}</td>
                            <td class="px-4 py-3.5">{{ c.success }}</td>
                            <td class="px-4 py-3.5">
                                <span class="rounded-full px-2.5 py-1 text-xs font-semibold" :class="c.status === 'published' ? 'bg-brand-50 text-brand-700' : 'bg-sand-200 text-muted'">
                                    {{ c.status === 'published' ? 'Publié' : 'Brouillon' }}
                                </span>
                            </td>
                            <td class="px-4 py-3.5"><Link :href="`/admin/cours/${c.slug}/edit`" class="font-semibold text-brand-600 hover:text-brand-700">Modifier</Link></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
    </AdminLayout>
</template>
