<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { CalendarCheck, Plus, Trash2 } from 'lucide-vue-next';
import { reactive } from 'vue';

const props = defineProps({ cycles: Array, years: Array });

const newGrade = reactive(Object.fromEntries(props.cycles.map((c) => [c.id, ''])));
const gradeErrors = reactive({});
const addGrade = (cycle) =>
    router.post(route('admin.school.grades.store', cycle.id), { name: newGrade[cycle.id] }, {
        preserveScroll: true,
        onSuccess: () => {
            newGrade[cycle.id] = '';
            delete gradeErrors[cycle.id];
        },
        onError: (e) => (gradeErrors[cycle.id] = e.name),
    });
const removeGrade = (g) => window.confirm(`Supprimer la classe « ${g.name} » ?`) && router.delete(route('admin.school.grades.destroy', g.id), { preserveScroll: true });

const yearForm = useForm({ name: '', starts_on: '', ends_on: '' });
const addYear = () => yearForm.post(route('admin.school.years.store'), { preserveScroll: true, onSuccess: () => yearForm.reset() });
const makeCurrent = (y) => router.put(route('admin.school.years.current', y.id), {}, { preserveScroll: true });
</script>

<template>
    <Head title="Niveaux et classes" />
    <AdminLayout title="Niveaux et classes" breadcrumb="Formation">
        <p class="-mt-2 mb-5 text-[15px] text-muted">Du préscolaire à l’université : chaque cours peut être rattaché à un cycle et à une classe.</p>
        <div class="flex flex-wrap items-start gap-5.5">
            <div class="grid min-w-0 flex-[2_1_560px] grid-cols-[repeat(auto-fill,minmax(280px,1fr))] gap-4">
                <section v-for="c in cycles" :key="c.id" class="card flex flex-col gap-3 !rounded-[18px] p-5">
                    <header class="flex items-center gap-3">
                        <span class="font-display flex size-11 items-center justify-center rounded-xl text-lg font-extrabold" :style="{ background: c.color }" aria-hidden="true">{{ c.name.charAt(0) }}</span>
                        <div class="flex-1">
                            <h2 class="font-bold">{{ c.name }}</h2>
                            <p class="text-[13px] text-muted">{{ c.short }} · {{ c.ages }} · {{ c.courses }} cours</p>
                        </div>
                    </header>
                    <ul class="flex flex-col gap-1">
                        <li v-for="g in c.grades" :key="g.id" class="flex items-center gap-2 rounded-xl bg-sand-100 px-3 py-2 text-sm">
                            <b class="flex-1 font-semibold">{{ g.name }}</b>
                            <span class="text-muted">{{ g.courses }} cours · {{ g.students }} élève{{ g.students > 1 ? 's' : '' }}</span>
                            <button
                                v-if="!g.courses && !g.students"
                                type="button"
                                class="flex size-8 items-center justify-center rounded-lg text-[#B3261E] hover:bg-[#FBE1D9]"
                                :aria-label="`Supprimer la classe ${g.name}`"
                                @click="removeGrade(g)"
                            >
                                <Trash2 class="size-4" />
                            </button>
                        </li>
                        <li v-if="!c.grades.length" class="text-sm text-muted">Pas de classe : les cours sont ouverts à tous.</li>
                    </ul>
                    <form class="mt-auto flex gap-2" @submit.prevent="addGrade(c)">
                        <label :for="`g-${c.id}`" class="sr-only">Nouvelle classe pour {{ c.name }}</label>
                        <input :id="`g-${c.id}`" v-model="newGrade[c.id]" type="text" class="field !py-2" placeholder="Nouvelle classe" required />
                        <button type="submit" class="btn-secondary !px-3" :aria-label="`Ajouter la classe à ${c.name}`"><Plus class="size-4" /></button>
                    </form>
                    <p v-if="gradeErrors[c.id]" class="field-error">{{ gradeErrors[c.id] }}</p>
                </section>
            </div>

            <section class="card flex min-w-0 flex-[1_1_300px] flex-col gap-4 !rounded-[18px] p-5">
                <h2 class="text-lg font-bold">Années scolaires</h2>
                <ul class="flex flex-col gap-2">
                    <li v-for="y in years" :key="y.id" class="flex items-center gap-3 rounded-xl border px-3.5 py-2.5" :class="y.is_current ? 'border-brand-600 bg-brand-50' : 'border-sand-300'">
                        <span class="flex flex-1 flex-col">
                            <b class="font-semibold">{{ y.name }}</b>
                            <span class="text-[13px] text-muted">{{ y.starts_on }} au {{ y.ends_on }}</span>
                        </span>
                        <span v-if="y.is_current" class="chip">En cours</span>
                        <button v-else type="button" class="flex min-h-10 items-center gap-1.5 rounded-lg px-2 text-sm font-semibold text-brand-600 hover:bg-brand-50" @click="makeCurrent(y)">
                            <CalendarCheck class="size-4" aria-hidden="true" /> Activer
                        </button>
                    </li>
                </ul>
                <form class="flex flex-col gap-3 border-t border-sand-200 pt-4" @submit.prevent="addYear">
                    <div>
                        <label for="y-name" class="field-label">Nouvelle année</label>
                        <input id="y-name" v-model="yearForm.name" type="text" class="field" placeholder="2027-2028" required />
                        <p v-if="yearForm.errors.name" class="field-error">{{ yearForm.errors.name }}</p>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="y-start" class="field-label">Début</label>
                            <input id="y-start" v-model="yearForm.starts_on" type="date" class="field" required />
                        </div>
                        <div>
                            <label for="y-end" class="field-label">Fin</label>
                            <input id="y-end" v-model="yearForm.ends_on" type="date" class="field" required />
                        </div>
                    </div>
                    <p v-if="yearForm.errors.ends_on" class="field-error">{{ yearForm.errors.ends_on }}</p>
                    <button type="submit" class="btn-primary" :disabled="yearForm.processing">Ajouter l’année</button>
                </form>
            </section>
        </div>
    </AdminLayout>
</template>
