<script setup lang="ts">
import SiteLayout from '@/layouts/SiteLayout.vue';
import type { SharedData } from '@/types';
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps<{ title?: string }>();
const page = usePage<SharedData>();
const role = computed(() => page.props.auth.user?.role);

const tabs = computed(() => {
    const t: { label: string; href: string; active: boolean }[] = [];
    if (role.value === 'admin') {
        t.push(
            { label: 'Visão geral', href: route('admin.dashboard'), active: route().current('admin.dashboard') },
            { label: 'Usuários', href: route('admin.users'), active: route().current('admin.users') },
            { label: 'Contatos', href: route('admin.leads'), active: route().current('admin.leads') },
            { label: 'Cidades', href: route('admin.cities'), active: route().current('admin.cities') },
            { label: 'Repasses', href: route('admin.payouts'), active: route().current('admin.payouts') },
            { label: 'Estornos', href: route('admin.refunds'), active: route().current('admin.refunds') },
            { label: 'Faturas', href: route('admin.fees'), active: route().current('admin.fees') },
        );
    }
    t.push(
        {
            label: role.value === 'admin' ? 'Meus eventos' : 'Eventos',
            href: route('producer.dashboard'),
            active: route().current('producer.dashboard') || route().current('producer.events.*'),
        },
        { label: 'Financeiro', href: route('producer.finance'), active: route().current('producer.finance') },
        { label: 'Taxas e estornos', href: route('producer.fees'), active: route().current('producer.fees') },
        { label: 'Convites +18', href: route('producer.invites'), active: route().current('producer.invites') },
    );
    if (role.value === 'producer') {
        t.push({ label: 'Equipe', href: route('producer.staff'), active: route().current('producer.staff') });
    }
    t.push({ label: 'Portaria', href: route('checkin.index'), active: route().current('checkin.*') });
    if (role.value === 'admin') {
        t.push({ label: 'Suporte', href: route('support.index'), active: route().current('support.*') });
    }
    return t;
});
</script>

<template>
    <SiteLayout>
        <nav class="-mx-4 mb-6 flex gap-1 overflow-x-auto border-b px-4" aria-label="Painel">
            <Link
                v-for="t in tabs"
                :key="t.href"
                :href="t.href"
                class="shrink-0 border-b-2 px-3 py-2.5 text-sm transition-colors"
                :class="t.active ? 'border-primary text-foreground' : 'border-transparent text-muted-foreground hover:text-foreground'"
            >
                {{ t.label }}
            </Link>
        </nav>
        <h1 v-if="props.title" class="mb-6 text-3xl font-semibold tracking-tight">{{ props.title }}</h1>
        <slot />
    </SiteLayout>
</template>
