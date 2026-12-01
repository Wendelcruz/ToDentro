<script setup lang="ts">
import FlashMessages from '@/components/site/FlashMessages.vue';
import type { SharedData } from '@/types';
import { Link, usePage } from '@inertiajs/vue3';
import { Lock, Menu, X } from 'lucide-vue-next';
import { computed, ref } from 'vue';

const props = defineProps<{ adult?: boolean }>();

const page = usePage<SharedData>();
const user = computed(() => page.props.auth.user);
const open = ref(false);

const links = computed(() => {
    const items: { label: string; href: string; active: boolean }[] = [{ label: 'Eventos', href: route('home'), active: route().current('home') }];
    const role = user.value?.role;
    if (role === 'staff') {
        items.push({ label: 'Portaria', href: route('checkin.index'), active: route().current('checkin.*') });
        return items;
    }
    if (!role || role === 'participant') {
        items.push({ label: 'Para produtores', href: route('producers'), active: route().current('producers') });
    }
    if (role === 'producer' || role === 'admin') {
        items.push({
            label: role === 'admin' ? 'Admin' : 'Painel',
            href: role === 'admin' ? route('admin.dashboard') : route('producer.dashboard'),
            active: route().current('producer.*') || route().current('admin.*') || route().current('checkin.*'),
        });
    }
    if (user.value) {
        items.push({ label: 'Meus ingressos', href: route('tickets.index'), active: route().current('tickets.*') || route().current('orders.*') });
        if (user.value.adult_access || user.value.role === 'admin') {
            items.push({ label: 'Privê +18', href: route('adult.index'), active: route().current('adult.*') });
        }
        items.push({ label: 'Suporte', href: route('support.index'), active: route().current('support.*') });
        items.push({ label: 'Minha conta', href: route('account.edit'), active: route().current('account.*') });
    }
    return items;
});
</script>

<template>
    <div class="flex min-h-screen flex-col">
        <header class="sticky top-0 z-40 border-b bg-background/90 backdrop-blur">
            <div class="mx-auto flex h-16 max-w-6xl items-center justify-between gap-4 px-4">
                <Link :href="props.adult ? route('adult.index') : route('home')" class="flex items-center gap-2 text-lg font-semibold tracking-tight">
                    <img src="/logo.svg" alt="" class="h-8 w-8" />
                    <span>Tô <span class="text-primary">Dentro</span></span>
                    <span v-if="props.adult" class="rounded-full bg-adult/15 px-2 py-0.5 text-xs font-medium text-adult">Privê</span>
                </Link>

                <nav class="hidden items-center gap-1 md:flex" aria-label="Principal">
                    <Link
                        v-for="l in links"
                        :key="l.href"
                        :href="l.href"
                        class="rounded-md px-3 py-2 text-sm transition-colors hover:bg-accent"
                        :class="l.active ? 'text-foreground' : 'text-muted-foreground'"
                    >
                        {{ l.label }}
                    </Link>
                    <template v-if="user">
                        <Link
                            :href="route('logout')"
                            method="post"
                            as="button"
                            class="rounded-md px-3 py-2 text-sm text-muted-foreground hover:bg-accent"
                        >
                            Sair
                        </Link>
                    </template>
                    <template v-else>
                        <Link :href="route('login')" class="rounded-md px-3 py-2 text-sm text-muted-foreground hover:bg-accent">Entrar</Link>
                        <Link
                            :href="route('register')"
                            class="ml-1 rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground hover:opacity-90"
                        >
                            Criar conta
                        </Link>
                    </template>
                </nav>

                <button class="rounded-md p-2 hover:bg-accent md:hidden" :aria-expanded="open" aria-label="Menu" @click="open = !open">
                    <X v-if="open" class="h-5 w-5" />
                    <Menu v-else class="h-5 w-5" />
                </button>
            </div>

            <nav v-if="open" class="border-t px-4 py-3 md:hidden" aria-label="Menu">
                <Link
                    v-for="l in links"
                    :key="l.href"
                    :href="l.href"
                    class="block rounded-md px-3 py-3 text-base hover:bg-accent"
                    @click="open = false"
                >
                    {{ l.label }}
                </Link>
                <Link
                    v-if="user"
                    :href="route('logout')"
                    method="post"
                    as="button"
                    class="block w-full rounded-md px-3 py-3 text-left text-base hover:bg-accent"
                >
                    Sair
                </Link>
                <div v-else class="mt-2 grid grid-cols-2 gap-2">
                    <Link :href="route('login')" class="rounded-md border px-3 py-3 text-center">Entrar</Link>
                    <Link :href="route('register')" class="rounded-md bg-primary px-3 py-3 text-center font-medium text-primary-foreground"
                        >Criar conta</Link
                    >
                </div>
            </nav>

            <div v-if="props.adult" class="border-t border-adult/30 bg-adult/10">
                <div class="mx-auto flex max-w-6xl items-center justify-between gap-3 px-4 py-2 text-sm">
                    <span class="text-adult"
                        >Área exclusiva +18. Nada daqui aparece na área geral, e ela se fecha sozinha após 30 minutos sem uso.</span
                    >
                    <Link
                        :href="route('adult.lock')"
                        method="post"
                        as="button"
                        class="flex shrink-0 items-center gap-1 rounded-md border border-adult/40 px-2 py-1 text-xs text-adult hover:bg-adult/10"
                    >
                        <Lock class="h-3 w-3" /> Fechar área
                    </Link>
                </div>
            </div>
        </header>

        <FlashMessages />

        <main class="mx-auto w-full max-w-6xl flex-1 px-4 py-6 md:py-10">
            <slot />
        </main>

        <footer class="border-t py-8 text-sm text-muted-foreground">
            <div class="mx-auto flex max-w-6xl flex-col gap-3 px-4 md:flex-row md:items-center md:justify-between">
                <span>© {{ new Date().getFullYear() }} Tô Dentro · Eventos pelo Brasil</span>
                <div class="flex flex-wrap gap-4">
                    <Link :href="route('producers')" class="hover:text-foreground">Venda seus ingressos</Link>
                    <Link :href="route('legal.terms')" class="hover:text-foreground">Termos de uso</Link>
                    <Link :href="route('legal.privacy')" class="hover:text-foreground">Privacidade</Link>
                    <Link v-if="user" :href="route('support.index')" class="hover:text-foreground">Suporte</Link>
                </div>
            </div>
        </footer>
    </div>
</template>
