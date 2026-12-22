<script setup>
defineProps({
  size: {
    type: Number,
    default: 42,
  },
  // Varian terbalik (kotak krem, huruf cokelat) untuk latar gelap
  inverted: {
    type: Boolean,
    default: false,
  },
})
</script>

<template>
  <svg
    class="taskora-logo"
    :class="{ inverted }"
    viewBox="0 0 200 200"
    :width="size"
    :height="size"
    aria-hidden="true"
  >
    <rect class="logo-box" width="200" height="200" rx="50" />
    <g class="logo-letter">
      <rect x="53" y="53" width="113" height="31" rx="15.5" />
      <path d="M94 68h31v79.5a15.5 15.5 0 0 1-31 0z" />
    </g>
    <g class="logo-accent">
      <rect x="28" y="103" width="44" height="16" rx="8" />
      <rect x="41" y="131" width="31" height="16" rx="8" />
      <circle cx="144" cy="137" r="16" />
    </g>
  </svg>
</template>

<style scoped>
.taskora-logo {
  --logo-box: #6f4127;
  --logo-letter: #fff6e9;
  display: block;
  flex-shrink: 0;
}

.taskora-logo.inverted {
  --logo-box: #fff6e9;
  --logo-letter: #6f4127;
}

.logo-box {
  fill: var(--logo-box);
}

.logo-letter {
  fill: var(--logo-letter);
}

.logo-accent {
  fill: #e0a458;
}
</style>
