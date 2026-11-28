<script setup lang="ts">
import FlashMessages from '@/components/site/FlashMessages.vue';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Link } from '@inertiajs/vue3';

defineProps<{
    title?: string;
    description?: string;
}>();
</script>

<template>
    <div class="flex min-h-svh flex-col items-center justify-center gap-6 bg-background p-4 md:p-10">
        <div class="flex w-full max-w-lg flex-col gap-6">
            <Link :href="route('home')" class="flex items-center gap-2 self-center text-lg font-semibold">
                <img src="/logo.svg" alt="" class="h-9 w-9" />
                <span>Tô <span class="text-primary">Dentro</span></span>
            </Link>

            <FlashMessages />

            <Card class="rounded-xl">
                <CardHeader class="px-6 pb-0 pt-8 text-center sm:px-10">
                    <CardTitle class="text-xl">{{ title }}</CardTitle>
                    <CardDescription>
                        {{ description }}
                    </CardDescription>
                </CardHeader>
                <CardContent class="px-6 py-8 sm:px-10">
                    <slot />
                </CardContent>
            </Card>
        </div>
    </div>
</template>
