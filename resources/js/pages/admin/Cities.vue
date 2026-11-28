<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import PanelLayout from '@/layouts/PanelLayout.vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { X } from 'lucide-vue-next';
import { reactive } from 'vue';

const props = defineProps<{
    cities: { id: number; name: string; state: string; active: boolean; regions: { id: number; name: string; events: number }[] }[];
}>();

const cityForm = useForm({ name: '', state: 'MG' });
const regionNames = reactive<Record<number, string>>(Object.fromEntries(props.cities.map((c) => [c.id, ''])));

function addRegion(cityId: number) {
    const name = regionNames[cityId]?.trim();
    if (!name) return;
    router.post(route('admin.regions.store', cityId), { name }, { preserveScroll: true, onSuccess: () => (regionNames[cityId] = '') });
}
function toggle(c: { id: number; name: string; active: boolean }) {
    const msg = c.active ? `Desativar ${c.name}? Os eventos de lá deixam de aparecer.` : `Ativar ${c.name}? Ela passa a aparecer no site.`;
    if (confirm(msg)) router.post(route('admin.cities.toggle', c.id), {}, { preserveScroll: true });
}
</script>

<template>
    <Head title="Cidades" />
    <PanelLayout title="Cidades e regiões">
        <div class="grid gap-6 lg:grid-cols-[1fr_320px]">
            <div class="space-y-4">
                <section v-for="c in cities" :key="c.id" class="rounded-xl border bg-card p-5">
                    <div class="mb-3 flex items-center justify-between gap-3">
                        <h2 class="font-semibold">{{ c.name }} / {{ c.state }}</h2>
                        <button
                            class="rounded-md border px-3 py-1 text-sm"
                            :class="c.active ? 'border-ok/50 text-ok' : 'text-muted-foreground'"
                            @click="toggle(c)"
                        >
                            {{ c.active ? 'Ativa' : 'Desativada' }}
                        </button>
                    </div>
                    <div class="mb-3 flex flex-wrap gap-2">
                        <span v-for="r in c.regions" :key="r.id" class="flex items-center gap-1 rounded-full border px-3 py-1 text-sm">
                            {{ r.name }}
                            <span v-if="r.events" class="text-xs text-muted-foreground">({{ r.events }})</span>
                            <button
                                v-else
                                class="text-muted-foreground hover:text-destructive"
                                title="Remover"
                                @click="router.delete(route('admin.regions.destroy', r.id), { preserveScroll: true })"
                            >
                                <X class="h-3 w-3" />
                            </button>
                        </span>
                    </div>
                    <form class="flex gap-2" @submit.prevent="addRegion(c.id)">
                        <input
                            v-model="regionNames[c.id]"
                            placeholder="Nova região"
                            class="h-9 flex-1 rounded-md border bg-background px-3 text-sm"
                        />
                        <button class="rounded-md border px-3 text-sm hover:bg-accent">Adicionar</button>
                    </form>
                </section>
            </div>

            <form
                class="h-fit space-y-4 rounded-xl border bg-card p-5"
                @submit.prevent="cityForm.post(route('admin.cities.store'), { preserveScroll: true, onSuccess: () => cityForm.reset('name') })"
            >
                <h2 class="font-semibold">Nova cidade</h2>
                <label class="block text-sm">
                    Nome
                    <input v-model="cityForm.name" class="mt-1 h-10 w-full rounded-md border bg-background px-3" required />
                    <InputError :message="cityForm.errors.name" />
                </label>
                <label class="block text-sm">
                    UF
                    <input v-model="cityForm.state" maxlength="2" class="mt-1 h-10 w-20 rounded-md border bg-background px-3 uppercase" required />
                    <InputError :message="cityForm.errors.state" />
                </label>
                <p class="text-xs text-muted-foreground">A cidade entra desativada. Ative quando for lançar lá.</p>
                <button
                    :disabled="cityForm.processing"
                    class="w-full rounded-lg bg-primary py-2.5 font-medium text-primary-foreground disabled:opacity-50"
                >
                    Adicionar
                </button>
            </form>
        </div>
    </PanelLayout>
</template>
