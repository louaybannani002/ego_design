<script setup>
import { computed, reactive, ref } from 'vue';
import { useRouter } from 'vue-router';
import { useDesignerStore } from '../stores/designer';
import { postJson } from '../lib/api';

const router = useRouter();
const store = useDesignerStore();

if (!store.savedDesign) {
    router.replace({ name: 'customize' });
}

const sizes = ['36', '37', '38', '39', '40', '41', '42', '43', '44', '45', '46'];
const UNIT_PRICE = 189;

const form = reactive({
    customer_name: '',
    phone: '',
    email: '',
    city: '',
    address: '',
    shoe_size: '42',
    quantity: 1,
    notes: '',
});

const submitting = ref(false);
const error = ref('');
const fieldErrors = ref({});

const total = computed(() => UNIT_PRICE * form.quantity);

async function placeOrder() {
    submitting.value = true;
    error.value = '';
    fieldErrors.value = {};
    try {
        const { order } = await postJson('/api/orders', {
            ...form,
            design_public_id: store.savedDesign.public_id,
        });
        store.clearArtwork();
        router.push({ name: 'confirmation', params: { reference: order.reference } });
    } catch (e) {
        error.value = e.message;
        fieldErrors.value = e.errors || {};
    } finally {
        submitting.value = false;
    }
}
</script>

<template>
    <div v-if="store.savedDesign" class="mx-auto grid max-w-5xl gap-8 px-4 py-10 sm:px-6 lg:grid-cols-[1fr_360px]">
        <!-- Form -->
        <div>
            <h1 class="text-2xl font-bold text-ink">Delivery details</h1>
            <p class="mt-1 text-sm text-stone-500">Pay cash when your sneakers arrive. No card needed.</p>

            <form class="mt-6 grid gap-4 sm:grid-cols-2" @submit.prevent="placeOrder">
                <label class="block text-sm font-medium text-stone-700">
                    Full name *
                    <input v-model="form.customer_name" required maxlength="120" class="mt-1 w-full rounded-xl border border-stone-300 px-3 py-2.5 focus:border-ink focus:outline-none" />
                    <span v-if="fieldErrors.customer_name" class="text-xs text-red-600">{{ fieldErrors.customer_name[0] }}</span>
                </label>
                <label class="block text-sm font-medium text-stone-700">
                    Phone *
                    <input v-model="form.phone" required placeholder="20 123 456" class="mt-1 w-full rounded-xl border border-stone-300 px-3 py-2.5 focus:border-ink focus:outline-none" />
                    <span v-if="fieldErrors.phone" class="text-xs text-red-600">{{ fieldErrors.phone[0] }}</span>
                </label>
                <label class="block text-sm font-medium text-stone-700 sm:col-span-2">
                    Email (optional)
                    <input v-model="form.email" type="email" class="mt-1 w-full rounded-xl border border-stone-300 px-3 py-2.5 focus:border-ink focus:outline-none" />
                </label>
                <label class="block text-sm font-medium text-stone-700">
                    City *
                    <input v-model="form.city" required maxlength="80" placeholder="Tunis, Sfax, Sousse…" class="mt-1 w-full rounded-xl border border-stone-300 px-3 py-2.5 focus:border-ink focus:outline-none" />
                    <span v-if="fieldErrors.city" class="text-xs text-red-600">{{ fieldErrors.city[0] }}</span>
                </label>
                <label class="block text-sm font-medium text-stone-700">
                    Shoe size (EU) *
                    <select v-model="form.shoe_size" class="mt-1 w-full rounded-xl border border-stone-300 px-3 py-2.5 focus:border-ink focus:outline-none">
                        <option v-for="size in sizes" :key="size" :value="size">{{ size }}</option>
                    </select>
                </label>
                <label class="block text-sm font-medium text-stone-700 sm:col-span-2">
                    Address *
                    <input v-model="form.address" required maxlength="255" class="mt-1 w-full rounded-xl border border-stone-300 px-3 py-2.5 focus:border-ink focus:outline-none" />
                    <span v-if="fieldErrors.address" class="text-xs text-red-600">{{ fieldErrors.address[0] }}</span>
                </label>
                <label class="block text-sm font-medium text-stone-700">
                    Quantity
                    <select v-model.number="form.quantity" class="mt-1 w-full rounded-xl border border-stone-300 px-3 py-2.5 focus:border-ink focus:outline-none">
                        <option v-for="n in 5" :key="n" :value="n">{{ n }}</option>
                    </select>
                </label>
                <label class="block text-sm font-medium text-stone-700 sm:col-span-2">
                    Notes for us (optional)
                    <textarea v-model="form.notes" rows="2" maxlength="1000" class="mt-1 w-full rounded-xl border border-stone-300 px-3 py-2.5 focus:border-ink focus:outline-none"></textarea>
                </label>

                <div class="sm:col-span-2">
                    <button
                        type="submit"
                        :disabled="submitting"
                        class="w-full rounded-full bg-accent py-3.5 text-base font-semibold text-white shadow-lg shadow-accent/25 transition hover:brightness-110 disabled:opacity-50"
                    >
                        {{ submitting ? 'Placing order…' : `Place order — ${total} TND (cash on delivery)` }}
                    </button>
                    <p v-if="error" class="mt-2 text-sm text-red-600">{{ error }}</p>
                </div>
            </form>
        </div>

        <!-- Summary -->
        <aside class="h-fit rounded-2xl border border-stone-200 bg-white p-5 shadow-sm">
            <h2 class="text-sm font-semibold text-ink">Your design</h2>
            <img
                v-if="store.savedDesign.preview_url"
                :src="store.savedDesign.preview_url"
                alt="Your custom sneaker"
                class="mt-3 w-full rounded-xl border border-stone-100 bg-stone-50"
            />
            <dl class="mt-4 space-y-2 text-sm">
                <div class="flex justify-between"><dt class="text-stone-500">Model</dt><dd class="font-medium">AF1 Triple White — custom</dd></div>
                <div class="flex justify-between"><dt class="text-stone-500">Unit price</dt><dd class="font-medium">189 TND</dd></div>
                <div class="flex justify-between"><dt class="text-stone-500">Quantity</dt><dd class="font-medium">{{ form.quantity }}</dd></div>
                <div class="flex justify-between"><dt class="text-stone-500">Delivery</dt><dd class="font-medium">Free</dd></div>
                <div class="flex justify-between border-t border-stone-200 pt-2 text-base"><dt class="font-semibold">Total</dt><dd class="font-bold">{{ total }} TND</dd></div>
            </dl>
        </aside>
    </div>
</template>
