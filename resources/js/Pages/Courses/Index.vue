<script setup>
import CourseCard from '@/Components/CourseCard.vue';
import Pagination from '@/Components/Pagination.vue';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { Search, SearchX, X } from 'lucide-vue-next';
import { computed, reactive, ref } from 'vue';

const props = defineProps({
    courses: Object,
    categories: Array,
    levels: Object,
    cycles: Array,
    filters: Object,
});

const form = reactive({
    q: props.filters.q ?? '',
    cycle: props.filters.cycle ?? '',
    classe: props.filters.classe ?? '',
    categories: props.filters.categories ?? [],
    niveau: props.filters.niveau ?? '',
    prix: props.filters.prix ?? [],
    format: props.filters.format ?? [],
    tri: props.filters.tri ?? 'populaires',
});

const showFilters = ref(false);
const formats = { video: 'Vidéo', certificat: 'Avec certificat', direct: 'Classe en direct' };

const apply = () => {
    const query = Object.fromEntries(Object.entries(form).filter(([, v]) => (Array.isArray(v) ? v.length : v)));
    if (query.tri === 'populaires') delete query.tri;
    router.get('/cours', query, { preserveState: true, preserveScroll: true, replace: true });
};

const reset = () => {
    Object.assign(form, { q: '', cycle: '', classe: '', categories: [], niveau: '', prix: [], format: [], tri: 'populaires' });
    apply();
};

const currentCycle = computed(() => props.cycles.find((c) => c.slug === form.cycle));
const pickCycle = (slug) => {
    form.cycle = form.cycle === slug ? '' : slug;
    form.classe = '';
    apply();
};

const chips = computed(() => [
    ...(form.classe ? [{ label: currentCycle.value?.grades.find((g) => g.slug === form.classe)?.name ?? form.classe, remove: () => (form.classe = '') }] : []),
    ...form.categories.map((slug) => ({ label: props.categories.find((c) => c.slug === slug)?.name ?? slug, remove: () => (form.categories = form.categories.filter((s) => s !== slug)) })),
    ...(form.niveau ? [{ label: props.levels[form.niveau], remove: () => (form.niveau = '') }] : []),
    ...form.prix.map((p) => ({ label: p === 'gratuit' ? 'Gratuit' : 'Payant', remove: () => (form.prix = form.prix.filter((x) => x !== p)) })),
    ...form.format.map((f) => ({ label: formats[f], remove: () => (form.format = form.format.filter((x) => x !== f)) })),
]);

const removeChip = (chip) => {
    chip.remove();
    apply();
};
</script>

<template>
    <Head title="Catalogue des cours" />
    <PublicLayout>
        <section class="bg-brand-600 text-white">
            <div class="mx-auto flex max-w-[1240px] flex-col gap-4.5 px-6 pt-12 pb-14">
                <nav aria-label="Fil d’Ariane" class="text-sm text-brand-100"><Link href="/" class="hover:text-white">Accueil</Link> / Cours</nav>
                <h1 class="text-[34px] font-extrabold tracking-[-0.02em] sm:text-[44px]">Catalogue des formations</h1>
                <p class="max-w-[620px] text-lg leading-relaxed text-[#DDEFE5]">Trouvez la formation qui vous correspond. La plupart des cours sont gratuits pour les habitants de la commune.</p>
                <form class="mt-2 flex max-w-[640px] items-center gap-3 rounded-2xl bg-white py-1.5 pr-1.5 pl-4.5" role="search" @submit.prevent="apply">
                    <Search class="size-5 shrink-0 text-muted" aria-hidden="true" />
                    <label for="q" class="sr-only">Rechercher un cours</label>
                    <input id="q" v-model="form.q" type="search" placeholder="Cours, catégorie, classe, formateur…" class="min-w-0 flex-1 py-2.5 text-base text-ink outline-none" />
                    <button type="submit" class="btn bg-brand-900 text-white hover:bg-black">Rechercher</button>
                </form>
            </div>
        </section>

        <div class="mx-auto flex max-w-[1240px] flex-wrap items-start gap-8 px-6 pt-9 pb-18">
            <button type="button" class="btn-secondary w-full md:hidden" :aria-expanded="showFilters" @click="showFilters = !showFilters">
                {{ showFilters ? 'Masquer les filtres' : 'Afficher les filtres' }}
            </button>
            <aside class="card w-full flex-col md:flex gap-5.5 !rounded-[18px] p-5.5 md:w-[260px] md:shrink-0" :class="showFilters ? 'flex' : 'hidden'">
                <div class="flex items-center justify-between">
                    <h2 class="text-[17px] font-bold">Filtres</h2>
                    <button type="button" class="py-2 text-sm font-semibold text-brand-600 hover:text-brand-700" @click="reset">Réinitialiser</button>
                </div>
                <div v-if="currentCycle">
                    <label for="classe" class="mb-2 block text-[13px] font-semibold tracking-[.06em] text-muted uppercase">Classe · {{ currentCycle.name }}</label>
                    <select id="classe" v-model="form.classe" class="field !py-2.5" @change="apply">
                        <option value="">Toutes les classes</option>
                        <option v-for="g in currentCycle.grades" :key="g.slug" :value="g.slug">{{ g.name }}</option>
                    </select>
                </div>
                <fieldset class="flex flex-col gap-1">
                    <legend class="mb-2 text-[13px] font-semibold tracking-[.06em] text-muted uppercase">Matière</legend>
                    <label v-for="cat in categories" :key="cat.slug" class="flex min-h-8 cursor-pointer items-center gap-2.5 text-[15px]">
                        <input v-model="form.categories" type="checkbox" :value="cat.slug" class="size-[18px] accent-brand-600" @change="apply" />
                        <span class="flex-1">{{ cat.name }}</span>
                        <span class="text-[13px] text-muted">{{ cat.courses_count }}</span>
                    </label>
                </fieldset>
                <fieldset class="flex flex-col gap-1">
                    <legend class="mb-2 text-[13px] font-semibold tracking-[.06em] text-muted uppercase">Niveau</legend>
                    <label class="flex min-h-8 cursor-pointer items-center gap-2.5 text-[15px]">
                        <input v-model="form.niveau" type="radio" value="" class="size-[18px] accent-brand-600" @change="apply" /> Tous niveaux
                    </label>
                    <label v-for="(label, key) in levels" v-show="key !== 'tous'" :key="key" class="flex min-h-8 cursor-pointer items-center gap-2.5 text-[15px]">
                        <input v-model="form.niveau" type="radio" :value="key" class="size-[18px] accent-brand-600" @change="apply" /> {{ label }}
                    </label>
                </fieldset>
                <fieldset class="flex flex-col gap-1">
                    <legend class="mb-2 text-[13px] font-semibold tracking-[.06em] text-muted uppercase">Prix</legend>
                    <label class="flex min-h-8 cursor-pointer items-center gap-2.5 text-[15px]"><input v-model="form.prix" type="checkbox" value="gratuit" class="size-[18px] accent-brand-600" @change="apply" /> Gratuit</label>
                    <label class="flex min-h-8 cursor-pointer items-center gap-2.5 text-[15px]"><input v-model="form.prix" type="checkbox" value="payant" class="size-[18px] accent-brand-600" @change="apply" /> Payant</label>
                </fieldset>
                <fieldset class="flex flex-col gap-1">
                    <legend class="mb-2 text-[13px] font-semibold tracking-[.06em] text-muted uppercase">Format</legend>
                    <label v-for="(label, key) in formats" :key="key" class="flex min-h-8 cursor-pointer items-center gap-2.5 text-[15px]">
                        <input v-model="form.format" type="checkbox" :value="key" class="size-[18px] accent-brand-600" @change="apply" /> {{ label }}
                    </label>
                </fieldset>
            </aside>

            <div class="flex min-w-0 flex-1 flex-col gap-5.5">
                <nav aria-label="Cycles d’enseignement" class="flex flex-wrap gap-2">
                    <button type="button" class="min-h-11 rounded-full border px-4 text-sm font-semibold" :class="!form.cycle ? 'border-brand-600 bg-brand-600 text-white' : 'border-sand-300 bg-white hover:bg-sand-100'" :aria-pressed="!form.cycle" @click="pickCycle('')">
                        Tous les cycles
                    </button>
                    <button
                        v-for="c in cycles"
                        :key="c.slug"
                        type="button"
                        class="flex min-h-11 items-center gap-2 rounded-full border px-4 text-sm font-semibold"
                        :class="form.cycle === c.slug ? 'border-brand-600 bg-brand-600 text-white' : 'border-sand-300 bg-white hover:bg-sand-100'"
                        :aria-pressed="form.cycle === c.slug"
                        @click="pickCycle(c.slug)"
                    >
                        <span class="size-2.5 rounded-full" :style="{ background: c.color }" aria-hidden="true" />
                        {{ c.name }} <span class="font-normal opacity-75">{{ c.courses_count }}</span>
                    </button>
                </nav>
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="mr-1.5 text-[15px] text-muted"><b class="text-ink">{{ courses.total }} cours</b> trouvés</span>
                        <button v-for="chip in chips" :key="chip.label" type="button" class="chip gap-1.5 hover:bg-brand-100" @click="removeChip(chip)">
                            {{ chip.label }} <X class="size-3.5" aria-label="Retirer" />
                        </button>
                    </div>
                    <label class="flex items-center gap-2.5 text-sm text-muted">
                        Trier par
                        <select v-model="form.tri" class="rounded-[10px] border border-sand-400 bg-white px-3.5 py-2.5 text-[15px] text-ink" @change="apply">
                            <option value="populaires">Les plus populaires</option>
                            <option value="recents">Les plus récents</option>
                            <option value="duree">Durée</option>
                        </select>
                    </label>
                </div>

                <div v-if="courses.data.length" class="grid grid-cols-[repeat(auto-fill,minmax(260px,1fr))] gap-5.5">
                    <CourseCard v-for="course in courses.data" :key="course.id" :course="course" />
                </div>
                <div v-else class="card flex flex-col items-center gap-3 px-6 py-16 text-center">
                    <SearchX class="size-10 text-muted" aria-hidden="true" />
                    <p class="text-lg font-semibold">Aucun cours ne correspond à votre recherche.</p>
                    <button type="button" class="btn-secondary" @click="reset">Voir tous les cours</button>
                </div>

                <Pagination :links="courses.links" class="mt-3" />
            </div>
        </div>
    </PublicLayout>
</template>
