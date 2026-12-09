<template>
  <div style="padding: 2rem; text-align: center; font-family: sans-serif;">
    <h2>404 - Page introuvable</h2>
    <p>La page que vous cherchez n'existe pas ou vous n'avez pas les droits.</p>
    <button @click="$router.push('/')">Retour à l'accueil</button>
  </div>
</template>