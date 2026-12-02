/**
 * @file
 * Comportements globaux du thème SMT.
 */
((Drupal, once) => {
  Drupal.behaviors.smtMobileMenu = {
    attach(context) {
      once('smt-menu', '.smt-header__toggle', context).forEach((button) => {
        const nav = document.getElementById(button.getAttribute('aria-controls'));
        if (!nav) {
          return;
        }
        button.addEventListener('click', () => {
          const open = button.getAttribute('aria-expanded') === 'true';
          button.setAttribute('aria-expanded', String(!open));
          nav.classList.toggle('is-open', !open);
          document.body.classList.toggle('smt-menu-open', !open);
        });
      });
    },
  };
})(Drupal, once);
