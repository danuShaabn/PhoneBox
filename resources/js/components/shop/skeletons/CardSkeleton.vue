<template>
    <!-- aceeași formă ca ProductCard: poză pătrată, marcă, nume, preț și buton -->
    <div class="overflow-hidden rounded-2xl bg-tile" aria-hidden="true">
        <div class="skeleton aspect-square" />
        <div class="space-y-2 p-4">
            <div class="skeleton h-3 w-16 rounded" />
            <div class="skeleton h-4 w-4/5 rounded" />
            <div class="flex items-end justify-between pt-3">
                <div class="skeleton h-5 w-20 rounded" />
                <div class="skeleton h-8 w-16 rounded-xs" />
            </div>
        </div>
    </div>
</template>
