<script setup>
import { onMounted, ref } from 'vue';
import { RouterLink } from 'vue-router';
import ShoeViewer from '../components/ShoeViewer.vue';
import { createDesignCanvas, drawDesign, defaultSettings } from '../lib/designTexture';

const designCanvas = createDesignCanvas();
const designVersion = ref(0);

// Demo artwork for the hero shoe: a moody monochrome graphic drawn
// procedurally so the landing page needs no external assets.
function demoArtwork() {
    const art = document.createElement('canvas');
    art.width = art.height = 512;
    const ctx = art.getContext('2d');

    const smoke = ctx.createRadialGradient(256, 280, 30, 256, 280, 250);
    smoke.addColorStop(0, 'rgba(25,22,20,0.85)');
    smoke.addColorStop(0.6, 'rgba(45,40,38,0.35)');
    smoke.addColorStop(1, 'rgba(45,40,38,0)');
    ctx.fillStyle = smoke;
    ctx.fillRect(0, 0, 512, 512);

    ctx.fillStyle = 'rgba(250,248,244,0.95)';
    ctx.font = '700 64px "Instrument Sans", sans-serif';
    ctx.textAlign = 'center';
    ctx.fillText('EGO', 256, 268);
    ctx.font = '500 26px "Instrument Sans", sans-serif';
    ctx.letterSpacing = '8px';
    ctx.fillText('BY ORDER OF', 256, 208);
    ctx.fillStyle = 'rgba(200,64,26,0.9)';
    ctx.fillRect(176, 290, 160, 4);
    return art;
}

onMounted(() => {
    const art = demoArtwork();
    const image = new Image();
    image.onload = () => {
        drawDesign(designCanvas, image, { ...defaultSettings(), scale: 0.75, fade: true });
        designVersion.value++;
    };
    image.src = art.toDataURL();
});

const steps = [
    {
        title: 'Pick your canvas',
        text: 'Every pair starts from the icon: an Air Force 1 style triple-white sneaker, premium leather, hand-finished.',
    },
    {
        title: 'Make it yours',
        text: 'Upload any image — Itachi, Thomas Shelby, your club\'s legend — or generate artwork with AI. Place it, scale it, fade it into the leather.',
    },
    {
        title: 'Spin it. Approve it. Wear it.',
        text: 'Inspect your design on a real-time 3D model from every angle. Confirm, and we print and ship it to your door, cash on delivery.',
    },
];
</script>

<template>
    <div>
        <!-- Hero -->
        <section class="relative overflow-hidden bg-ink text-cream">
            <div class="mx-auto grid max-w-6xl gap-8 px-4 py-14 sm:px-6 lg:grid-cols-2 lg:items-center lg:py-20">
                <div>
                    <p class="mb-4 inline-block rounded-full border border-stone-600 px-3 py-1 text-xs font-semibold tracking-widest text-stone-300 uppercase">
                        Made in Tunisia · Cash on delivery
                    </p>
                    <h1 class="text-4xl leading-tight font-bold sm:text-5xl">
                        One shoe.<br />
                        <span class="text-accent">Infinite</span> stories.
                    </h1>
                    <p class="mt-5 max-w-md text-lg text-stone-300">
                        Design your own AF1-style sneaker in 3D. Upload any artwork or create it with AI,
                        see it on the shoe from every angle — then we make it real.
                    </p>
                    <div class="mt-8 flex flex-wrap items-center gap-4">
                        <RouterLink
                            to="/customize"
                            class="rounded-full bg-accent px-7 py-3.5 text-base font-semibold text-white shadow-lg shadow-accent/30 transition hover:brightness-110"
                        >
                            Start designing →
                        </RouterLink>
                        <p class="text-sm text-stone-400">189 TND / pair · free delivery</p>
                    </div>
                </div>
                <div class="h-80 sm:h-96 lg:h-[460px]">
                    <ShoeViewer :design-canvas="designCanvas" :design-version="designVersion" auto-rotate />
                </div>
            </div>
        </section>

        <!-- How it works -->
        <section class="mx-auto max-w-6xl px-4 py-16 sm:px-6">
            <h2 class="text-center text-3xl font-bold text-ink">How it works</h2>
            <div class="mt-10 grid gap-8 md:grid-cols-3">
                <div v-for="(step, i) in steps" :key="step.title" class="rounded-2xl border border-stone-200 bg-white p-6 shadow-sm">
                    <div class="mb-4 flex size-10 items-center justify-center rounded-full bg-ink text-sm font-bold text-cream">
                        {{ i + 1 }}
                    </div>
                    <h3 class="text-lg font-semibold text-ink">{{ step.title }}</h3>
                    <p class="mt-2 text-sm leading-relaxed text-stone-600">{{ step.text }}</p>
                </div>
            </div>
        </section>

        <!-- Value props -->
        <section class="border-y border-stone-200 bg-white">
            <div class="mx-auto grid max-w-6xl gap-6 px-4 py-12 text-center sm:grid-cols-3 sm:px-6">
                <div>
                    <p class="text-2xl font-bold text-ink">3D preview</p>
                    <p class="mt-1 text-sm text-stone-500">What you see is exactly what we print.</p>
                </div>
                <div>
                    <p class="text-2xl font-bold text-ink">189 TND</p>
                    <p class="mt-1 text-sm text-stone-500">One fair price, delivery included.</p>
                </div>
                <div>
                    <p class="text-2xl font-bold text-ink">7–10 days</p>
                    <p class="mt-1 text-sm text-stone-500">From your screen to your doorstep.</p>
                </div>
            </div>
        </section>

        <!-- CTA -->
        <section class="mx-auto max-w-6xl px-4 py-16 text-center sm:px-6">
            <h2 class="text-3xl font-bold text-ink">Your story belongs on your feet.</h2>
            <p class="mx-auto mt-3 max-w-xl text-stone-600">
                Anime, films, football legends, your own art — if you can picture it, you can wear it.
            </p>
            <RouterLink
                to="/customize"
                class="mt-8 inline-block rounded-full bg-ink px-8 py-4 text-base font-semibold text-cream transition hover:bg-stone-700"
            >
                Design your pair now
            </RouterLink>
        </section>
    </div>
</template>
