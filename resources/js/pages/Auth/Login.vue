<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, Boxes, Lock, Mail } from 'lucide-vue-next';
import Button from '@/components/ui/Button.vue';

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

function submit(): void {
    form.post(route('login.store'), {
        onFinish: () => form.reset('password'),
    });
}
</script>

<template>
    <Head title="Masuk" />

    <div class="flex min-h-screen items-center justify-center bg-gradient-to-br from-slate-900 via-slate-900 to-teal-950 px-4 py-12">
        <div class="w-full max-w-md">
            <div class="mb-6 flex justify-center">
                <Link :href="route('catalog.index')" class="flex items-center gap-3">
                    <div class="flex h-11 w-11 items-center justify-center rounded-2xl bg-teal-500/20 text-teal-400 ring-1 ring-teal-500/30">
                        <Boxes class="h-6 w-6" />
                    </div>
                    <div>
                        <p class="text-lg font-bold tracking-tight text-white">Predator Vape Store</p>
                        <p class="text-xs text-teal-300">Sistem Inventaris Toko Vape (FEFO)</p>
                    </div>
                </Link>
            </div>

            <div class="rounded-2xl border border-slate-800 bg-white p-7 shadow-2xl">
                <h1 class="text-xl font-bold text-slate-900">Masuk ke Akun</h1>
                <p class="mt-1 text-sm text-slate-500">
                    Gunakan akun Admin, Manager, atau Pelanggan Anda.
                </p>

                <form class="mt-6 space-y-4" @submit.prevent="submit">
                    <div>
                        <label for="email" class="mb-1.5 block text-xs font-semibold text-slate-700">
                            Email
                        </label>
                        <div class="relative">
                            <Mail class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                            <input
                                id="email"
                                v-model="form.email"
                                type="email"
                                required
                                autofocus
                                autocomplete="username"
                                placeholder="nama@email.com"
                                class="w-full rounded-lg border border-slate-300 py-2.5 pl-9 pr-3 text-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-600/20"
                            />
                        </div>
                        <p v-if="form.errors.email" class="mt-1 text-xs text-rose-600">{{ form.errors.email }}</p>
                    </div>

                    <div>
                        <label for="password" class="mb-1.5 block text-xs font-semibold text-slate-700">
                            Kata Sandi
                        </label>
                        <div class="relative">
                            <Lock class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                            <input
                                id="password"
                                v-model="form.password"
                                type="password"
                                required
                                autocomplete="current-password"
                                placeholder="••••••••"
                                class="w-full rounded-lg border border-slate-300 py-2.5 pl-9 pr-3 text-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-600/20"
                            />
                        </div>
                        <p v-if="form.errors.password" class="mt-1 text-xs text-rose-600">{{ form.errors.password }}</p>
                    </div>

                    <label class="flex items-center gap-2 text-xs text-slate-600">
                        <input
                            v-model="form.remember"
                            type="checkbox"
                            class="h-4 w-4 rounded border-slate-300 text-teal-700 focus:ring-teal-600"
                        />
                        <span>Ingat sesi login saya</span>
                    </label>

                    <Button type="submit" size="lg" class="w-full" :disabled="form.processing">
                        {{ form.processing ? 'Memproses...' : 'Masuk' }}
                    </Button>
                </form>

                <div class="mt-6 flex items-center justify-between border-t border-slate-100 pt-4 text-xs text-slate-500">
                    <Link :href="route('catalog.index')" class="inline-flex items-center gap-1 hover:text-slate-800">
                        <ArrowLeft class="h-3.5 w-3.5" />
                        <span>Kembali ke Katalog</span>
                    </Link>
                    <Link :href="route('register')" class="font-semibold text-teal-700 hover:text-teal-800">
                        Daftar Akun Pelanggan
                    </Link>
                </div>
            </div>
        </div>
    </div>
</template>
