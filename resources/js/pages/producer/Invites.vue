<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import PanelLayout from '@/layouts/PanelLayout.vue';
import { dateTime } from '@/lib/format';
import { Head, useForm } from '@inertiajs/vue3';
import { Check, Copy, MessageCircle } from 'lucide-vue-next';
import { ref } from 'vue';

defineProps<{
    invites: {
        id: number;
        code: string;
        url: string;
        uses: number;
        max_uses: number;
        expires_at: string | null;
        expired: boolean;
        note: string | null;
    }[];
    members: number;
}>();

const form = useForm({ max_uses: 1, days: 7, note: '' });
const copied = ref<number | null>(null);

async function copy(id: number, url: string) {
    await navigator.clipboard.writeText(url);
    copied.value = id;
    setTimeout(() => (copied.value = null), 1500);
}
const whatsapp = (url: string) =>
    `https://wa.me/?text=${encodeURIComponent(`Você recebeu um convite exclusivo para o Tô Dentro Privê (+18): ${url}`)}`;
const input = 'mt-1 h-10 w-full rounded-md border bg-background px-3';
</script>

<template>
    <Head title="Convites +18" />
    <PanelLayout title="Convites para a área +18">
        <div class="grid gap-6 lg:grid-cols-[1fr_340px]">
            <section class="space-y-3">
                <p class="text-sm text-muted-foreground">{{ members }} pessoa(s) entraram na área +18 com seus convites.</p>
                <div v-if="!invites.length" class="rounded-xl border border-dashed px-6 py-10 text-center text-muted-foreground">
                    Nenhum convite criado.
                </div>
                <div v-else class="divide-y rounded-xl border bg-card">
                    <div
                        v-for="i in invites"
                        :key="i.id"
                        class="flex flex-wrap items-center gap-3 p-4"
                        :class="i.expired || i.uses >= i.max_uses ? 'opacity-50' : ''"
                    >
                        <div class="min-w-0 flex-1">
                            <p class="font-mono font-semibold tracking-widest">{{ i.code }}</p>
                            <p class="text-sm text-muted-foreground">
                                {{ i.uses }}/{{ i.max_uses }} usos ·
                                {{ i.expires_at ? (i.expired ? 'expirou' : `vale até ${dateTime(i.expires_at)}`) : 'sem validade' }}
                                <template v-if="i.note"> · {{ i.note }}</template>
                            </p>
                        </div>
                        <template v-if="!i.expired && i.uses < i.max_uses">
                            <button class="flex items-center gap-1 rounded-md border px-3 py-1.5 text-sm hover:bg-accent" @click="copy(i.id, i.url)">
                                <Check v-if="copied === i.id" class="h-4 w-4 text-ok" />
                                <Copy v-else class="h-4 w-4" />
                                {{ copied === i.id ? 'Copiado' : 'Copiar link' }}
                            </button>
                            <a
                                :href="whatsapp(i.url)"
                                target="_blank"
                                rel="noopener"
                                class="flex items-center gap-1 rounded-md border px-3 py-1.5 text-sm text-ok hover:bg-accent"
                            >
                                <MessageCircle class="h-4 w-4" /> WhatsApp
                            </a>
                        </template>
                    </div>
                </div>
            </section>

            <form
                class="h-fit space-y-4 rounded-xl border bg-card p-5"
                @submit.prevent="form.post(route('producer.invites.store'), { preserveScroll: true })"
            >
                <h2 class="font-semibold">Novo convite</h2>
                <label class="block text-sm">
                    Quantas pessoas podem usar
                    <input v-model.number="form.max_uses" type="number" min="1" max="1000" :class="input" />
                    <InputError :message="form.errors.max_uses" />
                </label>
                <label class="block text-sm">
                    Validade
                    <select v-model.number="form.days" :class="input">
                        <option :value="1">1 dia</option>
                        <option :value="7">7 dias</option>
                        <option :value="30">30 dias</option>
                        <option :value="0">Sem validade</option>
                    </select>
                </label>
                <label class="block text-sm">
                    Anotação <span class="text-muted-foreground">(só você vê)</span>
                    <input v-model="form.note" maxlength="160" :class="input" placeholder="Ex.: grupo do WhatsApp" />
                </label>
                <button :disabled="form.processing" class="w-full rounded-lg bg-adult py-2.5 font-medium text-white disabled:opacity-50">
                    Criar convite
                </button>
            </form>
        </div>
    </PanelLayout>
</template>
