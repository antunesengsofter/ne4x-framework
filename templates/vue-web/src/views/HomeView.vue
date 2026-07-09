<script setup lang="ts">
import { useCounterStore } from '@/stores/counter'
import HelloWorld from '@/components/HelloWorld.vue'

const store = useCounterStore()
</script>

<template>
  <div>
    <HelloWorld msg="Bem-vindo ao Template Vue 3 + TypeScript do Hub de IA!" />
    <div class="card">
      <p>Exemplo de Estado (Pinia):</p>
      <button @click="store.increment()">Contador: {{ store.count }}</button>
      <p>Dobro do Contador: {{ store.doubleCount }}</p>
    </div>
  </div>
</template>

<style scoped>
.card {
  margin-top: 2rem;
  padding: 1.5rem;
  background-color: #333;
  border-radius: 8px;
}
button {
  background-color: #42b883;
  color: #242424;
  border: none;
  padding: 0.5rem 1rem;
  font-size: 1rem;
  border-radius: 4px;
  cursor: pointer;
  font-weight: bold;
}
button:hover {
  background-color: #3aa876;
}
</style>
