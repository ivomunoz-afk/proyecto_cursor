<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import AppLayout from '../../../src/layouts/AppLayout.vue';
import ResponsablesPanel from '../../../src/components/ResponsablesPanel.vue';
</script>

<template>
    <Head title="Responsables" />
    <AppLayout>
        <ResponsablesPanel />
    </AppLayout>
</template>
