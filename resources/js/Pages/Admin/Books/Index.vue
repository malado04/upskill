<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { BookOpen, Pencil, Plus, Trash2 } from 'lucide-vue-next';

defineProps({ books: Array });
const remove = (b) => router.delete(route('admin.books.destroy', b.slug), { preserveScroll: true });
</script>

<template>
    <Head title="Livres numériques" />
    <AdminLayout title="Livres numériques" breadcrumb="Formation">
        <template #actions>
            <Link :href="route('admin.books.create')" class="btn-primary"><Plus class="size-4" aria-hidden="true" /> Ajouter un livre</Link>
        </template>
        <p class="text-[15px] text-muted">Déposez seulement des livres dont vous avez le droit de diffuser le PDF : domaine public, licence libre, ou autorisation de l’auteur ou de l’éditeur.</p>
        <p v-if="!books.length" class="card px-6 py-12 text-center text-muted">Aucun livre pour l’instant.</p>
        <section v-else class="card overflow-hidden !rounded-[18px]">
            <div v-for="b in books" :key="b.id" class="flex flex-wrap items-center gap-4 border-b border-sand-200 px-5 py-3 last:border-b-0">
                <img v-if="b.cover_url" :src="b.cover_url" alt="" class="h-16 w-12 rounded-md object-cover" />
                <span v-else class="flex h-16 w-12 items-center justify-center rounded-md" :style="{ background: b.color }"><BookOpen class="size-5 text-ink/70" aria-hidden="true" /></span>
                <span class="flex min-w-[200px] flex-1 flex-col">
                    <b class="font-semibold">{{ b.title }}</b>
                    <span class="text-sm text-muted">{{ [b.author, b.category, b.level, b.course && `cours : ${b.course}`].filter(Boolean).join(' · ') }}</span>
                </span>
                <span class="text-sm text-muted">{{ b.reads }} lecture{{ b.reads > 1 ? 's' : '' }}</span>
                <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold" :class="b.is_published ? 'bg-brand-50 text-brand-700' : 'bg-sand-200 text-muted'">{{ b.is_published ? 'Publié' : 'Brouillon' }}</span>
                <Link :href="route('admin.books.edit', b.slug)" class="flex size-10 items-center justify-center rounded-lg hover:bg-sand-200" :aria-label="`Modifier ${b.title}`"><Pencil class="size-4" /></Link>
                <button type="button" class="flex size-10 items-center justify-center rounded-lg text-[#B3261E] hover:bg-[#FBE1D9]" :aria-label="`Supprimer ${b.title}`" @click="remove(b)"><Trash2 class="size-4" /></button>
            </div>
        </section>
    </AdminLayout>
</template>
