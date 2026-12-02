/**
 * @file
 * Comportements globaux du thème SMT.
 */
((Drupal, once) => {
  const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  // Menu mobile.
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

  // En-tête transparent sur la bannière : fond plein dès qu'on défile.
  Drupal.behaviors.smtHeaderScroll = {
    attach(context) {
      once('smt-header-scroll', '.smt-header--overlay', context).forEach((header) => {
        const update = () => header.classList.toggle('is-scrolled', window.scrollY > 40);
        update();
        window.addEventListener('scroll', update, { passive: true });
      });
    },
  };

  // Mots animés de la bannière.
  Drupal.behaviors.smtRotator = {
    attach(context) {
      once('smt-rotator', '[data-smt-rotator]', context).forEach((rotator) => {
        const words = rotator.querySelectorAll('.smt-rotator__word');
        if (words.length < 2 || reduceMotion) {
          return;
        }
        let index = 0;
        setInterval(() => {
          words[index].classList.remove('is-active');
          index = (index + 1) % words.length;
          words[index].classList.add('is-active');
        }, 2600);
      });
    },
  };

  // Carrousel (flèches sur un défilement natif).
  Drupal.behaviors.smtCarousel = {
    attach(context) {
      once('smt-carousel', '[data-smt-carousel]', context).forEach((carousel) => {
        const track = carousel.querySelector('.smt-carousel__track');
        const step = () => (track.firstElementChild ? track.firstElementChild.getBoundingClientRect().width + 24 : 300);
        carousel.querySelector('.smt-carousel__prev')?.addEventListener('click', () => {
          track.scrollBy({ left: -step(), behavior: 'smooth' });
        });
        carousel.querySelector('.smt-carousel__next')?.addEventListener('click', () => {
          track.scrollBy({ left: step(), behavior: 'smooth' });
        });
      });
    },
  };

  // Diaporama.
  Drupal.behaviors.smtSlider = {
    attach(context) {
      once('smt-slider', '[data-smt-slider]', context).forEach((slider) => {
        const slides = slider.querySelectorAll('.smt-slide');
        const dots = slider.querySelectorAll('.smt-slider__dots button');
        if (slides.length < 2) {
          return;
        }
        let index = 0;
        const show = (i) => {
          slides[index].classList.remove('is-active');
          dots[index]?.classList.remove('is-active');
          index = i;
          slides[index].classList.add('is-active');
          dots[index]?.classList.add('is-active');
        };
        dots.forEach((dot, i) => dot.addEventListener('click', () => show(i)));
        if (!reduceMotion) {
          setInterval(() => show((index + 1) % slides.length), 5000);
        }
      });
    },
  };

  // Onglets (actualités).
  Drupal.behaviors.smtTabs = {
    attach(context) {
      once('smt-tabs', '[data-smt-tabs]', context).forEach((tabs) => {
        const buttons = tabs.querySelectorAll('[role="tab"]');
        buttons.forEach((button) => {
          button.addEventListener('click', () => {
            buttons.forEach((b) => {
              const selected = b === button;
              b.setAttribute('aria-selected', String(selected));
              const panel = document.getElementById(b.getAttribute('aria-controls'));
              if (panel) {
                panel.hidden = !selected;
              }
            });
          });
        });
      });
    },
  };

  // Défilement continu des logos : duplique la liste pour une boucle sans saut.
  Drupal.behaviors.smtMarquee = {
    attach(context) {
      once('smt-marquee', '[data-smt-marquee]', context).forEach((marquee) => {
        const track = marquee.querySelector('.smt-marquee__track');
        if (!track || reduceMotion) {
          return;
        }
        Array.from(track.children).forEach((item) => {
          const clone = item.cloneNode(true);
          clone.setAttribute('aria-hidden', 'true');
          clone.querySelectorAll('a').forEach((a) => a.setAttribute('tabindex', '-1'));
          track.appendChild(clone);
        });
      });
    },
  };
})(Drupal, once);
