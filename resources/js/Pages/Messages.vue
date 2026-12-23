<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import LearnerLayout from '@/Layouts/LearnerLayout.vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { MessageCircle, MessageSquare, Send } from 'lucide-vue-next';
import { computed, nextTick, onMounted, ref, watch } from 'vue';

const props = defineProps({
    layout: { type: String, default: 'learner' },
    conversations: Array,
    contacts: Array,
    partner: { type: Object, default: null },
    thread: { type: Array, default: () => [] },
});

const base = computed(() => (props.layout === 'admin' ? '/admin/messages' : '/espace/messages'));
const Layout = computed(() => (props.layout === 'admin' ? AdminLayout : LearnerLayout));
const form = useForm({ recipient_id: props.partner?.id ?? null, body: '' });
const send = () => form.post(route('messages.store'), { preserveScroll: true, onSuccess: () => form.reset('body') });
const start = ref('');
const startConversation = () => start.value && router.get(base.value, { avec: start.value });

const list = ref(null);
const scrollDown = () => nextTick(() => list.value && (list.value.scrollTop = list.value.scrollHeight));
onMounted(scrollDown);
watch(() => props.thread.length, scrollDown);
watch(() => props.partner?.id, (id) => (form.recipient_id = id ?? null));
</script>

<template>
    <Head title="Messages" />
    <component :is="Layout" title="Messages" breadcrumb="Personnes">
        <div class="flex flex-col gap-5">
            <div v-if="layout !== 'admin'">
                <h1 class="text-[28px] font-extrabold sm:text-3xl">Messages</h1>
                <p class="text-muted">Écrivez à votre maître ou à l’administration. Les réponses arrivent ici.</p>
            </div>
            <div class="flex flex-wrap items-stretch gap-5">
                <aside class="card flex min-w-0 flex-[1_1_260px] flex-col gap-1 !rounded-[18px] p-3 lg:max-w-[340px]">
                    <form v-if="contacts.length" class="flex gap-2 p-1 pb-3" @submit.prevent="startConversation">
                        <label for="start" class="sr-only">Nouvelle conversation</label>
                        <select id="start" v-model="start" class="field !py-2.5 text-sm">
                            <option value="">Nouvelle conversation…</option>
                            <option v-for="c in contacts" :key="c.id" :value="c.id">{{ c.name }} · {{ c.role }}</option>
                        </select>
                        <button type="submit" class="btn-primary !px-3.5" :disabled="!start">Écrire</button>
                    </form>
                    <p v-if="!conversations.length" class="p-3 text-sm text-muted">Aucune conversation pour l’instant.</p>
                    <Link
                        v-for="c in conversations"
                        :key="c.id"
                        :href="`${base}?avec=${c.id}`"
                        preserve-scroll
                        class="flex items-center gap-3 rounded-xl p-3 text-ink"
                        :class="partner?.id === c.id ? 'bg-brand-50' : 'hover:bg-sand-100'"
                    >
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-amber-100 text-sm font-bold text-amber-700">{{ c.initials }}</span>
                        <span class="flex min-w-0 flex-1 flex-col">
                            <span class="flex justify-between gap-2"><b class="truncate text-[15px] font-semibold">{{ c.name }}</b><span class="shrink-0 text-xs text-muted">{{ c.when }}</span></span>
                            <span class="truncate text-[13px] text-muted">{{ c.last }}</span>
                        </span>
                        <span v-if="c.unread" class="rounded-full bg-amber-500 px-2 py-0.5 text-xs font-bold text-ink">{{ c.unread }}</span>
                    </Link>
                </aside>

                <section class="card flex min-h-[460px] min-w-0 flex-[2_1_420px] flex-col !rounded-[18px]">
                    <template v-if="partner">
                        <header class="flex items-center gap-3 border-b border-sand-200 px-5 py-4">
                            <span class="flex size-10 items-center justify-center rounded-full bg-brand-50 text-sm font-bold text-brand-700">{{ partner.initials }}</span>
                            <span class="flex flex-col"><b class="font-semibold">{{ partner.name }}</b><span class="text-[13px] text-muted">{{ partner.role }}</span></span>
                            <a v-if="partner.whatsapp" :href="partner.whatsapp" target="_blank" rel="noopener" class="ml-auto flex min-h-10 items-center gap-1.5 rounded-lg bg-[#25D366] px-3 text-sm font-semibold text-[#0B3D22]"><MessageCircle class="size-4" aria-hidden="true" /> WhatsApp</a>
                        </header>
                        <div ref="list" class="flex max-h-[520px] flex-1 flex-col gap-2.5 overflow-y-auto px-5 py-4" aria-live="polite">
                            <p v-if="!thread.length" class="m-auto text-sm text-muted">Écrivez votre premier message.</p>
                            <div
                                v-for="m in thread"
                                :key="m.id"
                                class="max-w-[78%] rounded-2xl px-4 py-2.5 text-[15px]"
                                :class="m.mine ? 'self-end bg-brand-600 text-white' : 'self-start bg-sand-100'"
                            >
                                <p class="whitespace-pre-line">{{ m.body }}</p>
                                <span class="mt-1 block text-xs" :class="m.mine ? 'text-brand-100' : 'text-muted'">{{ m.when }}<template v-if="m.course"> · {{ m.course }}</template></span>
                            </div>
                        </div>
                        <form v-if="partner.can_reply" class="flex items-end gap-2.5 border-t border-sand-200 p-4" @submit.prevent="send">
                            <label for="body" class="sr-only">Votre message</label>
                            <textarea id="body" v-model="form.body" rows="2" maxlength="4000" class="field flex-1" placeholder="Votre message…" required @keydown.enter.ctrl.prevent="send" />
                            <button type="submit" class="btn-primary" :disabled="form.processing || !form.body.trim()"><Send class="size-4" aria-hidden="true" /> Envoyer</button>
                        </form>
                        <p v-else class="border-t border-sand-200 p-4 text-sm text-muted">Vous ne pouvez plus répondre à cette personne.</p>
                    </template>
                    <div v-else class="m-auto flex flex-col items-center gap-2 p-8 text-center text-muted">
                        <MessageSquare class="size-10" aria-hidden="true" />
                        Choisissez une conversation ou écrivez à quelqu’un.
                    </div>
                </section>
            </div>
        </div>
    </component>
</template>
