<template>
  <div class="layout-auth">
    <div class="conteneur">
      <h1 class="titre">Projet Achat</h1>
      <RouterView />
    </div>
  </div>
</template>

<style scoped>
.layout-auth {
  display: flex;
  align-items: center;
  justify-content: center;
  min-height: 100vh;
  background: #f4f5f7;
}
.conteneur {
  background: #fff;
  padding: 2.5rem;
  border-radius: 8px;
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
  width: 100%;
  max-width: 400px;
}
.titre {
  text-align: center;
  margin-top: 0;
  margin-bottom: 1.5rem;
  font-size: 1.5rem;
  color: #1e293b;
}
</style>