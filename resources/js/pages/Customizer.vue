<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import { useRouter } from 'vue-router';
import ShoeViewer from '../components/ShoeViewer.vue';
import { useDesignerStore } from '../stores/designer';
import { createDesignCanvas, drawDesign } from '../lib/designTexture';
import { postForm, postJson } from '../lib/api';

const router = useRouter();
const store = useDesignerStore();

const designCanvas = createDesignCanvas();
const designVersion = ref(0);
const viewer = ref(null);
const fileInput = ref(null);

const tab = ref('upload'); // upload | ai
const aiPrompt = ref('');
const aiBusy = ref(false);
const aiError = ref('');
const uploadError = ref('');
const saving = ref(false);
const saveError = ref('');

const settings = computed(() => store.settings);

function redraw() {
    drawDesign(designCanvas, store.artworkImage, store.settings);
    designVersion.value++;
}

onMounted(redraw);
watch(() => [store.settings, store.artworkImage], redraw, { deep: true });

async function onFileChosen(event) {
    uploadError.value = '';
    const file = event.target.files?.[0];
    if (!file) return;
    if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) {
        uploadError.value = 'Please choose a JPEG, PNG or WebP image.';
        return;
    }
    if (file.size > 6 * 1024 * 1024) {
        uploadError.value = 'Image is too large (max 6 MB).';
        return;
    }
    try {
        await store.setArtworkFromBlob(file, 'upload');
    } catch (e) {
        uploadError.value = e.message;
    }
    event.target.value = '';
}

async function generateWithAi() {
    aiError.value = '';
    if (aiPrompt.value.trim().length < 3) {
        aiError.value = 'Describe the artwork you want first.';
        return;
    }
    aiBusy.value = true;
    try {
        const { artwork_url } = await postJson('/api/ai/artwork', { prompt: aiPrompt.value.trim() });
        const blob = await fetch(artwork_url).then((r) => r.blob());
        await store.setArtworkFromBlob(blob, 'ai');
    } catch (e) {
        aiError.value = e.message;
    } finally {
        aiBusy.value = false;
    }
}

function dataUrlToBlob(dataUrl) {
    const [meta, data] = dataUrl.split(',');
    const mime = meta.match(/data:(.*);base64/)[1];
    const bytes = atob(data);
    const array = new Uint8Array(bytes.length);
    for (let i = 0; i < bytes.length; i++) array[i] = bytes.charCodeAt(i);
    return new Blob([array], { type: mime });
}

async function saveAndContinue() {
    if (!store.hasArtwork) return;
    saving.value = true;
    saveError.value = '';
    try {
        const form = new FormData();
        form.append('artwork', store.artworkBlob, 'artwork.png');
        form.append('preview', dataUrlToBlob(viewer.value.snapshot()), 'preview.png');
        form.append('config', JSON.stringify(store.settings));
        form.append('source', store.source);
        const { design } = await postForm('/api/designs', form);
        store.savedDesign = design;
        router.push({ name: 'checkout' });
    } catch (e) {
        saveError.value = e.message;
    } finally {
        saving.value = false;
    }
}
</script>

<template>
    <div class="mx-auto grid max-w-7xl gap-6 px-4 py-6 sm:px-6 lg:grid-cols-[1fr_400px]">
        <!-- 3D viewer -->
        <div class="relative h-[420px] overflow-hidden rounded-3xl border border-stone-200 bg-gradient-to-b from-white to-stone-100 lg:h-[640px]">
            <ShoeViewer ref="viewer" :design-canvas="designCanvas" :design-version="designVersion" />
            <p class="pointer-events-none absolute bottom-4 left-1/2 -translate-x-1/2 rounded-full bg-white/80 px-4 py-1.5 text-xs font-medium text-stone-500 backdrop-blur">
                Drag to rotate · scroll to zoom
            </p>
            <div class="pointer-events-none absolute top-4 left-4 rounded-xl bg-white/80 px-3 py-2 backdrop-blur">
                <p class="text-sm font-semibold text-ink">AF1 Triple White — By You</p>
                <p class="text-xs text-stone-500">189 TND · custom side panel</p>
            </div>
        </div>

        <!-- Controls -->
        <div class="flex flex-col gap-5">
            <!-- Artwork source -->
            <div class="rounded-2xl border border-stone-200 bg-white p-5 shadow-sm">
                <div class="mb-4 flex rounded-full bg-stone-100 p-1 text-sm font-medium">
                    <button
                        class="flex-1 rounded-full py-2 transition"
                        :class="tab === 'upload' ? 'bg-ink text-cream' : 'text-stone-600'"
                        @click="tab = 'upload'"
                    >
                        Upload image
                    </button>
                    <button
                        class="flex-1 rounded-full py-2 transition"
                        :class="tab === 'ai' ? 'bg-ink text-cream' : 'text-stone-600'"
                        @click="tab = 'ai'"
                    >
                        Generate with AI
                    </button>
                </div>

                <div v-if="tab === 'upload'">
                    <input ref="fileInput" type="file" accept="image/jpeg,image/png,image/webp" class="hidden" @change="onFileChosen" />
                    <button
                        class="w-full rounded-xl border-2 border-dashed border-stone-300 px-4 py-8 text-sm font-medium text-stone-500 transition hover:border-ink hover:text-ink"
                        @click="fileInput.click()"
                    >
                        <span v-if="!store.hasArtwork">Click to choose an image<br /><span class="text-xs font-normal">JPEG / PNG / WebP, max 6 MB</span></span>
                        <span v-else>Replace current artwork</span>
                    </button>
                    <p v-if="uploadError" class="mt-2 text-sm text-red-600">{{ uploadError }}</p>
                </div>

                <div v-else>
                    <textarea
                        v-model="aiPrompt"
                        rows="3"
                        placeholder="e.g. Thomas Shelby in black and white, smoke fading around him, cinematic"
                        class="w-full rounded-xl border border-stone-300 px-3 py-2 text-sm focus:border-ink focus:outline-none"
                    ></textarea>
                    <button
                        class="mt-2 w-full rounded-xl bg-ink py-2.5 text-sm font-semibold text-cream transition hover:bg-stone-700 disabled:opacity-50"
                        :disabled="aiBusy"
                        @click="generateWithAi"
                    >
                        {{ aiBusy ? 'Generating…' : 'Generate artwork' }}
                    </button>
                    <p v-if="aiError" class="mt-2 text-sm text-red-600">{{ aiError }}</p>
                </div>
            </div>

            <!-- Placement controls -->
            <div class="rounded-2xl border border-stone-200 bg-white p-5 shadow-sm" :class="{ 'pointer-events-none opacity-40': !store.hasArtwork }">
                <h3 class="mb-4 text-sm font-semibold text-ink">Placement on the side panel</h3>

                <label class="mb-3 block text-xs font-medium text-stone-500">
                    Size
                    <input v-model.number="settings.scale" type="range" min="0.2" max="1.1" step="0.01" class="mt-1 w-full" />
                </label>
                <label class="mb-3 block text-xs font-medium text-stone-500">
                    Horizontal position (heel ↔ toe)
                    <input v-model.number="settings.offsetX" type="range" min="-0.45" max="0.45" step="0.01" class="mt-1 w-full" />
                </label>
                <label class="mb-3 block text-xs font-medium text-stone-500">
                    Vertical position
                    <input v-model.number="settings.offsetY" type="range" min="-0.4" max="0.4" step="0.01" class="mt-1 w-full" />
                </label>
                <label class="mb-3 block text-xs font-medium text-stone-500">
                    Rotation ({{ settings.rotation }}°)
                    <input v-model.number="settings.rotation" type="range" min="-45" max="45" step="1" class="mt-1 w-full" />
                </label>
                <label class="mb-4 block text-xs font-medium text-stone-500">
                    Intensity
                    <input v-model.number="settings.opacity" type="range" min="0.3" max="1" step="0.01" class="mt-1 w-full" />
                </label>

                <div class="flex gap-4 text-sm">
                    <label class="flex items-center gap-2">
                        <input v-model="settings.grayscale" type="checkbox" class="size-4 accent-ink" />
                        Black &amp; white
                    </label>
                    <label class="flex items-center gap-2">
                        <input v-model="settings.fade" type="checkbox" class="size-4 accent-ink" />
                        Fade edges
                    </label>
                </div>
            </div>

            <!-- Continue -->
            <div class="rounded-2xl border border-stone-200 bg-white p-5 shadow-sm">
                <div class="mb-3 flex items-center justify-between text-sm">
                    <span class="text-stone-500">Total (delivery included)</span>
                    <span class="text-xl font-bold text-ink">189 TND</span>
                </div>
                <button
                    class="w-full rounded-full bg-accent py-3.5 text-base font-semibold text-white shadow-lg shadow-accent/25 transition hover:brightness-110 disabled:opacity-40 disabled:shadow-none"
                    :disabled="!store.hasArtwork || saving"
                    @click="saveAndContinue"
                >
                    {{ saving ? 'Saving your design…' : 'Confirm design & order' }}
                </button>
                <p v-if="saveError" class="mt-2 text-sm text-red-600">{{ saveError }}</p>
                <p v-if="!store.hasArtwork" class="mt-2 text-center text-xs text-stone-400">
                    Add an artwork to continue
                </p>
            </div>
        </div>
    </div>
</template>
