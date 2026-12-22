<script setup>
defineProps({
  label: {
    type: String,
    required: true,
  },
  tone: {
    type: String,
    default: 'muted',
  },
})
</script>

<template>
  <span class="badge" :class="`badge-${tone}`">{{ label }}</span>
</template>

<style scoped>
.badge {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 4px 10px;
  border-radius: 99px;
  background: var(--soft);
  color: var(--brown);
  font-size: 12px;
  font-weight: 700;
  line-height: 1.5;
  white-space: nowrap;
}

.badge::before {
  content: '';
  width: 6px;
  height: 6px;
  border-radius: 99px;
  background: currentColor;
}

.badge-primary,
.badge-accent {
  background: var(--info-bg);
  color: var(--info);
}

.badge-warning {
  background: var(--nego-bg);
  color: var(--nego);
}

.badge-success {
  background: var(--ok-bg);
  color: var(--ok);
}

.badge-danger {
  background: #f1e6e4;
  color: #9a4a40;
}
</style>
