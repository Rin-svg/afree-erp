/* Composants Alpine de l'écran « Réservations de stock ».
   Version CSP d'Alpine : les attributs ne contiennent pas de code évalué.
   Ce fichier doit être chargé AVANT alpine-csp.min.js. */

document.addEventListener('alpine:init', () => {
  // Demande une confirmation avant de libérer une réservation.
  Alpine.data('releaseForm', () => ({
    submit() {
      const form = this.$el;
      const label = form.dataset.label || 'cette réservation';

      if (!window.confirm('Libérer ' + label + ' ? La quantité reviendra au stock.')) {
        return;
      }

      form.submit();
    },
  }));
});