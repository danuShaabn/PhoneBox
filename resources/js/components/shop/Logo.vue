<script setup lang="ts">
import LogoMark from '@/components/shop/LogoMark.vue';
</script>

<template>
    <!-- semnul + numele, scris în fontul de titluri (numele de brand nu se traduce) -->
    <span class="flex items-center gap-2">
        <LogoMark class="size-8" />
        <!-- „Box” în cobalt, ca pe placă: numele se citește din două bucăți -->
        <span class="font-display text-xl font-bold tracking-tight">
            Phone<span class="text-accent">Box</span>
        </span>
    </span>
</template>
