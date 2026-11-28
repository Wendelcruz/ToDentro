<script setup lang="ts">
import SiteLayout from '@/layouts/SiteLayout.vue';
import { money } from '@/lib/format';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { FlaskConical, LoaderCircle } from 'lucide-vue-next';

const props = defineProps<{ order: { id: number; total: number }; event: { title: string } }>();
const form = useForm({});
</script>

<template>
    <Head title="Pagamento de teste" />
    <SiteLayout>
        <div class="mx-auto max-w-md space-y-5 rounded-xl border bg-card p-6 text-center">
            <FlaskConical class="mx-auto h-10 w-10 text-warn" />
            <h1 class="text-xl font-semibold">Pagamento de teste</h1>
            <p class="text-muted-foreground">
                O site está em modo de teste: nenhum dinheiro é cobrado. Em produção, aqui abre a página segura da InfinitePay com Pix e cartão de
                crédito.
            </p>
            <div class="rounded-lg bg-background p-4">
                <p class="text-sm text-muted-foreground">{{ event.title }}</p>
                <p class="text-2xl font-semibold">{{ money(order.total) }}</p>
            </div>
            <button
                class="flex w-full items-center justify-center gap-2 rounded-lg bg-primary py-3 font-medium text-primary-foreground disabled:opacity-50"
                :disabled="form.processing"
                @click="form.post(route('payments.test.confirm', props.order.id))"
            >
                <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin" />
                Simular pagamento aprovado
            </button>
            <Link :href="route('orders.show', order.id)" class="block text-sm text-muted-foreground hover:underline">Voltar ao pedido</Link>
        </div>
    </SiteLayout>
</template>
