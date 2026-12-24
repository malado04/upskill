<script setup>
import Pagination from '@/Components/Pagination.vue';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { Check, KeyRound, Search, X } from 'lucide-vue-next';
import { reactive, ref } from 'vue';

const props = defineProps({ payments: Object, filters: Object, stats: Object, methods: Object, paidCourses: Array });
const filter = reactive({ q: props.filters.q ?? '', statut: props.filters.statut ?? 'pending' });
const apply = () => router.get('/admin/revenus', Object.fromEntries(Object.entries(filter).filter(([, v]) => v)), { preserveState: true, replace: true });

const opts = { preserveScroll: true };
const confirming = ref(null);
const confirmForm = useForm({ method: 'especes', provider_reference: '', note: '' });
const openConfirm = (p) => {
    confirming.value = p.id;
    confirmForm.reset();
};
const confirm = (p) => confirmForm.post(route('admin.payments.confirm', p.id), { ...opts, onSuccess: () => (confirming.value = null) });
const cancel = (p) => router.post(route('admin.payments.cancel', p.id), {}, opts);

const grant = useForm({ email: '', course_id: '', method: 'especes', amount: '', note: '' });
const sendGrant = () => grant.post(route('admin.payments.grant'), { ...opts, onSuccess: () => grant.reset() });
const badge = { pending: 'bg-amber-100 text-amber-700', paid: 'bg-brand-50 text-brand-700', cancelled: 'bg-sand-200 text-muted' };
</script>

<template>
    <Head title="Revenus et paiements" />
    <AdminLayout title="Revenus et paiements" breadcrumb="Gestion">
        <div class="flex flex-wrap gap-4">
            <div class="card flex flex-[1_1_200px] flex-col gap-1 !rounded-[18px] p-5"><span class="text-sm text-muted">Encaissé ce mois-ci</span><b class="font-display text-2xl">{{ stats.month }}</b></div>
            <div class="card flex flex-[1_1_200px] flex-col gap-1 !rounded-[18px] p-5"><span class="text-sm text-muted">Encaissé au total</span><b class="font-display text-2xl">{{ stats.total }}</b></div>
            <div class="card flex flex-[1_1_200px] flex-col gap-1 !rounded-[18px] p-5"><span class="text-sm text-muted">Paiements à confirmer</span><b class="font-display text-2xl text-amber-700">{{ stats.pending }}</b></div>
        </div>

        <div class="flex flex-wrap items-start gap-6">
            <section class="card flex min-w-0 flex-[2_1_520px] flex-col gap-4 !rounded-[18px] p-5">
                <form class="flex flex-wrap items-center gap-3" role="search" @submit.prevent="apply">
                    <div class="flex min-w-[220px] flex-1 items-center gap-2.5 rounded-xl border border-sand-400 bg-white px-3.5">
                        <Search class="size-[18px] text-muted" aria-hidden="true" />
                        <label for="q" class="sr-only">Rechercher</label>
                        <input id="q" v-model="filter.q" type="search" placeholder="Référence (PN-…), nom ou e-mail" class="min-w-0 flex-1 py-2.5 text-[15px] outline-none" />
                    </div>
                    <label class="sr-only" for="statut">Statut</label>
                    <select id="statut" v-model="filter.statut" class="rounded-xl border border-sand-400 bg-white px-3.5 py-2.5 text-[15px]" @change="apply">
                        <option value="pending">À confirmer</option>
                        <option value="paid">Payés</option>
                        <option value="cancelled">Annulés</option>
                        <option value="all">Tous</option>
                    </select>
                </form>

                <p v-if="!payments.data.length" class="py-6 text-center text-muted">Aucun paiement.</p>
                <div v-for="p in payments.data" :key="p.id" class="flex flex-col gap-3 border-t border-sand-200 pt-4">
                    <div class="flex flex-wrap items-center gap-3">
                        <b class="font-display tracking-[.08em]">{{ p.reference }}</b>
                        <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold" :class="badge[p.status]">{{ p.status_label }}</span>
                        <span class="ml-auto font-display text-lg font-extrabold">{{ p.amount }}</span>
                    </div>
                    <div class="text-[15px]">
                        <b class="font-semibold">{{ p.user.name }}</b> <span class="text-muted">· {{ p.user.email }}<template v-if="p.user.phone"> · {{ p.user.phone }}</template></span><br />
                        {{ p.course }} <span class="text-muted">· demandé le {{ p.when }}</span>
                        <template v-if="p.paid"><br /><span class="text-sm text-muted">Payé le {{ p.paid }} · {{ p.method }}<template v-if="p.confirmer"> · confirmé par {{ p.confirmer }}</template><template v-if="p.note"> · {{ p.note }}</template></span></template>
                    </div>
                    <div v-if="p.status === 'pending' && confirming !== p.id" class="flex flex-wrap gap-2">
                        <button type="button" class="btn-primary !py-2" @click="openConfirm(p)"><Check class="size-4" aria-hidden="true" /> Paiement reçu</button>
                        <button type="button" class="btn-secondary !py-2" @click="cancel(p)"><X class="size-4" aria-hidden="true" /> Annuler la demande</button>
                    </div>
                    <form v-if="confirming === p.id" class="flex flex-wrap items-end gap-3 rounded-xl bg-sand-100 p-4" @submit.prevent="confirm(p)">
                        <div class="flex-[1_1_200px]">
                            <label :for="`m-${p.id}`" class="field-label">Moyen de paiement</label>
                            <select :id="`m-${p.id}`" v-model="confirmForm.method" class="field">
                                <option v-for="(label, key) in methods" :key="key" :value="key">{{ label }}</option>
                            </select>
                        </div>
                        <div class="flex-[1_1_180px]">
                            <label :for="`r-${p.id}`" class="field-label">N° de transaction <span class="font-normal text-muted">(facultatif)</span></label>
                            <input :id="`r-${p.id}`" v-model="confirmForm.provider_reference" class="field" placeholder="Reçu, ID Wave…" />
                        </div>
                        <div class="flex gap-2">
                            <button type="submit" class="btn-primary" :disabled="confirmForm.processing">Confirmer et ouvrir le cours</button>
                            <button type="button" class="btn-secondary" @click="confirming = null">Fermer</button>
                        </div>
                    </form>
                </div>
                <Pagination v-if="payments.links.length > 3" :links="payments.links" />
            </section>

            <form class="card flex min-w-0 flex-[1_1_300px] flex-col gap-3 !rounded-[18px] p-5" @submit.prevent="sendGrant">
                <h2 class="flex items-center gap-2 text-lg font-bold"><KeyRound class="size-5 text-brand-600" aria-hidden="true" /> Débloquer un cours</h2>
                <p class="text-sm text-muted">Pour un paiement reçu sans demande en ligne, une bourse ou un accès offert.</p>
                <div>
                    <label for="g-email" class="field-label">E-mail de l’apprenant</label>
                    <input id="g-email" v-model="grant.email" type="email" class="field" required />
                    <p v-if="grant.errors.email" class="field-error">{{ grant.errors.email }}</p>
                </div>
                <div>
                    <label for="g-course" class="field-label">Cours payant</label>
                    <select id="g-course" v-model="grant.course_id" class="field" required>
                        <option value="" disabled>Choisir un cours</option>
                        <option v-for="c in paidCourses" :key="c.id" :value="c.id">{{ c.title }}</option>
                    </select>
                </div>
                <div>
                    <label for="g-method" class="field-label">Moyen de paiement</label>
                    <select id="g-method" v-model="grant.method" class="field">
                        <option v-for="(label, key) in methods" :key="key" :value="key">{{ label }}</option>
                    </select>
                </div>
                <div v-if="grant.method !== 'gratuit'">
                    <label for="g-amount" class="field-label">Montant reçu (FCFA) <span class="font-normal text-muted">(vide = prix du cours)</span></label>
                    <input id="g-amount" v-model="grant.amount" type="number" min="0" class="field" />
                </div>
                <div>
                    <label for="g-note" class="field-label">Note <span class="font-normal text-muted">(facultatif)</span></label>
                    <input id="g-note" v-model="grant.note" class="field" placeholder="N° de reçu, bourse…" />
                </div>
                <button type="submit" class="btn-primary self-start" :disabled="grant.processing">Ouvrir le cours</button>
            </form>
        </div>
    </AdminLayout>
</template>
