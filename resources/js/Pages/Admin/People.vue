<script setup>
import Pagination from '@/Components/Pagination.vue';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Head, router } from '@inertiajs/vue3';
import { Search } from 'lucide-vue-next';
import { ref } from 'vue';

const props = defineProps({ title: String, group: String, staff: Boolean, users: Object, filters: Object });
const q = ref(props.filters.q ?? '');
const search = () => router.get(window.location.pathname, q.value ? { q: q.value } : {}, { preserveState: true, replace: true });
</script>

<template>
    <Head :title="title" />
    <AdminLayout :title="title" :breadcrumb="group">
        <form class="flex max-w-md items-center gap-2.5 rounded-xl border border-sand-400 bg-white px-3.5" role="search" @submit.prevent="search">
            <Search class="size-[18px] text-muted" aria-hidden="true" />
            <label for="q" class="sr-only">Rechercher</label>
            <input id="q" v-model="q" type="search" placeholder="Nom ou e-mail" class="min-w-0 flex-1 py-2.5 text-[15px] outline-none" />
        </form>
        <p class="text-[15px] text-muted"><b class="text-ink">{{ users.total }}</b> personne{{ users.total > 1 ? 's' : '' }}</p>
        <section class="card overflow-hidden !rounded-[18px]">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[760px] text-left text-sm">
                    <thead class="bg-sand-50 text-xs font-semibold tracking-[.05em] text-muted uppercase">
                        <tr>
                            <th scope="col" class="px-4 py-3.5">Nom</th>
                            <th scope="col" class="px-4 py-3.5">Contact</th>
                            <th v-if="staff" scope="col" class="px-4 py-3.5">Rôle</th>
                            <th scope="col" class="px-4 py-3.5">{{ staff ? 'Cours animés' : 'Cours suivis' }}</th>
                            <th v-if="!staff" scope="col" class="px-4 py-3.5">Certificats</th>
                            <th scope="col" class="px-4 py-3.5">Inscrit le</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-if="!users.data.length"><td :colspan="5" class="px-4 py-10 text-center text-muted">Aucun résultat.</td></tr>
                        <tr v-for="u in users.data" :key="u.id" class="border-t border-sand-200">
                            <th scope="row" class="px-4 py-3 font-semibold">
                                <span class="flex items-center gap-3">
                                    <span class="flex size-9 items-center justify-center rounded-full bg-amber-100 text-xs font-bold text-amber-700">{{ u.initials }}</span>
                                    <span class="flex flex-col">{{ u.name }}<span v-if="u.detail" class="text-[13px] font-normal text-muted">{{ u.detail }}</span></span>
                                </span>
                            </th>
                            <td class="px-4 py-3">{{ u.email }}<br v-if="u.phone" /><span v-if="u.phone" class="text-muted">{{ u.phone }}</span></td>
                            <td v-if="staff" class="px-4 py-3">{{ u.role }}</td>
                            <td class="px-4 py-3">{{ staff ? u.taught : u.courses }}</td>
                            <td v-if="!staff" class="px-4 py-3">{{ u.certificates }}</td>
                            <td class="px-4 py-3">{{ u.joined }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
        <Pagination :links="users.links" />
    </AdminLayout>
</template>
