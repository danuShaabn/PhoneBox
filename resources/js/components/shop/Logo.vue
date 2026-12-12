<script setup lang="ts">
import LogoMark from '@/components/shop/LogoMark.vue';
</script>

<template>
    <!-- semnul + numele, scris în fontul de titluri -->
    <span class="flex items-center gap-2">
        <LogoMark class="size-7" />
        <span class="font-display text-xl font-bold tracking-tight">
            {{ $t('PhoneBox') }}
        </span>
    </span>
</template>
