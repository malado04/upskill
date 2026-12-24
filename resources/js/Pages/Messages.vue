<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import LearnerLayout from '@/Layouts/LearnerLayout.vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ArrowLeft, Check, CheckCheck, FileText, MessageCircle, MessageSquare, Paperclip, Search, Send, Users, X } from 'lucide-vue-next';
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';

const props = defineProps({
    layout: { type: String, default: 'learner' },
    conversations: Array,
    groups: { type: Array, default: () => [] },
    contacts: Array,
    partner: { type: Object, default: null },
    group: { type: Object, default: null },
    thread: { type: Array, default: () => [] },
});

const base = computed(() => (props.layout === 'admin' ? '/admin/messages' : '/espace/messages'));
const Layout = computed(() => (props.layout === 'admin' ? AdminLayout : LearnerLayout));
const open = computed(() => !!(props.partner || props.group));
const canWrite = computed(() => (props.group ? true : props.partner?.can_reply));

const form = useForm({ recipient_id: props.partner?.id ?? null, group: props.group?.slug ?? null, body: '', file: null });
watch(() => [props.partner?.id, props.group?.slug], () => {
    form.recipient_id = props.partner?.id ?? null;
    form.group = props.group?.slug ?? null;
});
const fileInput = ref(null);
const pickFile = (e) => (form.file = e.target.files[0] ?? null);
const clearFile = () => {
    form.file = null;
    if (fileInput.value) fileInput.value.value = '';
};
const send = () => {
    if (!form.body.trim() && !form.file) return;
    form.post(route('messages.store'), { preserveScroll: true, forceFormData: true, onSuccess: () => { form.reset('body'); clearFile(); } });
};

const start = ref('');
const startConversation = () => start.value && router.get(base.value, { avec: start.value });
const search = ref('');
const match = (name) => name.toLowerCase().includes(search.value.trim().toLowerCase());

// Fil groupé par jour, comme sur WhatsApp
const days = computed(() => {
    const out = [];
    for (const m of props.thread) {
        if (!out.length || out[out.length - 1].day !== m.day) out.push({ day: m.day, items: [] });
        out[out.length - 1].items.push(m);
    }
    return out;
});

const list = ref(null);
const scrollDown = () => nextTick(() => list.value && (list.value.scrollTop = list.value.scrollHeight));
onMounted(scrollDown);
watch(() => props.thread.length, scrollDown);

// Nouveaux messages : on recharge discrètement toutes les 8 secondes
let timer = null;
onMounted(() => {
    timer = setInterval(() => {
        if (document.visibilityState === 'visible' && !form.processing && !form.body) {
            router.reload({ only: ['thread', 'conversations', 'groups', 'unreadMessages'], preserveScroll: true, preserveState: true });
        }
    }, 8000);
});
onBeforeUnmount(() => clearInterval(timer));
</script>

<template>
    <Head title="Messages" />
    <component :is="Layout" title="Messages" breadcrumb="Personnes">
        <div class="flex flex-col gap-5">
            <div v-if="layout !== 'admin'" class="hidden sm:block">
                <h1 class="text-[28px] font-extrabold sm:text-3xl">Messages</h1>
                <p class="text-muted">Vos conversations avec le maître, l’administration et le groupe de chaque classe.</p>
            </div>
            <div class="card flex h-[calc(100vh-190px)] min-h-[520px] overflow-hidden !rounded-[18px]">
                <!-- Liste des conversations -->
                <aside class="flex w-full min-w-0 flex-col border-r border-sand-200 md:w-[340px] md:shrink-0" :class="open ? 'hidden md:flex' : 'flex'">
                    <div class="flex flex-col gap-2 border-b border-sand-200 p-3">
                        <div class="flex items-center gap-2 rounded-xl bg-sand-100 px-3">
                            <Search class="size-4 text-muted" aria-hidden="true" />
                            <label for="msg-search" class="sr-only">Rechercher une conversation</label>
                            <input id="msg-search" v-model="search" type="search" placeholder="Rechercher" class="min-w-0 flex-1 bg-transparent py-2.5 text-[15px] outline-none" />
                        </div>
                        <form v-if="contacts.length" class="flex gap-2" @submit.prevent="startConversation">
                            <label for="start" class="sr-only">Nouvelle conversation</label>
                            <select id="start" v-model="start" class="field !py-2 text-sm">
                                <option value="">Nouvelle conversation…</option>
                                <option v-for="c in contacts" :key="c.id" :value="c.id">{{ c.name }} · {{ c.role }}</option>
                            </select>
                            <button type="submit" class="btn-primary !px-3.5" :disabled="!start">Écrire</button>
                        </form>
                    </div>
                    <div class="flex-1 overflow-y-auto">
                        <p v-if="groups.length" class="px-4 pt-3 pb-1 text-xs font-bold tracking-wide text-muted uppercase">Groupes de classe</p>
                        <Link
                            v-for="g in groups.filter((g) => match(g.name))"
                            :key="g.slug"
                            :href="`${base}?classe=${g.slug}`"
                            preserve-scroll
                            class="flex items-center gap-3 px-4 py-3 text-ink"
                            :class="group?.slug === g.slug ? 'bg-brand-50' : 'hover:bg-sand-50'"
                        >
                            <span class="flex size-11 shrink-0 items-center justify-center rounded-full bg-brand-600 text-white"><Users class="size-5" aria-hidden="true" /></span>
                            <span class="flex min-w-0 flex-1 flex-col">
                                <span class="flex justify-between gap-2"><b class="truncate text-[15px] font-semibold">{{ g.name }}</b><span class="shrink-0 text-xs text-muted">{{ g.when }}</span></span>
                                <span class="truncate text-[13px] text-muted">{{ g.last }}</span>
                            </span>
                            <span v-if="g.unread" class="flex min-w-6 items-center justify-center rounded-full bg-[#25D366] px-1.5 py-0.5 text-xs font-bold text-white">{{ g.unread }}</span>
                        </Link>
                        <p class="px-4 pt-3 pb-1 text-xs font-bold tracking-wide text-muted uppercase">Discussions</p>
                        <p v-if="!conversations.length" class="px-4 py-2 text-sm text-muted">Aucune discussion pour l’instant.</p>
                        <Link
                            v-for="c in conversations.filter((c) => match(c.name))"
                            :key="c.id"
                            :href="`${base}?avec=${c.id}`"
                            preserve-scroll
                            class="flex items-center gap-3 px-4 py-3 text-ink"
                            :class="partner?.id === c.id ? 'bg-brand-50' : 'hover:bg-sand-50'"
                        >
                            <span class="flex size-11 shrink-0 items-center justify-center rounded-full bg-amber-100 text-sm font-bold text-amber-700">{{ c.initials }}</span>
                            <span class="flex min-w-0 flex-1 flex-col">
                                <span class="flex justify-between gap-2"><b class="truncate text-[15px] font-semibold">{{ c.name }}</b><span class="shrink-0 text-xs text-muted">{{ c.when }}</span></span>
                                <span class="truncate text-[13px] text-muted">{{ c.last }}</span>
                            </span>
                            <span v-if="c.unread" class="flex min-w-6 items-center justify-center rounded-full bg-[#25D366] px-1.5 py-0.5 text-xs font-bold text-white">{{ c.unread }}</span>
                        </Link>
                    </div>
                </aside>

                <!-- Conversation ouverte -->
                <section class="min-w-0 flex-1 flex-col" :class="open ? 'flex' : 'hidden md:flex'">
                    <template v-if="open">
                        <header class="flex items-center gap-3 border-b border-sand-200 bg-white px-4 py-3">
                            <Link :href="base" class="flex size-10 items-center justify-center rounded-lg hover:bg-sand-100 md:hidden" aria-label="Retour aux conversations"><ArrowLeft class="size-5" /></Link>
                            <template v-if="group">
                                <span class="flex size-10 items-center justify-center rounded-full bg-brand-600 text-white"><Users class="size-5" aria-hidden="true" /></span>
                                <span class="flex min-w-0 flex-col"><b class="truncate font-semibold">{{ group.name }}</b><span class="text-[13px] text-muted">Groupe de la classe · {{ group.members }} membres<template v-if="group.teacher"> · {{ group.teacher }}</template></span></span>
                            </template>
                            <template v-else>
                                <span class="flex size-10 items-center justify-center rounded-full bg-brand-50 text-sm font-bold text-brand-700">{{ partner.initials }}</span>
                                <span class="flex min-w-0 flex-col"><b class="truncate font-semibold">{{ partner.name }}</b><span class="text-[13px] text-muted">{{ partner.role }}</span></span>
                                <a v-if="partner.whatsapp" :href="partner.whatsapp" target="_blank" rel="noopener" class="ml-auto flex min-h-10 items-center gap-1.5 rounded-lg bg-[#25D366] px-3 text-sm font-semibold text-[#0B3D22]"><MessageCircle class="size-4" aria-hidden="true" /> WhatsApp</a>
                            </template>
                        </header>

                        <div ref="list" class="flex flex-1 flex-col gap-1.5 overflow-y-auto bg-[#EFEAE2] px-4 py-4 sm:px-8" aria-live="polite">
                            <p v-if="!thread.length" class="m-auto rounded-xl bg-white/80 px-4 py-2 text-sm text-muted">{{ group ? 'Lancez la discussion avec la classe.' : 'Écrivez votre premier message.' }}</p>
                            <template v-for="d in days" :key="d.day">
                                <span class="my-2 self-center rounded-lg bg-white/90 px-3 py-1 text-xs font-semibold text-muted shadow-sm">{{ d.day }}</span>
                                <div
                                    v-for="m in d.items"
                                    :key="m.id"
                                    class="flex max-w-[80%] flex-col gap-1 rounded-xl px-3 py-2 text-[15px] shadow-sm"
                                    :class="m.mine ? 'self-end rounded-tr-sm bg-[#D9FDD3]' : 'self-start rounded-tl-sm bg-white'"
                                >
                                    <span v-if="m.author && !m.mine" class="text-[13px] font-bold" :class="m.teacher ? 'text-brand-600' : 'text-[#B5651D]'">{{ m.author }}<template v-if="m.teacher"> · maître</template></span>
                                    <template v-if="m.file">
                                        <a v-if="m.file.image" :href="m.file.url" target="_blank" rel="noopener"><img :src="m.file.url" :alt="m.file.name" class="max-h-64 rounded-lg object-cover" loading="lazy" /></a>
                                        <audio v-else-if="m.file.audio" :src="m.file.url" controls class="max-w-full" />
                                        <a v-else :href="m.file.url" target="_blank" rel="noopener" class="flex items-center gap-2.5 rounded-lg bg-black/5 px-3 py-2.5 hover:bg-black/10">
                                            <FileText class="size-6 shrink-0 text-brand-600" aria-hidden="true" />
                                            <span class="flex min-w-0 flex-col"><b class="truncate text-sm font-semibold">{{ m.file.name }}</b><span class="text-xs text-muted">{{ m.file.size }}</span></span>
                                        </a>
                                    </template>
                                    <p v-if="m.body" class="whitespace-pre-line break-words">{{ m.body }}</p>
                                    <span class="flex items-center justify-end gap-1 self-end text-[11px] text-muted">
                                        {{ m.time }}
                                        <template v-if="m.mine && m.read !== null">
                                            <CheckCheck v-if="m.read" class="size-4 text-[#53BDEB]" aria-label="Lu" />
                                            <Check v-else class="size-4" aria-label="Envoyé" />
                                        </template>
                                        <span v-if="m.mine && m.seen_by" class="ml-1">· vu par {{ m.seen_by }}</span>
                                    </span>
                                </div>
                            </template>
                        </div>

                        <form v-if="canWrite" class="flex flex-col gap-2 border-t border-sand-200 bg-[#F0F2F5] px-3 py-2.5" @submit.prevent="send">
                            <div v-if="form.file" class="flex items-center gap-2 rounded-lg bg-white px-3 py-2 text-sm">
                                <Paperclip class="size-4 text-muted" aria-hidden="true" /><span class="min-w-0 flex-1 truncate">{{ form.file.name }}</span>
                                <button type="button" class="flex size-8 items-center justify-center rounded-lg hover:bg-sand-100" aria-label="Retirer le fichier" @click="clearFile"><X class="size-4" /></button>
                            </div>
                            <p v-if="form.errors.file || form.errors.body" class="field-error">{{ form.errors.file || form.errors.body }}</p>
                            <div class="flex items-end gap-2">
                                <label class="flex size-11 shrink-0 cursor-pointer items-center justify-center rounded-full text-muted hover:bg-white" title="Joindre une photo ou un fichier">
                                    <Paperclip class="size-5" aria-hidden="true" />
                                    <span class="sr-only">Joindre une photo ou un fichier</span>
                                    <input ref="fileInput" type="file" class="hidden" accept="image/*,.pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt,audio/*" @change="pickFile" />
                                </label>
                                <label for="body" class="sr-only">Votre message</label>
                                <textarea id="body" v-model="form.body" rows="1" maxlength="4000" class="max-h-32 min-h-11 flex-1 resize-none rounded-3xl border-0 bg-white px-4 py-2.5 text-[15px] outline-none" placeholder="Écrire un message" @keydown.enter.exact.prevent="send" />
                                <button type="submit" class="flex size-11 shrink-0 items-center justify-center rounded-full bg-brand-600 text-white disabled:opacity-50" :disabled="form.processing || (!form.body.trim() && !form.file)" aria-label="Envoyer"><Send class="size-5" /></button>
                            </div>
                        </form>
                        <p v-else class="border-t border-sand-200 p-4 text-sm text-muted">Vous ne pouvez plus répondre à cette personne.</p>
                    </template>
                    <div v-else class="m-auto flex flex-col items-center gap-2 p-8 text-center text-muted">
                        <MessageSquare class="size-10" aria-hidden="true" />
                        Choisissez une discussion ou le groupe d’une classe.
                    </div>
                </section>
            </div>
        </div>
    </component>
</template>
