<script setup lang="ts">
import AuthLayout from '@/layouts/auth/AuthSimpleLayout.vue';

const {
    title = '',
    description = '',
    showBranding = true,
} = defineProps<{
    title?: string;
    description?: string;
    showBranding?: boolean;
}>();
</script>

<template>
    <AuthLayout
        :title="title"
        :description="description"
        :show-branding="showBranding"
    >
        <slot />
    </AuthLayout>
</template>
