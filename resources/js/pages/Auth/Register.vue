<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, Boxes, Eye, EyeOff } from 'lucide-vue-next';
import Button from '@/components/ui/Button.vue';

const form = useForm({
    name: '',
    email: '',
    phone: '',
    address: '',
    password: '',
    password_confirmation: '',
});

const showPassword = ref(false);
const showConfirmPassword = ref(false);

const passwordMismatch = computed(
    () =>
        form.password_confirmation.length > 0 &&
        form.password !== form.password_confirmation,
);

const passwordTooShort = computed(
    () => form.password.length > 0 && form.password.length < 8,
);

function submit(): void {
    if (passwordMismatch.value) {
        return;
    }

    form.post(route('register.store'), {
        onSuccess: () => form.reset('password', 'password_confirmation'),
    });
}
</script>

<template>
    <Head title="Daftar Pelanggan" />

    <div class="flex min-h-screen items-center justify-center bg-gradient-to-br from-slate-900 via-slate-900 to-teal-950 px-4 py-12">
        <div class="w-full max-w-md">
            <div class="mb-6 flex justify-center">
                <Link :href="route('catalog.index')" class="flex items-center gap-3">
                    <div class="flex h-11 w-11 items-center justify-center rounded-2xl bg-teal-500/20 text-teal-400 ring-1 ring-teal-500/30">
                        <Boxes class="h-6 w-6" />
                    </div>
                    <div>
                        <p class="text-lg font-bold tracking-tight text-white">Predator Vape Store</p>
                        <p class="text-xs text-teal-300">Registrasi Member Pelanggan</p>
                    </div>
                </Link>
            </div>

            <div class="rounded-2xl border border-slate-800 bg-white p-7 shadow-2xl">
                <h1 class="text-xl font-bold text-slate-900">Buat Akun Pelanggan</h1>
                <p class="mt-1 text-sm text-slate-500">
                    Opsional untuk menyimpan profil & memantau riwayat belanja toko offline Anda.
                </p>

                <form class="mt-5 space-y-3.5" @submit.prevent="submit">
                    <div>
                        <label for="name" class="mb-1 block text-xs font-semibold text-slate-700">Nama Lengkap</label>
                        <input
                            id="name"
                            v-model="form.name"
                            type="text"
                            required
                            autocomplete="name"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-600/20"
                        />
                        <p v-if="form.errors.name" class="mt-1 text-xs text-rose-600">{{ form.errors.name }}</p>
                    </div>

                    <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-2">
                        <div>
                            <label for="email" class="mb-1 block text-xs font-semibold text-slate-700">Email</label>
                            <input
                                id="email"
                                v-model="form.email"
                                type="email"
                                required
                                autocomplete="email"
                                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-600/20"
                            />
                            <p v-if="form.errors.email" class="mt-1 text-xs text-rose-600">{{ form.errors.email }}</p>
                        </div>

                        <div>
                            <label for="phone" class="mb-1 block text-xs font-semibold text-slate-700">No. WhatsApp / HP</label>
                            <input
                                id="phone"
                                v-model="form.phone"
                                type="text"
                                required
                                autocomplete="tel"
                                placeholder="0812xxxxxxxx"
                                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-600/20"
                            />
                            <p v-if="form.errors.phone" class="mt-1 text-xs text-rose-600">{{ form.errors.phone }}</p>
                        </div>
                    </div>

                    <div>
                        <label for="address" class="mb-1 block text-xs font-semibold text-slate-700">Alamat (Opsional)</label>
                        <textarea
                            id="address"
                            v-model="form.address"
                            rows="2"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-600/20"
                        />
                        <p v-if="form.errors.address" class="mt-1 text-xs text-rose-600">{{ form.errors.address }}</p>
                    </div>

                    <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-2">
                        <div>
                            <label for="password" class="mb-1 block text-xs font-semibold text-slate-700">
                                Kata Sandi (Min. 8 karakter)
                            </label>
                            <div class="relative">
                                <input
                                    id="password"
                                    v-model="form.password"
                                    :type="showPassword ? 'text' : 'password'"
                                    required
                                    minlength="8"
                                    autocomplete="new-password"
                                    class="w-full rounded-lg border border-slate-300 py-2 pl-3 pr-9 text-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-600/20"
                                />
                                <button
                                    type="button"
                                    class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 cursor-pointer"
                                    :aria-label="showPassword ? 'Sembunyikan sandi' : 'Lihat sandi'"
                                    @click="showPassword = !showPassword"
                                >
                                    <EyeOff v-if="showPassword" class="h-4 w-4" />
                                    <Eye v-else class="h-4 w-4" />
                                </button>
                            </div>
                            <p v-if="passwordTooShort" class="mt-1 text-xs text-amber-700">Minimal 8 karakter.</p>
                            <p v-if="form.errors.password" class="mt-1 text-xs text-rose-600">{{ form.errors.password }}</p>
                        </div>

                        <div>
                            <label for="password_confirmation" class="mb-1 block text-xs font-semibold text-slate-700">
                                Konfirmasi Sandi
                            </label>
                            <div class="relative">
                                <input
                                    id="password_confirmation"
                                    v-model="form.password_confirmation"
                                    :type="showConfirmPassword ? 'text' : 'password'"
                                    required
                                    minlength="8"
                                    autocomplete="new-password"
                                    class="w-full rounded-lg border border-slate-300 py-2 pl-3 pr-9 text-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-600/20"
                                />
                                <button
                                    type="button"
                                    class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 cursor-pointer"
                                    :aria-label="showConfirmPassword ? 'Sembunyikan konfirmasi sandi' : 'Lihat konfirmasi sandi'"
                                    @click="showConfirmPassword = !showConfirmPassword"
                                >
                                    <EyeOff v-if="showConfirmPassword" class="h-4 w-4" />
                                    <Eye v-else class="h-4 w-4" />
                                </button>
                            </div>
                            <p v-if="passwordMismatch" class="mt-1 text-xs text-rose-600">
                                Konfirmasi sandi tidak sama dengan kata sandi.
                            </p>
                        </div>
                    </div>

                    <Button
                        type="submit"
                        size="lg"
                        class="mt-2 w-full"
                        :disabled="form.processing || passwordMismatch"
                    >
                        {{ form.processing ? 'Mendaftarkan...' : 'Daftar Sekarang' }}
                    </Button>
                </form>

                <div class="mt-5 flex items-center justify-between border-t border-slate-100 pt-4 text-xs text-slate-500">
                    <Link :href="route('catalog.index')" class="inline-flex items-center gap-1 hover:text-slate-800">
                        <ArrowLeft class="h-3.5 w-3.5" />
                        <span>Katalog</span>
                    </Link>
                    <Link :href="route('login')" class="font-semibold text-teal-700 hover:text-teal-800">
                        Sudah punya akun? Masuk
                    </Link>
                </div>
            </div>
        </div>
    </div>
</template>
