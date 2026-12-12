<template>
    <!--
        Semnul PhoneBox: un telefon (cobalt) care iese dintr-o cutie (neagră).
        Doar forme geometrice simple; culorile vin din tokeni, deci merge și în dark mode.
    -->
    <svg viewBox="0 0 32 32" aria-hidden="true" class="shrink-0">
        <!-- telefonul -->
        <rect
            x="10"
            y="2"
            width="12"
            height="22"
            rx="2.5"
            class="fill-accent"
        />
        <!-- difuzorul telefonului -->
        <rect
            x="14"
            y="4.5"
            width="4"
            height="1.5"
            rx="0.75"
            class="fill-page"
        />
        <!-- cutia, peste partea de jos a telefonului -->
        <rect x="3" y="15" width="26" height="15" rx="1" class="fill-ink" />
        <!-- linia capacului -->
        <rect x="3" y="19" width="26" height="1.25" class="fill-page" />
    </svg>
</template>
