<script setup>
import { computed } from 'vue'

const props = defineProps({
  status: { type: String, required: true },
})

const steps = [
  { key: 'open', label: 'Dibuat' },
  { key: 'negotiating', label: 'Negosiasi' },
  { key: 'in_progress', label: 'Dikerjakan' },
  { key: 'delivering', label: 'Diantar' },
  { key: 'completed', label: 'Selesai' },
]

const current = computed(() => steps.findIndex((step) => step.key === props.status))
// Pesanan selesai: langkah terakhir ikut tercentang
const isDone = (index) => index < current.value || props.status === 'completed'
</script>

<template>
  <ol class="steps" :style="{ '--progress': `${Math.max(current, 0) * 20}%` }" aria-label="Progres status pesanan">
    <li
      v-for="(step, index) in steps"
      :key="step.key"
      class="step"
      :class="{ done: isDone(index), now: index === current && !isDone(index) }"
      :aria-current="index === current ? 'step' : undefined"
    >
      <b>{{ isDone(index) ? '✓' : index + 1 }}</b>{{ step.label }}
    </li>
  </ol>
</template>

<style scoped>
.steps {
  position: relative;
  display: grid;
  grid-template-columns: repeat(5, 1fr);
  margin: 0;
  padding: 5px 0 0;
  list-style: none;
}

.steps::before,
.steps::after {
  content: '';
  position: absolute;
  left: 10%;
  top: 18px;
  width: 80%;
  height: 3px;
  border-radius: 3px;
  background: var(--line);
}

.steps::after {
  width: var(--progress);
  background: var(--brown);
}

.step {
  position: relative;
  z-index: 1;
  text-align: center;
  font-size: 11.5px;
  font-weight: 600;
  color: var(--mute);
}

.step b {
  display: grid;
  place-items: center;
  width: 28px;
  height: 28px;
  margin: 0 auto 6px;
  border: 3px solid var(--line);
  border-radius: 99px;
  background: var(--card);
  font-size: 12px;
}

.step.done,
.step.now {
  color: var(--ink);
}

.step.done b {
  background: var(--brown);
  border-color: var(--brown);
  color: var(--cream);
}

.step.now b {
  background: var(--caramel);
  border-color: var(--caramel);
  color: var(--brown);
  box-shadow: 0 0 0 5px rgba(224, 164, 88, 0.25);
}
</style>
