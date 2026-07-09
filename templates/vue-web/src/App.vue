<script setup lang="ts">
import { RouterLink, RouterView } from 'vue-router'
</script>

<template>
  <header>
    <div class="wrapper">
      <nav>
        <RouterLink to="/">Início</RouterLink>
        <RouterLink to="/about">Sobre</RouterLink>
      </nav>
    </div>
  </header>

  <main class="container">
    <RouterView />
  </main>
</template>

<style scoped>
header {
  line-height: 1.5;
  background-color: #1a1a1a;
  color: white;
  padding: 1rem;
}
nav {
  display: flex;
  gap: 1rem;
}
nav a {
  color: #42b883;
  text-decoration: none;
  font-weight: bold;
}
nav a.router-link-exact-active {
  color: white;
}
.container {
  padding: 2rem;
  max-width: 1200px;
  margin: 0 auto;
}
</style>
