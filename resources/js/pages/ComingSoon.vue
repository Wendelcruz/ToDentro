<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
</script>

<template>
    <Head title="Em breve" />
    <main class="flex min-h-screen flex-col items-center justify-center bg-[#0e0c12] px-6 text-center text-[#f3eff7]">
        <img src="/logo.svg" alt="" class="mb-8 h-16 w-16" />
        <h1 class="text-4xl font-semibold tracking-tight sm:text-5xl">Tô <span class="text-[#f5c451]">Dentro</span></h1>
        <p class="mt-4 max-w-md text-lg text-[#a39cae]">Ingressos para os melhores eventos, direto no seu celular.</p>
        <span class="mt-10 inline-flex items-center gap-2 rounded-full border border-[#2f2939] bg-[#1b1722] px-5 py-2 text-sm text-[#f5c451]">
            <span class="h-2 w-2 animate-pulse rounded-full bg-[#f5c451]"></span>
            Em breve
        </span>
    </main>
</template>
