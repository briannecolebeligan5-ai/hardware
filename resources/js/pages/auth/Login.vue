<script setup lang="ts">
import { ref } from 'vue';
import { Form, Head, Link } from '@inertiajs/vue3';
import { LockKeyhole, Mail } from '@lucide/vue';
import InputError from '@/components/InputError.vue';
import PasskeyVerify from '@/components/PasskeyVerify.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { register } from '@/routes';
import { store } from '@/routes/login';
import { request } from '@/routes/password';

const selectedRole = ref<'customer' | 'administrator'>('customer');

defineOptions({
    layout: {
        title: 'Welcome back',
        description: 'Sign in to continue to Elizafe Hardware.',
    },
});

defineProps<{
    status?: string;
    canResetPassword: boolean;
}>();
</script>

<template>
    <Head title="Sign in" />

    <div v-if="status" class="auth-status">{{ status }}</div>

    <div class="auth-role-toggle" aria-label="Choose account type">
        <button
            type="button"
            class="auth-role-button"
            :class="{ 'auth-role-button-active': selectedRole === 'customer' }"
            :aria-pressed="selectedRole === 'customer'"
            @click="selectedRole = 'customer'"
        >
            Customer
        </button>
        <button
            type="button"
            class="auth-role-button"
            :class="{
                'auth-role-button-active': selectedRole === 'administrator',
            }"
            :aria-pressed="selectedRole === 'administrator'"
            @click="selectedRole = 'administrator'"
        >
            Administrator
        </button>
    </div>
    <p v-if="selectedRole === 'administrator'" class="auth-role-note">
        Administrator access is available to authorized accounts only.
    </p>

    <PasskeyVerify class="auth-passkey" />

    <Form
        v-bind="store.form()"
        :reset-on-success="['password']"
        v-slot="{ errors, processing }"
        class="auth-form"
    >
        <div class="grid gap-3">
            <div class="grid gap-1.5">
                <Label for="email">Email address</Label>
                <div class="auth-input-wrap">
                    <Mail class="auth-input-icon" :size="15" />
                    <Input
                        id="email"
                        type="email"
                        name="email"
                        required
                        v-focus
                        :tabindex="1"
                        autocomplete="email"
                        placeholder="Enter your email"
                    />
                </div>
                <InputError :message="errors.email" class="auth-field-error" />
            </div>

            <div class="grid gap-1.5">
                <div class="flex items-center justify-between">
                    <Label for="password">Password</Label>
                    <Link
                        v-if="canResetPassword"
                        :href="request()"
                        class="auth-forgot"
                        :tabindex="5"
                    >
                        Forgot password?
                    </Link>
                </div>
                <div class="auth-input-wrap auth-password-wrap">
                    <LockKeyhole class="auth-input-icon" :size="15" />
                    <PasswordInput
                        id="password"
                        name="password"
                        required
                        :tabindex="2"
                        autocomplete="current-password"
                        placeholder="Enter your password"
                    />
                </div>
                <InputError
                    :message="errors.password"
                    class="auth-field-error"
                />
            </div>

            <div class="flex items-center justify-between pt-0.5">
                <Label
                    for="remember"
                    class="auth-remember flex items-center gap-2"
                >
                    <Checkbox id="remember" name="remember" :tabindex="3" />
                    <span>Remember me</span>
                </Label>
            </div>

            <button
                type="submit"
                class="auth-submit mt-1"
                :tabindex="4"
                :disabled="processing"
                data-test="login-button"
            >
                <Spinner v-if="processing" />
                {{ processing ? 'Signing in…' : 'Sign in' }}
            </button>
        </div>

        <div class="auth-switch">
            Don't have an account?
            <Link :href="register()" class="auth-switch-link" :tabindex="6">
                Sign up
            </Link>
        </div>
    </Form>
</template>
