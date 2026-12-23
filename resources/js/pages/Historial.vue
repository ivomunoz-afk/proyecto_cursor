<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import AppLayout from '../../../src/layouts/AppLayout.vue';
import HistorialPanel from '../../../src/components/HistorialPanel.vue';
</script>

<template>
    <Head title="Historial" />
    <AppLayout>
        <HistorialPanel />
    </AppLayout>
</template>
