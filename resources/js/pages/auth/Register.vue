<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import { LockKeyhole, Mail, MapPin, Phone, UserRound } from '@lucide/vue';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { login } from '@/routes';
import { store } from '@/routes/register';

defineProps<{
    passwordRules: string;
}>();

defineOptions({
    layout: {
        title: 'Create your account',
        description: 'Join Elizafe Hardware and get your next project started.',
    },
});
</script>

<template>
    <Head title="Create account" />

    <Form
        v-bind="store.form()"
        :reset-on-success="['password', 'password_confirmation']"
        v-slot="{ errors, processing }"
        class="auth-form"
    >
        <div class="grid gap-3">
            <div class="grid gap-1.5">
                <Label for="name">Full name</Label>
                <div class="auth-input-wrap">
                    <UserRound class="auth-input-icon" :size="15" />
                    <Input
                        id="name"
                        type="text"
                        required
                        v-focus
                        :tabindex="1"
                        autocomplete="name"
                        name="name"
                        placeholder="Enter your full name"
                    />
                </div>
                <InputError :message="errors.name" class="auth-field-error" />
            </div>

            <div class="grid gap-1.5">
                <Label for="email">Email address</Label>
                <div class="auth-input-wrap">
                    <Mail class="auth-input-icon" :size="15" />
                    <Input
                        id="email"
                        type="email"
                        required
                        :tabindex="2"
                        autocomplete="email"
                        name="email"
                        placeholder="Enter your email"
                    />
                </div>
                <InputError :message="errors.email" class="auth-field-error" />
            </div>

            <div class="grid gap-1.5">
                <Label for="phone">Contact number</Label>
                <div class="auth-input-wrap">
                    <Phone class="auth-input-icon" :size="15" />
                    <Input
                        id="phone"
                        type="tel"
                        required
                        :tabindex="3"
                        autocomplete="tel"
                        name="phone"
                        placeholder="09xx xxx xxxx"
                    />
                </div>
                <InputError :message="errors.phone" class="auth-field-error" />
            </div>

            <div class="grid gap-1.5">
                <Label for="address_line">Street address</Label>
                <div class="auth-input-wrap">
                    <MapPin class="auth-input-icon" :size="15" />
                    <Input
                        id="address_line"
                        type="text"
                        required
                        :tabindex="4"
                        autocomplete="street-address"
                        name="address_line"
                        placeholder="House number, street, barangay"
                    />
                </div>
                <InputError
                    :message="errors.address_line"
                    class="auth-field-error"
                />
            </div>

            <div class="grid gap-1.5">
                <Label for="city">City / Municipality</Label>
                <div class="auth-input-wrap">
                    <Input
                        id="city"
                        type="text"
                        required
                        :tabindex="5"
                        autocomplete="address-level2"
                        name="city"
                        placeholder="City or municipality"
                    />
                </div>
                <InputError :message="errors.city" class="auth-field-error" />
            </div>

            <div class="grid gap-1.5">
                <Label for="province">Province</Label>
                <div class="auth-input-wrap">
                    <Input
                        id="province"
                        type="text"
                        required
                        :tabindex="6"
                        autocomplete="address-level1"
                        name="province"
                        placeholder="Province"
                    />
                </div>
                <InputError
                    :message="errors.province"
                    class="auth-field-error"
                />
            </div>

            <div class="grid gap-1.5">
                <Label for="postal_code">Postal code (optional)</Label>
                <div class="auth-input-wrap">
                    <Input
                        id="postal_code"
                        type="text"
                        :tabindex="7"
                        autocomplete="postal-code"
                        name="postal_code"
                        placeholder="Postal code"
                    />
                </div>
                <InputError
                    :message="errors.postal_code"
                    class="auth-field-error"
                />
            </div>

            <div class="grid gap-1.5">
                <Label for="password">Password</Label>
                <div class="auth-input-wrap auth-password-wrap">
                    <LockKeyhole class="auth-input-icon" :size="15" />
                    <PasswordInput
                        id="password"
                        required
                        :tabindex="8"
                        autocomplete="new-password"
                        name="password"
                        placeholder="Create a password"
                        :passwordrules="passwordRules"
                    />
                </div>
                <InputError
                    :message="errors.password"
                    class="auth-field-error"
                />
            </div>

            <div class="grid gap-1.5">
                <Label for="password_confirmation">Confirm password</Label>
                <div class="auth-input-wrap auth-password-wrap">
                    <LockKeyhole class="auth-input-icon" :size="15" />
                    <PasswordInput
                        id="password_confirmation"
                        required
                        :tabindex="9"
                        autocomplete="new-password"
                        name="password_confirmation"
                        placeholder="Enter your password again"
                        :passwordrules="passwordRules"
                    />
                </div>
                <InputError
                    :message="errors.password_confirmation"
                    class="auth-field-error"
                />
            </div>

            <button
                type="submit"
                class="auth-submit mt-1"
                :tabindex="10"
                :disabled="processing"
                data-test="register-user-button"
            >
                <Spinner v-if="processing" />
                {{ processing ? 'Creating account…' : 'Create account' }}
            </button>
        </div>

        <div class="auth-switch">
            Already have an account?
            <Link :href="login()" class="auth-switch-link" :tabindex="11">
                Sign in
            </Link>
        </div>
    </Form>
</template>
