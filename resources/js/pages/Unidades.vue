<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import AppLayout from '../../../src/layouts/AppLayout.vue';
import UnidadesPanel from '../../../src/components/UnidadesPanel.vue';
</script>

<template>
    <Head title="Unidades" />
    <AppLayout>
        <UnidadesPanel />
    </AppLayout>
</template>
