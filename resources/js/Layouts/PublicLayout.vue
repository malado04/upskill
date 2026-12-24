<script setup>
import BrandLogo from '@/Components/BrandLogo.vue';
import FlashMessage from '@/Components/FlashMessage.vue';
import { Link, usePage } from '@inertiajs/vue3';
import { Menu, X } from 'lucide-vue-next';
import { computed, ref } from 'vue';

const page = usePage();
const user = computed(() => page.props.auth.user);
const contact = computed(() => page.props.contact ?? {});
const banner = computed(() => page.props.banner);
const open = ref(false);

const nav = [
    { label: 'Accueil', href: '/', match: (url) => url === '/' },
    { label: 'Cours', href: '/cours', match: (url) => url.startsWith('/cours') },
    { label: 'Parcours', href: '/parcours', match: (url) => url.startsWith('/parcours') },
    { label: 'Soutien scolaire', href: '/soutien-scolaire', match: (url) => url.startsWith('/soutien-scolaire') },
    { label: 'Livres', href: '/livres', match: (url) => url.startsWith('/livres') },
    { label: 'Actualités', href: '/actualites', match: (url) => url.startsWith('/actualites') },
    { label: 'Contact', href: '#contact', match: () => false },
];
</script>

<template>
    <div class="min-h-screen">
        <p v-if="banner" class="bg-amber-300 px-6 py-2.5 text-center text-[15px] font-semibold text-ink" role="status">{{ banner }}</p>
        <header class="sticky top-0 z-40 border-b border-sand-300 bg-white/95 backdrop-blur">
            <nav class="mx-auto flex max-w-[1240px] items-center gap-8 px-6 py-3.5">
                <Link href="/" aria-label="Accueil LMS Pikine Nord"><BrandLogo subtitle="Formation en ligne · Mairie" /></Link>
                <div class="hidden flex-1 items-center gap-6 text-[15px] font-medium whitespace-nowrap lg:flex">
                    <Link
                        v-for="item in nav"
                        :key="item.label"
                        :href="item.href"
                        :class="item.match(page.url) ? 'font-semibold text-brand-600' : 'text-ink hover:text-brand-600'"
                        >{{ item.label }}</Link
                    >
                </div>
                <div class="ml-auto hidden items-center gap-2.5 lg:flex">
                    <template v-if="user">
                        <Link :href="user.home" class="btn-secondary">
                            <span class="flex size-7 items-center justify-center rounded-full bg-amber-100 text-xs font-bold text-amber-700">{{ user.initials }}</span>
                            {{ user.is_admin ? 'Administration' : user.is_staff ? 'Espace formateur' : 'Mon espace' }}
                        </Link>
                    </template>
                    <template v-else>
                        <Link href="/connexion" class="btn-secondary">Se connecter</Link>
                        <Link href="/inscription" class="btn-primary">Créer un compte</Link>
                    </template>
                </div>
                <button type="button" class="ml-auto flex size-11 items-center justify-center rounded-xl border border-sand-300 lg:hidden" :aria-expanded="open" aria-label="Menu" @click="open = !open">
                    <X v-if="open" class="size-5" aria-hidden="true" />
                    <Menu v-else class="size-5" aria-hidden="true" />
                </button>
            </nav>
            <div v-if="open" class="border-t border-sand-300 px-6 py-4 lg:hidden">
                <div class="flex flex-col gap-1">
                    <Link v-for="item in nav" :key="item.label" :href="item.href" class="rounded-xl px-3 py-3 font-medium hover:bg-sand-100" @click="open = false">{{ item.label }}</Link>
                </div>
                <div class="mt-3 flex gap-2.5">
                    <Link v-if="user" :href="user.home" class="btn-primary flex-1">Mon espace</Link>
                    <template v-else>
                        <Link href="/connexion" class="btn-secondary flex-1">Se connecter</Link>
                        <Link href="/inscription" class="btn-primary flex-1">Créer un compte</Link>
                    </template>
                </div>
            </div>
        </header>

        <main>
            <slot />
        </main>

        <footer id="contact" class="bg-brand-900 text-[#C9D3CE]">
            <div class="mx-auto flex max-w-[1240px] flex-wrap justify-between gap-10 px-6 pt-14 pb-8">
                <div class="flex max-w-sm flex-col gap-3">
                    <BrandLogo dark />
                    <p class="text-[15px] leading-relaxed">Plateforme de formation en ligne de la Mairie de Pikine Nord.</p>
                </div>
                <div class="flex flex-col gap-2.5 text-[15px]">
                    <span class="font-semibold text-white">Plateforme</span>
                    <Link href="/cours" class="hover:text-white">Cours</Link>
                    <Link href="/parcours" class="hover:text-white">Parcours</Link>
                    <Link href="/livres" class="hover:text-white">Livres numériques</Link>
                    <Link href="/actualites" class="hover:text-white">Actualités</Link>
                    <Link href="/verifier-certificat" class="hover:text-white">Vérifier un certificat</Link>
                    <Link href="/avis" class="hover:text-white">Avis</Link>
                    <Link href="/espace" class="hover:text-white">Mon espace</Link>
                </div>
                <div class="flex flex-col gap-2.5 text-[15px]">
                    <span class="font-semibold text-white">Informations</span>
                    <Link href="/conditions" class="hover:text-white">Conditions d’utilisation</Link>
                    <Link href="/confidentialite" class="hover:text-white">Confidentialité</Link>
                    <Link href="/cookies" class="hover:text-white">Cookies</Link>
                </div>
                <div class="flex flex-col gap-2.5 text-[15px]">
                    <span class="font-semibold text-white">Contact</span>
                    <span>{{ contact.address }}</span>
                    <span>{{ contact.phone }}</span>
                    <a v-if="contact.email?.includes('@')" :href="`mailto:${contact.email}`" class="hover:text-white">{{ contact.email }}</a>
                    <span v-else>{{ contact.email }}</span>
                </div>
            </div>
            <div class="mx-auto max-w-[1240px] border-t border-[#2A3D35] px-6 py-6 text-sm">© {{ new Date().getFullYear() }} Mairie de Pikine Nord</div>
        </footer>
        <FlashMessage />
    </div>
</template>
