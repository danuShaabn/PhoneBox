<template>
    <!--
        Semnul PhoneBox („unboxing”): un telefon care iese dintr-o cutie cu clapele deschise,
        pe o placă cobalt, ca o iconiță de aplicație. Culorile sunt fixe (culorile brandului),
        așa că semnul arată la fel pe tema luminoasă și pe cea întunecată.
    -->
    <svg viewBox="0 0 64 64" aria-hidden="true" class="shrink-0">
        <!-- placa -->
        <rect x="3" y="3" width="58" height="58" rx="16" fill="#1f4bff" />
        <!-- clapele cutiei, deschise în lateral -->
        <polygon points="16,38 8,30 21,30 25,38" fill="#0e1a66" />
        <polygon points="48,38 56,30 43,30 39,38" fill="#0e1a66" />
        <!-- telefonul, cu „insula” de sus -->
        <rect x="23" y="9" width="18" height="34" rx="4" fill="#fafaf7" />
        <rect x="29" y="12.5" width="6" height="2.4" rx="1.2" fill="#1f4bff" />
        <!-- partea din față a cutiei, peste capătul telefonului -->
        <rect x="16" y="38" width="32" height="17" rx="2.5" fill="#0b0b0b" />
    </svg>
</template>
