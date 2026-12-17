/* Composants Alpine de l'écran « Entrepôts ».
   Version CSP d'Alpine : les attributs ne contiennent pas de code évalué.
   Ce fichier doit être chargé AVANT alpine-csp.min.js. */

document.addEventListener('alpine:init', () => {
  // Demande une confirmation avant d'archiver un entrepôt.
  Alpine.data('archiveForm', () => ({
    submit() {
      const form = this.$el;
      const label = form.dataset.label || 'cet entrepôt';
      const note = form.dataset.default === '1'
        ? "\nC'est l'entrepôt par défaut : le plus ancien entrepôt actif le remplacera."
        : '';

      if (!window.confirm('Archiver ' + label + ' ?' + note + "\nSon historique sera conservé.")) {
        return;
      }

      form.submit();
    },
  }));
});
