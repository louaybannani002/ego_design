<script setup>
import { onMounted, ref } from 'vue';
import { RouterLink } from 'vue-router';
import { getJson } from '../lib/api';

const props = defineProps({ reference: { type: String, required: true } });

const order = ref(null);
const error = ref('');

onMounted(async () => {
    try {
        const data = await getJson(`/api/orders/${props.reference}`);
        order.value = data.order;
    } catch (e) {
        error.value = e.message;
    }
});
</script>

<template>
    <div class="mx-auto max-w-2xl px-4 py-16 text-center sm:px-6">
        <template v-if="order">
            <div class="mx-auto flex size-16 items-center justify-center rounded-full bg-green-100 text-3xl">✓</div>
            <h1 class="mt-5 text-3xl font-bold text-ink">Shukran, {{ order.customer_name.split(' ')[0] }}!</h1>
            <p class="mt-2 text-stone-600">
                Your order <span class="font-mono font-semibold text-ink">{{ order.reference }}</span> is confirmed.
                We'll call you on delivery — pay <strong>{{ order.total_tnd }} TND</strong> in cash when it arrives.
            </p>

            <img
                v-if="order.preview_url"
                :src="order.preview_url"
                alt="Your custom sneaker"
                class="mx-auto mt-8 w-full max-w-md rounded-2xl border border-stone-200 bg-white shadow-sm"
            />

            <dl class="mx-auto mt-8 max-w-sm space-y-2 rounded-2xl border border-stone-200 bg-white p-5 text-left text-sm shadow-sm">
                <div class="flex justify-between"><dt class="text-stone-500">Size (EU)</dt><dd class="font-medium">{{ order.shoe_size }}</dd></div>
                <div class="flex justify-between"><dt class="text-stone-500">Quantity</dt><dd class="font-medium">{{ order.quantity }}</dd></div>
                <div class="flex justify-between"><dt class="text-stone-500">Delivery to</dt><dd class="font-medium">{{ order.city }}</dd></div>
                <div class="flex justify-between"><dt class="text-stone-500">Status</dt><dd class="font-medium capitalize">{{ order.status.replace('_', ' ') }}</dd></div>
                <div class="flex justify-between"><dt class="text-stone-500">Estimated delivery</dt><dd class="font-medium">7–10 days</dd></div>
            </dl>

            <RouterLink to="/customize" class="mt-8 inline-block rounded-full bg-ink px-7 py-3 text-sm font-semibold text-cream transition hover:bg-stone-700">
                Design another pair
            </RouterLink>
        </template>

        <template v-else-if="error">
            <h1 class="text-2xl font-bold text-ink">Order not found</h1>
            <p class="mt-2 text-stone-600">{{ error }}</p>
            <RouterLink to="/" class="mt-6 inline-block text-accent underline">Back to home</RouterLink>
        </template>

        <p v-else class="text-stone-500">Loading your order…</p>
    </div>
</template>
