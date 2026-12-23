<script setup>
import Pagination from '@/Components/Pagination.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { Plus, Search } from 'lucide-vue-next';
import { reactive } from 'vue';

const props = defineProps({ courses: Object, filters: Object });
const form = reactive({ q: props.filters.q ?? '', statut: props.filters.statut ?? '' });
const apply = () => router.get('/admin/cours', Object.fromEntries(Object.entries(form).filter(([, v]) => v)), { preserveState: true, replace: true });
</script>

<template>
    <Head :title="$page.props.auth.user.is_admin ? 'Cours et leçons' : 'Mes cours'" />
    <AdminLayout :title="$page.props.auth.user.is_admin ? 'Cours et leçons' : 'Mes cours'" breadcrumb="Formation">
        <template #actions>
            <Link href="/admin/cours/create" class="btn-primary"><Plus class="size-4" aria-hidden="true" /> Nouveau cours</Link>
        </template>

        <form class="flex flex-wrap items-center gap-3" role="search" @submit.prevent="apply">
            <div class="flex max-w-md flex-1 items-center gap-2.5 rounded-xl border border-sand-400 bg-white px-3.5">
                <Search class="size-[18px] text-muted" aria-hidden="true" />
                <label for="q" class="sr-only">Rechercher un cours</label>
                <input id="q" v-model="form.q" type="search" placeholder="Rechercher un cours" class="min-w-0 flex-1 py-2.5 text-[15px] outline-none" />
            </div>
            <label class="sr-only" for="statut">Statut</label>
            <select id="statut" v-model="form.statut" class="rounded-xl border border-sand-400 bg-white px-3.5 py-2.5 text-[15px]" @change="apply">
                <option value="">Tous les statuts</option>
                <option value="published">Publiés</option>
                <option value="pending">À valider</option>
                <option value="draft">Brouillons</option>
            </select>
        </form>

        <section class="card overflow-hidden !rounded-[18px]">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[820px] text-left text-sm">
                    <thead class="bg-sand-50 text-xs font-semibold tracking-[.05em] text-muted uppercase">
                        <tr>
                            <th scope="col" class="px-4 py-3.5">Cours</th>
                            <th scope="col" class="px-4 py-3.5">Catégorie</th>
                            <th scope="col" class="px-4 py-3.5">Formateur</th>
                            <th scope="col" class="px-4 py-3.5">Leçons</th>
                            <th scope="col" class="px-4 py-3.5">Apprenants</th>
                            <th scope="col" class="px-4 py-3.5">Prix</th>
                            <th scope="col" class="px-4 py-3.5">Statut</th>
                            <th scope="col" class="px-4 py-3.5"><span class="sr-only">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-if="!courses.data.length"><td colspan="8" class="px-4 py-10 text-center text-muted">Aucun cours trouvé.</td></tr>
                        <tr v-for="c in courses.data" :key="c.slug" class="border-t border-sand-200">
                            <th scope="row" class="px-4 py-3.5 font-semibold">
                                <span class="flex items-center gap-3">
                                    <img v-if="c.cover_url" :src="c.cover_url" alt="" class="size-8 shrink-0 rounded-lg object-cover" />
                                    <span v-else class="size-8 shrink-0 rounded-lg" :style="{ background: c.color }" />{{ c.title }}
                                </span>
                            </th>
                            <td class="px-4 py-3.5">{{ c.category }}<span v-if="c.level" class="block text-[13px] text-muted">{{ c.level }}</span></td>
                            <td class="px-4 py-3.5">{{ c.instructor ?? '—' }}</td>
                            <td class="px-4 py-3.5">{{ c.lessons }}</td>
                            <td class="px-4 py-3.5">{{ c.students }}</td>
                            <td class="px-4 py-3.5">{{ c.price }}</td>
                            <td class="px-4 py-3.5">
                                <StatusBadge :status="c.status" />
                            </td>
                            <td class="px-4 py-3.5 text-right whitespace-nowrap"><Link :href="`/admin/cours/${c.slug}/classe`" class="mr-4 font-semibold text-brand-600 hover:text-brand-700">Classe</Link><Link :href="`/admin/cours/${c.slug}/edit`" class="font-semibold text-brand-600 hover:text-brand-700">Modifier</Link></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
        <Pagination :links="courses.links" />
    </AdminLayout>
</template>
