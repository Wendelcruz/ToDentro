<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import PanelLayout from '@/layouts/PanelLayout.vue';
import { Head, router, useForm } from '@inertiajs/vue3';

defineProps<{ staff: { id: number; name: string; email: string; created_at: string }[] }>();

const form = useForm({ name: '', email: '', password: '' });
function remove(id: number, name: string) {
    if (confirm(`Remover o acesso de ${name}?`)) router.delete(route('producer.staff.destroy', id), { preserveScroll: true });
}
const input = 'mt-1 h-10 w-full rounded-md border bg-background px-3';
</script>

<template>
    <Head title="Equipe de portaria" />
    <PanelLayout title="Equipe de portaria">
        <div class="grid gap-6 lg:grid-cols-[1fr_340px]">
            <section>
                <p class="mb-3 text-sm text-muted-foreground">
                    A equipe entra com e-mail e senha e só consegue ler ingressos dos seus eventos. Vê apenas nome, tipo e parte do CPF.
                </p>
                <div v-if="!staff.length" class="rounded-xl border border-dashed px-6 py-10 text-center text-muted-foreground">
                    Nenhum acesso criado.
                </div>
                <div v-else class="divide-y rounded-xl border bg-card">
                    <div v-for="s in staff" :key="s.id" class="flex items-center justify-between gap-3 p-4">
                        <div>
                            <p class="font-medium">{{ s.name }}</p>
                            <p class="text-sm text-muted-foreground">{{ s.email }}</p>
                        </div>
                        <button class="text-sm text-destructive hover:underline" @click="remove(s.id, s.name)">Remover</button>
                    </div>
                </div>
            </section>

            <form
                class="h-fit space-y-4 rounded-xl border bg-card p-5"
                @submit.prevent="form.post(route('producer.staff.store'), { preserveScroll: true, onSuccess: () => form.reset() })"
            >
                <h2 class="font-semibold">Novo acesso</h2>
                <label class="block text-sm">
                    Nome
                    <input v-model="form.name" :class="input" required />
                    <InputError :message="form.errors.name" />
                </label>
                <label class="block text-sm">
                    E-mail
                    <input v-model="form.email" type="email" :class="input" required />
                    <InputError :message="form.errors.email" />
                </label>
                <label class="block text-sm">
                    Senha <span class="text-muted-foreground">(mínimo 8 caracteres)</span>
                    <input v-model="form.password" type="text" autocomplete="off" :class="input" required />
                    <InputError :message="form.errors.password" />
                </label>
                <button
                    :disabled="form.processing"
                    class="w-full rounded-lg bg-primary py-2.5 font-medium text-primary-foreground disabled:opacity-50"
                >
                    Criar acesso
                </button>
            </form>
        </div>
    </PanelLayout>
</template>
