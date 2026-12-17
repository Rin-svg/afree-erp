/* Composants Alpine des écrans « Inventaires ».
   Version CSP d'Alpine : les attributs ne contiennent pas de code évalué.
   Ce fichier doit être chargé AVANT alpine-csp.min.js. */

document.addEventListener('alpine:init', () => {
  // Demande une confirmation avant de valider ou d'annuler un inventaire.
  Alpine.data('confirmStocktake', () => ({
    submit() {
      const form = this.$el;

      if (!window.confirm(form.dataset.message || 'Confirmer ?')) {
        return;
      }

      form.submit();
    },
  }));
});
