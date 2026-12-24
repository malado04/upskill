<script setup>
import BrandLogo from '@/Components/BrandLogo.vue';
import FlashMessage from '@/Components/FlashMessage.vue';
import { Link, usePage } from '@inertiajs/vue3';
import {
    Award,
    BookMarked,
    BookOpen,
    CalendarDays,
    ClipboardCheck,
    ExternalLink,
    FileCheck,
    FolderTree,
    GraduationCap,
    LayoutGrid,
    LogOut,
    Menu,
    MessageSquare,
    Newspaper,
    School,
    Route,
    Settings,
    UserCog,
    Wallet,
    HandHelping,
    Star,
} from 'lucide-vue-next';
import { computed, ref } from 'vue';

defineProps({
    title: { type: String, required: true },
    breadcrumb: { type: String, default: null },
});

const page = usePage();
const open = ref(false);
const isAdmin = computed(() => page.props.auth.user?.is_admin);

// « admin: true » : visible seulement par les administrateurs (pas par les formateurs).
const pendingExams = computed(() => page.props.pendingExams ?? 0);
const unread = computed(() => page.props.unreadMessages ?? 0);
const newTutoring = computed(() => page.props.newTutoring ?? 0);
const allGroups = computed(() => [
    { label: null, items: [{ label: 'Tableau de bord', href: '/admin', icon: LayoutGrid, exact: true, admin: true }] },
    {
        label: 'Formation',
        items: [
            { label: 'Cours et leçons', href: '/admin/cours', icon: BookOpen },
            { label: 'Parcours', href: '/admin/parcours', icon: Route, admin: true },
            { label: 'Niveaux', href: '/admin/niveaux', icon: School, admin: true },
            { label: 'Catégories et matières', href: '/admin/categories', icon: FolderTree, admin: true },
            { label: 'Examens à corriger', href: '/admin/examens', icon: FileCheck, badge: pendingExams.value },
            { label: 'Devoirs', href: '/admin/devoirs', icon: ClipboardCheck },
            { label: 'Certificats', href: '/admin/certificats', icon: Award, admin: true },
            { label: 'Livres numériques', href: '/admin/livres', icon: BookMarked, admin: true },
        ],
    },
    {
        label: 'Personnes',
        items: [
            { label: 'Apprenants et parents', href: '/admin/apprenants', icon: GraduationCap, admin: true },
            { label: 'Formateurs et staff', href: '/admin/staff', icon: UserCog, admin: true },
            { label: 'Messages', href: '/admin/messages', icon: MessageSquare, badge: unread.value },
            { label: 'Soutien scolaire', href: '/admin/soutien', icon: HandHelping, badge: newTutoring.value },
        ],
    },
    {
        label: 'Gestion',
        items: [
            { label: 'Revenus et paiements', href: '/admin/revenus', icon: Wallet, admin: true },
            { label: 'Actualités et pages', href: '/admin/pages', icon: Newspaper, admin: true },
            { label: 'Avis', href: '/admin/avis', icon: Star, admin: true },
            { label: 'Calendrier', href: '/admin/calendrier', icon: CalendarDays, admin: true },
            { label: 'Paramètres', href: '/admin/parametres', icon: Settings, admin: true },
        ],
    },
]);

const groups = computed(() => allGroups.value.map((g) => ({ ...g, items: g.items.filter((i) => isAdmin.value || !i.admin) })).filter((g) => g.items.length));
const isActive = (item) => (item.exact ? page.url.split('?')[0] === item.href : page.url.startsWith(item.href));
</script>

<template>
    <div class="flex min-h-screen flex-col bg-[#F4F3EE] lg:flex-row">
        <aside
            class="flex-col gap-0.5 overflow-y-auto bg-brand-900 px-3.5 py-5 lg:sticky lg:top-0 lg:flex lg:h-screen lg:w-[256px] lg:shrink-0"
            :class="open ? 'flex' : 'hidden'"
        >
            <Link :href="isAdmin ? '/admin' : '/admin/cours'" class="mb-3 px-2"><BrandLogo dark :subtitle="isAdmin ? 'Administration' : 'Espace formateur'" /></Link>
            <template v-for="group in groups" :key="group.label ?? 'main'">
                <div v-if="group.label" class="px-3 pt-4 pb-1.5 text-xs font-semibold tracking-[.08em] text-[#93A59C] uppercase">{{ group.label }}</div>
                <Link
                    v-for="item in group.items"
                    :key="item.href"
                    :href="item.href"
                    class="flex items-center gap-3 rounded-[10px] px-3 py-2.5 text-[15px]"
                    :class="isActive(item) ? 'bg-brand-600 font-semibold text-white' : 'text-[#C9D3CE] hover:bg-[#1B342A] hover:text-white'"
                >
                    <component :is="item.icon" class="size-[18px]" aria-hidden="true" />
                    {{ item.label }}
                    <span v-if="item.badge" class="ml-auto rounded-full bg-amber-500 px-2 py-0.5 text-xs font-bold text-ink">{{ item.badge }}</span>
                </Link>
            </template>
            <div class="mt-auto flex flex-col gap-0.5 border-t border-[#1F3A2F] pt-3">
                <Link href="/" class="flex items-center gap-3 rounded-[10px] px-3 py-2.5 text-[15px] text-[#C9D3CE] hover:bg-[#1B342A] hover:text-white">
                    <ExternalLink class="size-[18px]" aria-hidden="true" /> Voir le site
                </Link>
                <Link href="/deconnexion" method="post" as="button" class="flex items-center gap-3 rounded-[10px] px-3 py-2.5 text-left text-[15px] text-[#C9D3CE] hover:bg-[#1B342A] hover:text-white">
                    <LogOut class="size-[18px]" aria-hidden="true" /> Se déconnecter
                </Link>
            </div>
        </aside>

        <div class="flex min-w-0 flex-1 flex-col">
            <header class="flex flex-wrap items-center justify-between gap-3.5 border-b border-sand-300 bg-white px-5 py-4 lg:px-8">
                <div class="flex items-center gap-3">
                    <button type="button" class="flex size-11 items-center justify-center rounded-xl border border-sand-300 lg:hidden" aria-label="Menu" :aria-expanded="open" @click="open = !open">
                        <Menu class="size-5" aria-hidden="true" />
                    </button>
                    <div>
                        <div class="text-[13px] text-muted">{{ isAdmin ? 'Administration' : 'Espace formateur' }}<template v-if="breadcrumb"> / {{ breadcrumb }}</template></div>
                        <h1 class="mt-0.5 text-2xl font-extrabold">{{ title }}</h1>
                    </div>
                </div>
                <div class="flex flex-wrap items-center gap-2.5"><slot name="actions" /></div>
            </header>
            <main class="flex flex-col gap-5.5 px-5 pt-6.5 pb-11 lg:px-8">
                <slot />
            </main>
        </div>
        <FlashMessage />
    </div>
</template>
