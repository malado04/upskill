<script setup>
import BrandLogo from '@/Components/BrandLogo.vue';
import FlashMessage from '@/Components/FlashMessage.vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import { Award, GraduationCap, LayoutGrid, LogOut, Menu, Search, Shield } from 'lucide-vue-next';
import { computed, ref } from 'vue';

const page = usePage();
const user = computed(() => page.props.auth.user);
const open = ref(false);
const search = ref('');

const nav = [
    { label: 'Tableau de bord', href: '/espace', icon: LayoutGrid },
    { label: 'Catalogue des cours', href: '/cours', icon: GraduationCap },
    { label: 'Mes certificats', href: '/espace#certificats', icon: Award },
];
</script>

<template>
    <div class="flex min-h-screen flex-col lg:flex-row">
        <aside
            class="flex-col gap-1.5 border-sand-300 bg-white px-4 py-5 lg:sticky lg:top-0 lg:flex lg:h-screen lg:w-[264px] lg:shrink-0 lg:border-r"
            :class="open ? 'flex border-b' : 'hidden'"
        >
            <Link href="/" class="mb-4 hidden px-2 lg:block"><BrandLogo /></Link>
            <Link
                v-for="item in nav"
                :key="item.label"
                :href="item.href"
                class="flex items-center gap-3 rounded-xl px-3.5 py-3 text-[15px] font-medium"
                :class="page.url === item.href ? 'bg-brand-50 font-semibold text-brand-700' : 'text-ink-soft hover:bg-sand-200 hover:text-ink'"
            >
                <component :is="item.icon" class="size-5" aria-hidden="true" />
                {{ item.label }}
            </Link>
            <Link v-if="user?.is_admin" href="/admin" class="flex items-center gap-3 rounded-xl px-3.5 py-3 text-[15px] font-medium text-ink-soft hover:bg-sand-200">
                <Shield class="size-5" aria-hidden="true" /> Administration
            </Link>
            <Link href="/deconnexion" method="post" as="button" class="flex items-center gap-3 rounded-xl px-3.5 py-3 text-left text-[15px] font-medium text-ink-soft hover:bg-sand-200">
                <LogOut class="size-5" aria-hidden="true" /> Se déconnecter
            </Link>
            <div class="mt-auto hidden flex-col gap-2 rounded-2xl bg-brand-600 p-4 text-white lg:flex">
                <span class="text-[15px] font-semibold">Besoin d’aide ?</span>
                <span class="text-[13px] leading-relaxed text-brand-100">Un conseiller du centre multimédia vous répond du lundi au vendredi.</span>
            </div>
        </aside>

        <div class="flex min-w-0 flex-1 flex-col">
            <header class="flex flex-wrap items-center justify-between gap-3.5 border-b border-sand-300 bg-white px-5 py-4 lg:px-8">
                <button type="button" class="flex size-11 items-center justify-center rounded-xl border border-sand-300 lg:hidden" aria-label="Menu" :aria-expanded="open" @click="open = !open">
                    <Menu class="size-5" aria-hidden="true" />
                </button>
                <form class="hidden max-w-sm flex-1 items-center gap-2.5 rounded-xl border border-sand-300 bg-sand-100 px-3.5 py-2.5 sm:flex" @submit.prevent="router.get('/cours', { q: search })">
                    <Search class="size-[18px] text-muted" aria-hidden="true" />
                    <input v-model="search" type="search" aria-label="Rechercher un cours" placeholder="Rechercher un cours" class="min-w-0 flex-1 bg-transparent text-[15px] outline-none" />
                </form>
                <div v-if="user" class="flex items-center gap-3">
                    <span class="flex size-[42px] items-center justify-center rounded-full bg-amber-100 text-sm font-bold text-amber-700">{{ user.initials }}</span>
                    <span class="flex flex-col leading-tight">
                        <b class="text-[15px]">{{ user.name }}</b>
                        <span class="text-[13px] text-muted">{{ user.is_admin ? 'Administrateur' : 'Apprenant' }}</span>
                    </span>
                </div>
            </header>
            <main class="flex-1 px-5 pt-7 pb-12 lg:px-8">
                <slot />
            </main>
        </div>
        <FlashMessage />
    </div>
</template>
