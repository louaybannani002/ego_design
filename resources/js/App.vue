<script setup>
import { RouterLink, RouterView, useRoute } from 'vue-router';
import { computed } from 'vue';

const route = useRoute();
const onCustomizer = computed(() => route.name === 'customize');
</script>

<template>
    <div class="flex min-h-screen flex-col bg-cream">
        <header class="sticky top-0 z-40 border-b border-stone-200/70 bg-cream/85 backdrop-blur">
            <nav class="mx-auto flex max-w-6xl items-center justify-between px-4 py-3 sm:px-6">
                <RouterLink to="/" class="flex items-baseline gap-1 text-xl font-bold tracking-tight text-ink">
                    EGO<span class="text-accent">.</span><span class="text-sm font-medium text-stone-500">design</span>
                </RouterLink>
                <div class="flex items-center gap-5 text-sm font-medium text-stone-600">
                    <RouterLink to="/" class="hidden hover:text-ink sm:block">Home</RouterLink>
                    <RouterLink
                        to="/customize"
                        class="rounded-full bg-ink px-4 py-2 text-cream transition hover:bg-stone-700"
                    >
                        Design yours
                    </RouterLink>
                </div>
            </nav>
        </header>

        <main class="flex-1">
            <RouterView />
        </main>

        <footer v-if="!onCustomizer" class="border-t border-stone-200 bg-white">
            <div class="mx-auto flex max-w-6xl flex-col gap-3 px-4 py-8 text-sm text-stone-500 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                <p>EGO Design — custom sneakers, hand-finished in Tunisia 🇹🇳</p>
                <p>Cash on delivery, everywhere in Tunisia · contact@egodesign.tn</p>
            </div>
        </footer>
    </div>
</template>
