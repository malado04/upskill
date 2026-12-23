<script setup>
import Pagination from '@/Components/Pagination.vue';
import LearnerLayout from '@/Layouts/LearnerLayout.vue';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { BookOpen, Search } from 'lucide-vue-next';
import { computed, reactive } from 'vue';

const props = defineProps({ books: Object, filters: Object, categories: Array, levels: Array });
const page = usePage();
const Layout = computed(() => (page.props.auth.user ? LearnerLayout : PublicLayout));
const form = reactive({ q: props.filters.q ?? '', categorie: props.filters.categorie ?? '', niveau: props.filters.niveau ?? '' });
const apply = () => router.get('/livres', Object.fromEntries(Object.entries(form).filter(([, v]) => v)), { preserveState: true, replace: true });
</script>

<template>
    <Head title="Livres numériques" />
    <component :is="Layout">
        <div class="flex flex-col gap-6" :class="!$page.props.auth.user && 'mx-auto w-full max-w-[1200px] px-6 py-12'">
            <div>
                <h1 class="text-[28px] font-extrabold sm:text-3xl">Livres numériques</h1>
                <p class="text-muted">Manuels, livres et guides à lire en ligne, gratuitement, avec votre compte.</p>
            </div>
            <form class="flex flex-wrap items-center gap-3" role="search" @submit.prevent="apply">
                <div class="flex min-w-[220px] flex-1 items-center gap-2.5 rounded-xl border border-sand-400 bg-white px-3.5">
                    <Search class="size-[18px] text-muted" aria-hidden="true" />
                    <label for="q" class="sr-only">Rechercher un livre</label>
                    <input id="q" v-model="form.q" type="search" placeholder="Titre ou auteur" class="min-w-0 flex-1 py-2.5 text-[15px] outline-none" />
                </div>
                <label for="categorie" class="sr-only">Domaine</label>
                <select id="categorie" v-model="form.categorie" class="rounded-xl border border-sand-400 bg-white px-3.5 py-2.5 text-[15px]" @change="apply">
                    <option value="">Tous les domaines</option>
                    <option v-for="c in categories" :key="c.slug" :value="c.slug">{{ c.name }}</option>
                </select>
                <label for="niveau" class="sr-only">Niveau</label>
                <select id="niveau" v-model="form.niveau" class="rounded-xl border border-sand-400 bg-white px-3.5 py-2.5 text-[15px]" @change="apply">
                    <option value="">Tous les niveaux</option>
                    <option v-for="l in levels" :key="l.slug" :value="l.slug">{{ l.name }}</option>
                </select>
            </form>
            <p v-if="!books.data.length" class="card px-6 py-12 text-center text-muted">Aucun livre pour l’instant.</p>
            <div class="grid grid-cols-[repeat(auto-fill,minmax(180px,1fr))] gap-5">
                <Link v-for="b in books.data" :key="b.slug" :href="`/livres/${b.slug}`" class="group flex flex-col gap-2.5">
                    <img v-if="b.cover_url" :src="b.cover_url" :alt="`Couverture de ${b.title}`" class="aspect-[3/4] w-full rounded-xl object-cover shadow-[var(--shadow-card)] transition group-hover:-translate-y-0.5" loading="lazy" />
                    <span v-else class="flex aspect-[3/4] w-full flex-col justify-between rounded-xl p-4 shadow-[var(--shadow-card)] transition group-hover:-translate-y-0.5" :style="{ background: b.color }">
                        <BookOpen class="size-7 text-ink/70" aria-hidden="true" />
                        <span class="font-display text-lg leading-tight font-extrabold text-ink">{{ b.title }}</span>
                    </span>
                    <span class="flex flex-col">
                        <b class="line-clamp-2 font-semibold">{{ b.title }}</b>
                        <span class="text-sm text-muted">{{ b.author ?? b.category }}<template v-if="b.level"> · {{ b.level }}</template></span>
                    </span>
                </Link>
            </div>
            <Pagination v-if="books.links.length > 3" :links="books.links" />
        </div>
    </component>
</template>
