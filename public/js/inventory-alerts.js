/* Composants Alpine de l'écran « Alertes de stock ».
   Version CSP d'Alpine : les attributs ne contiennent pas de code évalué.
   Ce fichier doit être chargé AVANT alpine-csp.min.js. */

document.addEventListener('alpine:init', () => {
  // Demande une confirmation avant de supprimer un seuil.
  Alpine.data('deleteThreshold', () => ({
    submit() {
      const form = this.$el;
      const label = form.dataset.label || 'ce produit';

      if (!window.confirm('Supprimer le seuil de ' + label + ' ?\nCe produit ne sera plus surveillé.')) {
        return;
      }

      form.submit();
    },
  }));
});
