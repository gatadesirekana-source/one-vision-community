/**
 * ONE VISION COMMUNITY — LOGIQUE INTERACTIVE JAVASCRIPT
 * Gestion du menu mobile, accordéon FAQ, simulation de Live,
 * bascule de thème sombre/clair, onglets des sessions et modale 9€/mois.
 */

function isPhpEnvironment() {
  if (typeof window === 'undefined') return false;
  // Ne jamais traiter comme environnement PHP sur GitHub Pages, fichier local, ou fichiers explicitement .html
  if (window.location.hostname.includes('github.io') || window.location.protocol === 'file:' || window.location.pathname.endsWith('.html')) {
    return false;
  }
  // En environnement PHP réel (Apache, XAMPP, serveur PHP intégré), la page se termine explicitement par .php
  return window.location.pathname.endsWith('.php') || window.location.hostname === 'localhost' || window.location.hostname === '127.0.0.1';
}

function getAppUrl(path) {
  const isPhp = isPhpEnvironment();
  return isPhp ? path.replace(/\.html/g, '.php') : path.replace(/\.php/g, '.html');
}

document.addEventListener('DOMContentLoaded', () => {
  initThemeToggle();
  initHeroTitleRotator();
  initVslPlayer();
  initHeaderScroll();
  initMobileMenu();
  initLiveScheduleTabs();
  initFaqAccordion();
  initLiveHubSimulation();
  initCheckoutModal();
  initTestimonialsCarousel();
  initSmoothScroll();
  initCheckoutPage();
  initCheckoutSummaryCarousel();
  initDashboard();
  initFormationsTab();
  initResourcesUploadTab();
  initSettingsSubTabs();
  initCreateLivePage();
});

/* ==========================================================================
   1. BASCULE DU THÈME (SOMBRE / CLAIR)
   ========================================================================== */
function initThemeToggle() {
  // Verrouillage permanent du thème fond blanc lumineux et moderne
  document.documentElement.setAttribute('data-theme', 'light');
  localStorage.setItem('ov-community-theme', 'light');
}

/* ==========================================================================
   ROTATION DU TITRE PRINCIPAL HERO (ANIMATION FLUIDE H1)
   ========================================================================== */
function initHeroTitleRotator() {
  const rotator = document.getElementById('titleRotator');
  if (!rotator) return;

  const items = rotator.querySelectorAll('.title-item');
  if (items.length < 2) return;

  let currentIndex = 0;
  const intervalTime = 3800; // Alternance fluide toutes les 3.8s

  setInterval(() => {
    const currentItem = items[currentIndex];
    currentItem.classList.remove('active');
    currentItem.classList.add('exit');

    setTimeout(() => {
      currentItem.classList.remove('exit');
    }, 600);

    currentIndex = (currentIndex + 1) % items.length;
    items[currentIndex].classList.add('active');
  }, intervalTime);
}

/* ==========================================================================
   LECTEUR VIDÉO VSL (PLAY / HOOK INTÉRACTIF)
   ========================================================================== */
function initVslPlayer() {
  const playBtn = document.getElementById('vslPlayBtn');
  const poster = document.querySelector('.vsl-poster');
  const video = document.getElementById('vslVideo');

  if (!playBtn || !video) return;

  const handlePlay = () => {
    const sourceEl = video.querySelector('source');
    const hasSource = sourceEl && sourceEl.getAttribute('src') && sourceEl.getAttribute('src').trim() !== '';

    if (hasSource) {
      if (poster) poster.style.display = 'none';
      video.style.display = 'block';
      video.play().catch(err => console.log('Autoplay prevented', err));
    } else {
      showToast('🎬 Emplacement VSL prêt — Ajoutez votre lien vidéo ou fichier MP4 !');
    }
  };

  playBtn.addEventListener('click', (e) => {
    e.stopPropagation();
    handlePlay();
  });

  if (poster) {
    poster.addEventListener('click', handlePlay);
  }
}

/* ==========================================================================
   2. EN-TÊTE FIXE AU DÉFILEMENT
   ========================================================================== */
function initHeaderScroll() {
  const header = document.querySelector('.header');
  if (!header) return;

  const handleScroll = () => {
    if (window.scrollY > 20) {
      header.classList.add('scrolled');
    } else {
      header.classList.remove('scrolled');
    }
  };

  window.addEventListener('scroll', handleScroll, { passive: true });
  handleScroll();
}

/* ==========================================================================
   3. MENU BURGER MOBILE
   ========================================================================== */
function initMobileMenu() {
  const burgerBtn = document.getElementById('burgerBtn');
  const navLinks = document.getElementById('navLinks');
  if (!burgerBtn || !navLinks) return;

  const toggleMenu = () => {
    const isOpen = navLinks.classList.contains('open');
    burgerBtn.classList.toggle('active');
    navLinks.classList.toggle('open');
    burgerBtn.setAttribute('aria-expanded', !isOpen);
    document.body.style.overflow = isOpen ? '' : 'hidden';
  };

  burgerBtn.addEventListener('click', toggleMenu);

  // Fermer le menu lors du clic sur un lien
  navLinks.querySelectorAll('a').forEach(link => {
    link.addEventListener('click', () => {
      if (navLinks.classList.contains('open')) {
        toggleMenu();
      }
    });
  });
}

/* ==========================================================================
   4. PROGRAMME DES LIVES (FILTRAGE DES ONGLETS)
   ========================================================================== */
const LIVES_DATA = {
  current: [
    {
      tag: "Masterclass Business",
      date: "Jeudi • 18h30 (En direct)",
      title: "Passer de 0 à 10 clients réguliers sans publicité payante",
      desc: "Étude concrète du tunnel d'acquisition organique de Julien, membre de la Community. Questions et réponses ouvertes.",
      author: "Julien B.",
      role: "Fondateur SaaS et Coach B2B",
      initials: "JB",
      avatar: "./img/avatar-julien.jpg"
    },
    {
      tag: "Atelier Collaboratif",
      date: "Vendredi • 14h00",
      title: "Co-working et Feedback en direct sur vos pages de vente",
      desc: "Session de review bienveillante : 4 volontaires présentent leur projet et reçoivent des retours critiques immédiats.",
      author: "Sophie M.",
      role: "Copywriter et Stratège",
      initials: "SM",
      avatar: "./img/avatar-sophie.jpg"
    },
    {
      tag: "Live Q&A",
      date: "Dimanche • 20h00",
      title: "Mastermind informel du dimanche : bilan et objectifs de la semaine",
      desc: "Le rendez-vous hebdomadaire sans filtre pour partager ses blocages, célébrer ses victoires et planifier sa semaine.",
      author: "Thomas R.",
      role: "Coach en leadership",
      initials: "TR",
      avatar: "./img/avatar-thomas.jpg"
    }
  ],
  upcoming: [
    {
      tag: "Conférence Invitée",
      date: "Mardi prochain • 19h00",
      title: "Automatiser son back-office de coaching avec l'IA et No-Code",
      desc: "Gagnez 10h par semaine grâce à des workflows simples et reproductibles sans aucune compétence technique préalable.",
      author: "Alexandre L.",
      role: "Expert No-Code",
      initials: "AL",
      avatar: "./img/avatar-alexandre.jpg"
    },
    {
      tag: "Pitch et Networking",
      date: "Jeudi prochain • 18h30",
      title: "Speed-Networking : Trouver son partenaire de projet",
      desc: "3 minutes par salle tournante pour présenter son projet, échanger ses compétences et déceler des synergies immédiates.",
      author: "Clara D.",
      role: "Community Manager",
      initials: "CD",
      avatar: "./img/avatar-clara.jpg"
    },
    {
      tag: "Masterclass Vente",
      date: "Samedi prochain • 11h00",
      title: "Closer ses offres à 4 chiffres avec éthique et sérénité",
      desc: "Démonstrations en direct d'appels de découverte et psychologie de conversion pour les coachs et indépendants.",
      author: "Marc V.",
      role: "Mentor Vente Haute Valeur",
      initials: "MV",
      avatar: "./img/avatar-marc.jpg"
    }
  ],
  replays: [
    {
      tag: "Replay Star ⭐️",
      date: "Replay HD disponible",
      title: "Le guide complet pour tarifer ses prestations de coaching",
      desc: "Plus de 450 vues en rediffusion. Fiche modèle de contrat et simulateur de rentabilité téléchargeable inclus.",
      author: "Élodie P.",
      role: "Coach Business",
      initials: "EP",
      avatar: "./img/avatar-elodie.jpg"
    },
    {
      tag: "Masterclass Replay",
      date: "Replay HD disponible",
      title: "Comment créer une communauté engagée autour de sa marque",
      desc: "Les 5 piliers psychologiques pour fidéliser ses premiers membres et générer du bouche-à-oreille naturel.",
      author: "Karim T.",
      role: "Créateur de communauté",
      initials: "KT",
      avatar: "./img/avatar-karim.jpg"
    },
    {
      tag: "Atelier Replay",
      date: "Replay HD disponible",
      title: "Lancer son podcast professionnel sans matériel coûteux",
      desc: "Workflow d'enregistrement, outils gratuits et stratégie d'invitation pour attirer des profils inspirants.",
      author: "Sarah N.",
      role: "Podcasteuse et Consultante",
      initials: "SN",
      avatar: "./img/avatar-sarahn.jpg"
    }
  ]
};

function initLiveScheduleTabs() {
  const tabs = document.querySelectorAll('.tab-btn');
  const container = document.getElementById('livesGrid');
  if (!tabs.length || !container) return;

  const prevBtn = document.getElementById('livesPrevBtn');
  const nextBtn = document.getElementById('livesNextBtn');
  const dotsContainer = document.getElementById('livesSliderDots');
  const wrapper = document.getElementById('livesSliderWrapper') || container.parentElement;

  let currentLiveSlide = 0;
  let liveAutoplayTimer = null;
  const liveAutoplayDelay = 3800;

  const getCustomLives = () => {
    try {
      const stored = localStorage.getItem('ov_community_custom_lives');
      return stored ? JSON.parse(stored) : [];
    } catch (e) {
      return [];
    }
  };

  const getParam = (param) => {
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.get(param)) return urlParams.get(param);
    if (window.location.hash.includes('?')) {
      const hashQuery = window.location.hash.split('?')[1];
      const hashParams = new URLSearchParams(hashQuery);
      return hashParams.get(param);
    }
    return null;
  };

  const newLiveId = getParam('new_live');

  const getLiveCards = () => container.querySelectorAll('.live-card');

  function updateLiveSlider() {
    const cards = getLiveCards();
    if (!cards.length) return;
    if (window.innerWidth > 768) {
      container.style.transform = 'none';
      return;
    }
    if (currentLiveSlide >= cards.length) currentLiveSlide = 0;
    if (currentLiveSlide < 0) currentLiveSlide = cards.length - 1;

    container.style.transform = `translateX(-${currentLiveSlide * 100}%)`;

    if (dotsContainer) {
      const dots = dotsContainer.querySelectorAll('.lives-slider-dot');
      dots.forEach((dot, idx) => {
        dot.classList.toggle('active', idx === currentLiveSlide);
      });
    }
  }

  function renderLiveDots() {
    if (!dotsContainer) return;
    dotsContainer.innerHTML = '';
    const cards = getLiveCards();
    cards.forEach((_, idx) => {
      const dot = document.createElement('button');
      dot.type = 'button';
      dot.className = `lives-slider-dot ${idx === currentLiveSlide ? 'active' : ''}`;
      dot.setAttribute('aria-label', `Voir session ${idx + 1}`);
      dot.addEventListener('click', (e) => {
        e.preventDefault();
        currentLiveSlide = idx;
        updateLiveSlider();
        resetLiveAutoplay();
      });
      dotsContainer.appendChild(dot);
    });
  }

  function nextLiveSlide() {
    const cards = getLiveCards();
    if (cards.length <= 1) return;
    currentLiveSlide = (currentLiveSlide + 1) % cards.length;
    updateLiveSlider();
  }

  function prevLiveSlide() {
    const cards = getLiveCards();
    if (cards.length <= 1) return;
    currentLiveSlide = (currentLiveSlide - 1 + cards.length) % cards.length;
    updateLiveSlider();
  }

  function startLiveAutoplay() {
    stopLiveAutoplay();
    if (window.innerWidth <= 768) {
      liveAutoplayTimer = setInterval(nextLiveSlide, liveAutoplayDelay);
    }
  }

  function stopLiveAutoplay() {
    if (liveAutoplayTimer) {
      clearInterval(liveAutoplayTimer);
      liveAutoplayTimer = null;
    }
  }

  function resetLiveAutoplay() {
    stopLiveAutoplay();
    startLiveAutoplay();
  }

  if (prevBtn && !prevBtn.dataset.bound) {
    prevBtn.dataset.bound = 'true';
    prevBtn.addEventListener('click', (e) => {
      e.preventDefault();
      prevLiveSlide();
      resetLiveAutoplay();
    });
  }
  if (nextBtn && !nextBtn.dataset.bound) {
    nextBtn.dataset.bound = 'true';
    nextBtn.addEventListener('click', (e) => {
      e.preventDefault();
      nextLiveSlide();
      resetLiveAutoplay();
    });
  }

  // Touch swipe support on wrapper
  if (wrapper && !wrapper.dataset.swipeBound) {
    wrapper.dataset.swipeBound = 'true';
    let touchStartX = 0;
    let touchEndX = 0;
    wrapper.addEventListener('touchstart', (e) => {
      touchStartX = e.changedTouches[0].screenX;
      stopLiveAutoplay();
    }, { passive: true });
    wrapper.addEventListener('touchend', (e) => {
      touchEndX = e.changedTouches[0].screenX;
      const diff = touchEndX - touchStartX;
      if (Math.abs(diff) > 40) {
        if (diff < 0) {
          nextLiveSlide();
        } else {
          prevLiveSlide();
        }
      }
      startLiveAutoplay();
    }, { passive: true });
  }

  // Handle window resize for lives slider
  window.addEventListener('resize', () => {
    if (window.innerWidth > 768) {
      stopLiveAutoplay();
      container.style.transform = 'none';
    } else {
      updateLiveSlider();
      startLiveAutoplay();
    }
  });

  const renderLives = (category) => {
    const customLives = getCustomLives().filter(item => (item.category || 'current') === category);
    const standardItems = LIVES_DATA[category] || LIVES_DATA.current;
    const allItems = [...customLives, ...standardItems];

    container.innerHTML = allItems.map(item => {
      const isNew = newLiveId && item.id === newLiveId;
      const highlightClass = isNew ? 'highlight-new-live' : '';
      const communityPill = item.isCustom 
        ? `<div class="live-community-badge">🤝 Proposé par un membre</div>` 
        : '';
      const avatarHtml = item.avatar 
        ? `<div class="host-avatar-img"><img src="${item.avatar}" alt="${item.author}" loading="lazy" onerror="this.parentElement.className='host-avatar'; this.parentElement.textContent='${item.initials || 'OV'}';"></div>`
        : `<div class="host-avatar">${item.initials}</div>`;

      return `
        <article class="live-card ${highlightClass}" id="${item.id || ''}">
          <div>
            <div class="live-card-top">
              <span class="live-tag">${item.tag}</span>
              <span class="live-date">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <circle cx="12" cy="12" r="10"></circle>
                  <polyline points="12 6 12 12 16 14"></polyline>
                </svg>
                ${item.date}
              </span>
            </div>
            ${communityPill}
            <h4 class="live-card-title">${item.title}</h4>
            <p class="live-card-desc">${item.desc}</p>
          </div>
          <div class="live-host">
            ${avatarHtml}
            <div>
              <div class="host-name">${item.author}</div>
              <div class="host-role">${item.role}</div>
            </div>
          </div>
        </article>
      `;
    }).join('');

    // Réinitialise le slider mobile pour le nouvel onglet
    currentLiveSlide = 0;
    renderLiveDots();
    updateLiveSlider();
    startLiveAutoplay();

    // Si une session vient d'être créée, défilement fluide vers la carte avec focus
    if (newLiveId) {
      setTimeout(() => {
        const targetCard = document.getElementById(newLiveId);
        if (targetCard) {
          targetCard.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
      }, 400);
    }
  };

  tabs.forEach(tab => {
    tab.addEventListener('click', () => {
      tabs.forEach(t => t.classList.remove('active'));
      tab.classList.add('active');
      const category = tab.getAttribute('data-tab');
      renderLives(category);
    });
  });

  // Si on arrive avec un new_live, déterminer son onglet
  let initialCategory = 'current';
  if (newLiveId) {
    const customList = getCustomLives();
    const found = customList.find(c => c.id === newLiveId);
    if (found && found.category) {
      initialCategory = found.category;
      tabs.forEach(t => {
        t.classList.toggle('active', t.getAttribute('data-tab') === initialCategory);
      });
    }
  }

  // Rendu initial
  renderLives(initialCategory);
}

/* ==========================================================================
   5. FOIRE AUX QUESTIONS (ACCORDÉON ACCESSIBLE)
   ========================================================================== */
function initFaqAccordion() {
  const faqItems = document.querySelectorAll('.faq-item');
  if (!faqItems.length) return;

  faqItems.forEach(item => {
    const trigger = item.querySelector('.faq-trigger');
    const content = item.querySelector('.faq-content');

    trigger.addEventListener('click', () => {
      const isOpen = item.classList.contains('active');

      // Fermer tous les autres éléments (optionnel pour clarté)
      faqItems.forEach(otherItem => {
        if (otherItem !== item) {
          otherItem.classList.remove('active');
          const otherTrigger = otherItem.querySelector('.faq-trigger');
          const otherContent = otherItem.querySelector('.faq-content');
          if (otherTrigger) otherTrigger.setAttribute('aria-expanded', 'false');
          if (otherContent) otherContent.style.maxHeight = null;
        }
      });

      if (isOpen) {
        item.classList.remove('active');
        trigger.setAttribute('aria-expanded', 'false');
        content.style.maxHeight = null;
      } else {
        item.classList.add('active');
        trigger.setAttribute('aria-expanded', 'true');
        content.style.maxHeight = content.scrollHeight + 'px';
      }
    });
  });
}

/* ==========================================================================
   6. SIMULATION INTERACTIVE DU HUB COMMUNAUTAIRE
   ========================================================================== */
function initLiveHubSimulation() {
  const chatContainer = document.getElementById('chatMessages');
  const viewerCounter = document.getElementById('viewerCount');
  if (!chatContainer) return;

  const messagesPool = [
    { name: "Maxime Coach", role: "Coach Sportif", text: "Ce conseil sur l'offre d'appel change tout !" },
    { name: "Camille R.", role: "Freelance Notion", text: "Je teste ça dès demain matin avec mes 2 prospects." },
    { name: "Damien V.", role: "Consultant B2B", text: "Est-ce qu'on aura la trame en replay ?" },
    { name: "Éléonore", role: "Coach Carrière", text: "Oui la rediffusion est postée dans le salon #replays !" },
    { name: "Sébastien P.", role: "Fondateur E-com", text: "Qui est partant pour un co-working virtuel vendredi 14h ?" },
    { name: "Inès B.", role: "Copywriter", text: "Partante Sébastien ! Je te MP dans #co-working." },
    { name: "Romain K.", role: "Coach Mental", text: "Le mastermind de dimanche m'a débloqué un contrat à 2k€. Merci One Vision 🙌" }
  ];

  let index = 0;
  setInterval(() => {
    const msgData = messagesPool[index % messagesPool.length];
    index++;

    const msgElement = document.createElement('div');
    msgElement.className = 'chat-msg';
    msgElement.innerHTML = `
      <div class="chat-sender">
        <span class="sender-name">${msgData.name}</span>
        <span class="sender-role">• ${msgData.role}</span>
      </div>
      <div class="chat-text">${msgData.text}</div>
    `;

    chatContainer.appendChild(msgElement);

    // Garder seulement les 6 derniers messages pour la propreté
    if (chatContainer.children.length > 6) {
      chatContainer.removeChild(chatContainer.children[0]);
    }

    chatContainer.scrollTop = chatContainer.scrollHeight;
  }, 4500);

  // Fluctuations légères du nombre de spectateurs en live
  if (viewerCounter) {
    let currentViewers = 42;
    setInterval(() => {
      const delta = (Math.floor(Math.random() * 3) - 1); // -1, 0, ou +1
      currentViewers = Math.max(38, Math.min(52, currentViewers + delta));
      viewerCounter.textContent = `${currentViewers} en direct`;
    }, 6000);
  }
}

/* ==========================================================================
   7. MODALE D'ADHÉSION et CONNEXION (GESTION NOUVEAU VS MEMBRE AYANT PAYÉ)
   ========================================================================== */
function initCheckoutModal() {
  const modal = document.getElementById('checkoutModal');
  if (!modal) return;

  const closeBtn = document.getElementById('modalCloseBtn');
  const checkoutForm = document.getElementById('checkoutForm');
  const loginForm = document.getElementById('loginForm');

  const viewJoin = document.getElementById('viewJoin');
  const viewLogin = document.getElementById('viewLogin');
  const viewSuccess = document.getElementById('viewSuccess');
  const successActionBtn = document.getElementById('successActionBtn');
  const successTitle = document.getElementById('successTitle');
  const successDesc = document.getElementById('successDesc');

  const tabLoginBtn = document.getElementById('tabLoginBtn');
  const tabJoinBtn = document.getElementById('tabJoinBtn');
  const authModalTitle = document.getElementById('authModalTitle');
  const authModalSubtitle = document.getElementById('authModalSubtitle');

  function setMode(mode) {
    if (viewSuccess) viewSuccess.style.display = 'none';

    const loginErr = document.getElementById('loginModalError');
    const joinErr = document.getElementById('joinModalError');
    if (loginErr) loginErr.style.display = 'none';
    if (joinErr) joinErr.style.display = 'none';

    if (mode === 'login') {
      if (tabLoginBtn) {
        tabLoginBtn.classList.add('active');
        tabLoginBtn.setAttribute('aria-selected', 'true');
      }
      if (tabJoinBtn) {
        tabJoinBtn.classList.remove('active');
        tabJoinBtn.setAttribute('aria-selected', 'false');
      }
      if (authModalTitle) authModalTitle.textContent = 'Espace Connexion';
      if (authModalSubtitle) authModalSubtitle.textContent = "Accédez à vos salons d'échanges, masterminds et replays HD.";

      if (viewJoin) viewJoin.style.display = 'none';
      if (viewLogin) viewLogin.style.display = 'block';
      const firstInput = viewLogin ? viewLogin.querySelector('input') : null;
      if (firstInput) setTimeout(() => firstInput.focus(), 80);
    } else {
      if (tabJoinBtn) {
        tabJoinBtn.classList.add('active');
        tabJoinBtn.setAttribute('aria-selected', 'true');
      }
      if (tabLoginBtn) {
        tabLoginBtn.classList.remove('active');
        tabLoginBtn.setAttribute('aria-selected', 'false');
      }
      if (authModalTitle) authModalTitle.textContent = 'Inscription Membre';
      if (authModalSubtitle) authModalSubtitle.textContent = 'Rejoignez le réseau One Vision et accédez à tous vos espaces.';

      if (viewLogin) viewLogin.style.display = 'none';
      if (viewJoin) viewJoin.style.display = 'block';
      const firstInput = viewJoin ? viewJoin.querySelector('input') : null;
      if (firstInput) setTimeout(() => firstInput.focus(), 80);
    }
  }

  if (tabLoginBtn) {
    tabLoginBtn.addEventListener('click', () => setMode('login'));
  }
  if (tabJoinBtn) {
    tabJoinBtn.addEventListener('click', () => setMode('join'));
  }

  const openModal = (mode = 'login') => {
    setMode(mode);
    modal.classList.add('open');
    modal.setAttribute('aria-hidden', 'false');
    document.body.style.overflow = 'hidden';
  };

  const closeModal = () => {
    modal.classList.remove('open');
    modal.setAttribute('aria-hidden', 'true');
    document.body.style.overflow = '';
  };

  // Synchronisation dynamique de l'interface : Nouveau visiteur vs Membre ayant déjà payé
  function updateMemberUI() {
    // En environnement PHP, l'état de session est géré directement par le serveur
    if (isPhpEnvironment()) {
      return;
    }

    const hasPaid = localStorage.getItem('ov_has_paid') === 'true';

    // 1. Bouton En-tête (Header)
    const headerBtn = document.querySelector('.header .nav-actions .open-checkout-btn, .header .nav-actions .open-login-btn, .header .nav-actions .open-dashboard-link, .header .nav-actions .open-join-flow-btn');
    if (headerBtn) {
      if (hasPaid) {
        headerBtn.className = 'btn btn-secondary open-dashboard-link';
        headerBtn.innerHTML = `
          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
            <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
            <polyline points="9 22 9 12 15 12 15 22"></polyline>
          </svg>
          <span>Mon Dashboard</span>
        `;
      } else {
        headerBtn.className = 'btn btn-primary open-join-flow-btn';
        headerBtn.innerHTML = `
          <span>Rejoindre le réseau</span>
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
            <line x1="5" y1="12" x2="19" y2="12"></line>
            <polyline points="12 5 19 12 12 19"></polyline>
          </svg>
        `;
      }
    }

    // 2. Bouton Hero VSL
    const heroBtn = document.querySelector('.hero-actions button, .hero-actions a');
    if (heroBtn) {
      if (hasPaid) {
        heroBtn.className = 'btn btn-primary btn-lg btn-pulse open-dashboard-link';
        heroBtn.innerHTML = `
          <span>Accéder à mon Dashboard</span>
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
            <polyline points="9 18 15 12 9 6"></polyline>
          </svg>
        `;
      } else {
        heroBtn.className = 'btn btn-primary btn-lg btn-pulse open-join-flow-btn';
        heroBtn.innerHTML = `
          <span>Rejoindre le réseau</span>
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
            <line x1="5" y1="12" x2="19" y2="12"></line>
            <polyline points="12 5 19 12 12 19"></polyline>
          </svg>
        `;
      }
    }

    // 3. Bouton Formule Tarif Unique (Section Comparatif)
    const pricingBtn = document.querySelector('.comparison-card button, .comparison-card a');
    if (pricingBtn) {
      if (hasPaid) {
        pricingBtn.className = 'btn btn-primary open-dashboard-link';
        pricingBtn.style.width = '100%';
        pricingBtn.innerHTML = `
          <span style="display:inline-flex;align-items:center;justify-content:center;gap:0.4rem;">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
              <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
              <polyline points="9 22 9 12 15 12 15 22"></polyline>
            </svg>
            <span>Accéder à mon Dashboard</span>
          </span>
        `;
      } else {
        pricingBtn.className = 'btn btn-primary open-join-flow-btn';
        pricingBtn.style.width = '100%';
        pricingBtn.innerHTML = `<span>Rejoindre le réseau</span>`;
      }
    }

    // 4. Espace de connexion : masquer "Nouveau ici ? Rejoindre pour 9€" pour ceux qui ont déjà payé
    const loginSwitch = document.getElementById('loginSwitchMode');
    if (loginSwitch) {
      if (hasPaid) {
        loginSwitch.innerHTML = `Espace Membre Actif • <button type="button" id="resetMemberBtn" style="color:#0f172a;text-decoration:underline;cursor:pointer;background:none;border:none;font-weight:700;">Changer de compte</button>`;
        const resetBtn = document.getElementById('resetMemberBtn');
        if (resetBtn) {
          resetBtn.addEventListener('click', () => {
            localStorage.removeItem('ov_has_paid');
            localStorage.removeItem('ov_member_name');
            localStorage.removeItem('ov_member_email');
            updateMemberUI();
            setMode('login');
            showToast("Session fermée. Vous êtes de retour en mode nouveau visiteur.");
          });
        }
      } else {
        loginSwitch.style.display = 'none';
      }
    }
  }

  // Initialisation de l'affichage selon le statut du visiteur
  updateMemberUI();

  // Écouteur global pour l'ouverture des pages et modales
  document.addEventListener('click', (e) => {
    const targetDashboard = e.target.closest('.open-dashboard-link');
    const targetJoinFlow = e.target.closest('.open-join-flow-btn');
    const targetJoin = e.target.closest('.open-checkout-btn');
    const targetLogin = e.target.closest('.open-login-btn');

    if (targetDashboard) {
      e.preventDefault();
      window.location.href = isPhpEnvironment() ? 'dashboard.php' : getAppUrl('dashboard.html');
      return;
    }

    if (targetJoinFlow || targetJoin || targetLogin) {
      e.preventDefault();
      const el = targetJoinFlow || targetJoin || targetLogin;
      const href = el.getAttribute('href');
      if (href && href !== '#' && href !== 'javascript:void(0)') {
        window.location.href = href;
        return;
      }
      window.location.href = isPhpEnvironment() ? 'login.php' : getAppUrl('login.html');
      return;
    }
  });

  // Bascule depuis le formulaire d'adhésion vers la connexion si bouton existant
  const switchToLoginBtn = document.getElementById('switchToLoginBtn');
  if (switchToLoginBtn) {
    switchToLoginBtn.addEventListener('click', () => setMode('login'));
  }

  if (closeBtn) {
    closeBtn.addEventListener('click', closeModal);
  }

  modal.addEventListener('click', (e) => {
    if (e.target === modal) {
      closeModal();
    }
  });

  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && modal.classList.contains('open')) {
      closeModal();
    }
  });

  // Boutons Google Auth (Connexion et Inscription)
  const googleBtns = modal.querySelectorAll('.google-auth-btn');
  googleBtns.forEach(btn => {
    btn.addEventListener('click', (e) => {
      e.preventDefault();
      const originalContent = btn.innerHTML;
      btn.disabled = true;
      btn.innerHTML = `
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="spin-icon" style="animation: spin 1s linear infinite;">
          <circle cx="12" cy="12" r="10" stroke-opacity="0.25"></circle>
          <path d="M12 2a10 10 0 0 1 10 10" stroke="currentColor"></path>
        </svg>
        <span>Connexion Google en cours...</span>
      `;

      if (isPhpEnvironment()) {
        const csrfEl = document.querySelector('input[name="csrf_token"]');
        const csrfToken = csrfEl ? csrfEl.value : '';
        const formData = new FormData();
        if (csrfToken) formData.append('csrf_token', csrfToken);

        fetch('login.php?action=google_auth', {
          method: 'POST',
          headers: {
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
          },
          body: formData
        })
        .then(res => res.json().then(data => ({ status: res.status, data })))
        .then(({ data }) => {
          if (data && data.success) {
            showToast("👋 Connexion Google réussie ! Accès à votre Dashboard...");
            setTimeout(() => {
              window.location.href = data.redirect || 'dashboard.php';
            }, 300);
          } else {
            btn.disabled = false;
            btn.innerHTML = originalContent;
            showToast("⚠️ " + (data && data.error ? data.error : "Erreur lors de la connexion Google."));
          }
        })
        .catch(() => {
          window.location.href = 'dashboard.php';
        });
        return;
      }

      // Mode statique HTML
      setTimeout(() => {
        localStorage.setItem('ov_member_name', 'Membre Google');
        localStorage.setItem('ov_member_email', 'membre.google@gmail.com');
        localStorage.setItem('ov_logged_in', 'true');
        updateMemberUI();
        const hasPaid = localStorage.getItem('ov_has_paid') === 'true';
        showToast("👋 Connexion Google réussie !");
        setTimeout(() => {
          window.location.href = hasPaid ? getAppUrl('dashboard.html') : getAppUrl('choisir-abonnement.html');
        }, 400);
      }, 500);
    });
  });

  // Soumission Inscription (checkoutForm)
  if (checkoutForm) {
    checkoutForm.addEventListener('submit', (e) => {
      e.preventDefault();
      const nameInput = document.getElementById('memberName');
      const memberName = nameInput && nameInput.value.trim() ? nameInput.value.trim() : '';
      const emailInput = document.getElementById('memberEmail');
      const memberEmail = emailInput && emailInput.value.trim() ? emailInput.value.trim() : '';
      const passInput = document.getElementById('memberPassword');
      const submitBtn = checkoutForm.querySelector('button[type="submit"]');
      const originalText = submitBtn.innerHTML;
      const errorBox = document.getElementById('joinModalError');

      if (errorBox) {
        errorBox.style.display = 'none';
      }

      submitBtn.disabled = true;
      submitBtn.innerHTML = `
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="spin-icon" style="animation: spin 1s linear infinite;">
          <circle cx="12" cy="12" r="10" stroke-opacity="0.25"></circle>
          <path d="M12 2a10 10 0 0 1 10 10" stroke="currentColor"></path>
        </svg>
        <span>Création de votre compte...</span>
      `;

      if (isPhpEnvironment()) {
        const formData = new FormData(checkoutForm);
        if (!formData.get('full_name') && memberName) formData.append('full_name', memberName);
        if (!formData.get('email') && memberEmail) formData.append('email', memberEmail);
        if (!formData.get('password') && passInput) formData.append('password', passInput.value);

        fetch('register.php', {
          method: 'POST',
          headers: {
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
          },
          body: formData
        })
        .then(res => res.json().then(data => ({ status: res.status, data })))
        .then(({ data }) => {
          if (data && data.success) {
            showToast("✨ Inscription validée ! Accès à votre Dashboard...");
            setTimeout(() => {
              window.location.href = data.redirect || 'dashboard.php';
            }, 300);
          } else {
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalText;
            const msg = (data && data.error) ? data.error : "Une erreur est survenue lors de l'inscription.";
            if (errorBox) {
              const errSpan = errorBox.querySelector('.err-text');
              if (errSpan) errSpan.textContent = msg;
              errorBox.style.display = 'flex';
            } else {
              showToast("⚠️ " + msg);
            }
          }
        })
        .catch(() => {
          checkoutForm.submit();
        });
        return;
      }

      // Mode statique HTML
      setTimeout(() => {
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalText;
        if (memberName) localStorage.setItem('ov_member_name', memberName);
        if (memberEmail) localStorage.setItem('ov_member_email', memberEmail);
        localStorage.setItem('ov_logged_in', 'true');
        updateMemberUI();
        showToast("✨ Inscription validée ! Veuillez choisir votre formule.");
        setTimeout(() => {
          window.location.href = getAppUrl('choisir-abonnement.html');
        }, 500);
      }, 600);
    });
  }

  // Soumission Connexion Membre -> Redirection directe vers dashboard
  if (loginForm) {
    loginForm.addEventListener('submit', (e) => {
      e.preventDefault();
      const emailInput = document.getElementById('loginEmail');
      const passInput = document.getElementById('loginPassword');
      const submitBtn = loginForm.querySelector('button[type="submit"]');
      const originalText = submitBtn.innerHTML;
      const errorBox = document.getElementById('loginModalError');

      if (errorBox) {
        errorBox.style.display = 'none';
      }

      submitBtn.disabled = true;
      submitBtn.innerHTML = `
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="spin-icon" style="animation: spin 1s linear infinite;">
          <circle cx="12" cy="12" r="10" stroke-opacity="0.25"></circle>
          <path d="M12 2a10 10 0 0 1 10 10" stroke="currentColor"></path>
        </svg>
        Connexion en cours...
      `;

      if (isPhpEnvironment()) {
        const formData = new FormData(loginForm);
        if (!formData.get('email') && emailInput) formData.append('email', emailInput.value);
        if (!formData.get('password') && passInput) formData.append('password', passInput.value);

        fetch('login.php', {
          method: 'POST',
          headers: {
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
          },
          body: formData
        })
        .then(res => res.json().then(data => ({ status: res.status, data })))
        .then(({ status, data }) => {
          if (data && data.success) {
            showToast("👋 Connexion réussie ! Redirection vers votre Dashboard...");
            setTimeout(() => {
              window.location.href = data.redirect || 'dashboard.php';
            }, 300);
          } else {
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalText;
            const msg = (data && data.error) ? data.error : "Email ou mot de passe incorrect.";
            if (errorBox) {
              const errSpan = errorBox.querySelector('.err-text');
              if (errSpan) errSpan.textContent = msg;
              errorBox.style.display = 'flex';
            } else {
              showToast("⚠️ " + msg);
            }
          }
        })
        .catch(() => {
          loginForm.submit();
        });
        return;
      }

      setTimeout(() => {
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalText;

        localStorage.setItem('ov_logged_in', 'true');
        updateMemberUI();

        const hasPaid = localStorage.getItem('ov_has_paid') === 'true';
        if (hasPaid) {
          showToast("👋 Connexion réussie ! Redirection vers votre Dashboard...");
          setTimeout(() => {
            window.location.href = getAppUrl('dashboard.html');
          }, 500);
        } else {
          showToast("👋 Connexion réussie ! Veuillez finaliser votre abonnement.");
          setTimeout(() => {
            window.location.href = getAppUrl('choisir-abonnement.html');
          }, 500);
        }
        loginForm.reset();
      }, 600);
    });
  }

  if (successActionBtn) {
    successActionBtn.addEventListener('click', () => {
      closeModal();
      window.location.href = isPhpEnvironment() ? 'dashboard.php' : getAppUrl('dashboard.html');
    });
  }
}

/* ==========================================================================
   MOTEUR DE FACTURATION OFFICIELLE et COMPTABILISATION SÉQUENTIELLE ONE VISION
   ========================================================================== */

function downloadBlobFile(filename, content, mimeType) {
  const blob = new Blob([content], { type: mimeType });
  const url = URL.createObjectURL(blob);
  const a = document.createElement('a');
  a.href = url;
  a.download = filename;
  document.body.appendChild(a);
  a.click();
  document.body.removeChild(a);
  URL.revokeObjectURL(url);
  if (typeof showToast === 'function') {
    showToast(`📥 Téléchargement lancé : ${filename}`);
  }
}

function formatFrenchDate(dateObj = new Date()) {
  const months = ['Janvier', 'Février', 'Mars', 'Avril', 'Mai', 'Juin', 'Juillet', 'Août', 'Septembre', 'Octobre', 'Novembre', 'Décembre'];
  const day = dateObj.getDate();
  const month = months[dateObj.getMonth()];
  const year = dateObj.getFullYear();
  return `${day} ${month} ${year}`;
}

const INVOICE_REGISTRY_KEY = 'ov_invoices_registry';
const INVOICE_COUNTER_KEY = 'ov_invoices_counter';

function getInvoicesRegistry() {
  try {
    const list = JSON.parse(localStorage.getItem(INVOICE_REGISTRY_KEY) || '[]');
    if (Array.isArray(list) && list.length > 0) return list;
  } catch(e) {}

  const initial = [
    {
      invCode: 'OV-2026-01',
      sequence: 1,
      clientName: localStorage.getItem('ov_member_name') || 'Désiré Gk',
      clientEmail: localStorage.getItem('ov_member_email') || 'membre@onevision.community',
      dateLabel: '24 Septembre 2026',
      paymentMethod: localStorage.getItem('ov_payment_method') || 'Carte Bancaire (•••• 4242)',
      amountTTC: '9,00 € TTC',
      amountHT: '7,50 €',
      tvaRate: '20 %',
      tvaAmount: '1,50 €',
      serviceTitle: 'Abonnement One Vision Community — Formule Illimitée',
      serviceDesc: "Accès illimité aux Sessions Live Mastermind, salons d'entraide, replays HD et outils business."
    }
  ];
  localStorage.setItem(INVOICE_REGISTRY_KEY, JSON.stringify(initial));
  localStorage.setItem(INVOICE_COUNTER_KEY, '1');
  return initial;
}

function generateNewInvoice({ clientName, clientEmail, paymentMethod }) {
  const currentInvoices = getInvoicesRegistry();
  let counter = parseInt(localStorage.getItem(INVOICE_COUNTER_KEY) || '1', 10);
  counter += 1;
  localStorage.setItem(INVOICE_COUNTER_KEY, String(counter));

  const padNum = String(counter).padStart(2, '0');
  const invCode = `OV-2026-${padNum}`;
  const dateLabel = formatFrenchDate(new Date());

  const newInvoice = {
    invCode: invCode,
    sequence: counter,
    clientName: (clientName && clientName.trim()) ? clientName.trim() : (localStorage.getItem('ov_member_name') || 'Désiré Gk'),
    clientEmail: (clientEmail && clientEmail.trim()) ? clientEmail.trim() : (localStorage.getItem('ov_member_email') || 'membre@onevision.community'),
    dateLabel: dateLabel,
    paymentMethod: paymentMethod || localStorage.getItem('ov_payment_method') || 'Carte Bancaire (•••• 4242)',
    amountTTC: '9,00 € TTC',
    amountHT: '7,50 €',
    tvaRate: '20 %',
    tvaAmount: '1,50 €',
    serviceTitle: 'Abonnement One Vision Community — Formule Illimitée',
    serviceDesc: "Accès illimité aux Sessions Live Mastermind, salons d'entraide, replays HD et outils business."
  };

  currentInvoices.unshift(newInvoice);
  localStorage.setItem(INVOICE_REGISTRY_KEY, JSON.stringify(currentInvoices));
  localStorage.setItem('ov_last_generated_invoice', JSON.stringify(newInvoice));
  return newInvoice;
}

function getInvoiceTemplateHtml(invoiceDataOrName, invCodeParam, dateLabelParam, paymentMethodParam, clientEmailParam) {
  let inv = {};
  if (typeof invoiceDataOrName === 'object' && invoiceDataOrName !== null) {
    inv = invoiceDataOrName;
  } else {
    inv = {
      clientName: invoiceDataOrName,
      invCode: invCodeParam,
      dateLabel: dateLabelParam,
      paymentMethod: paymentMethodParam,
      clientEmail: clientEmailParam
    };
  }

  const clientName = inv.clientName || localStorage.getItem('ov_member_name') || 'Désiré Gk';
  const clientEmail = inv.clientEmail || localStorage.getItem('ov_member_email') || 'membre@onevision.community';
  const invCode = inv.invCode || 'OV-2026-01';
  const dateLabel = inv.dateLabel || formatFrenchDate();
  const paymentMethod = inv.paymentMethod || localStorage.getItem('ov_payment_method') || 'Carte Bancaire (•••• 4242)';

  const isMobileMoney = paymentMethod.toLowerCase().includes('mobile money') || paymentMethod.toLowerCase().includes('orange') || paymentMethod.toLowerCase().includes('wave') || paymentMethod.toLowerCase().includes('mtn');
  const paymentGateway = isMobileMoney ? 'Paiement Mobile Sécurisé (Mobile Money)' : 'Stripe Payments Europe';

  const itemTitle = inv.serviceTitle || 'Abonnement One Vision Community — Formule Illimitée';
  const itemDesc = inv.serviceDesc || "Accès illimité aux Sessions Live Mastermind, salons d'entraide, replays HD et outils business.";
  const qty = '1';
  const unitPriceHT = inv.amountHT || '7,50 €';
  const tvaRate = inv.tvaRate || '20 %';
  const totalHT = inv.amountHT || '7,50 €';
  const totalTVA = inv.tvaAmount || '1,50 €';
  const totalTTC = inv.amountTTC || '9,00 € TTC';

  return `<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Facture Officielle ${invCode} - One Vision Community</title>
  
  <!-- Google Fonts : Great Vibes et Plus Jakarta Sans (Identique au Header du site) -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Great+Vibes&family=Plus+Jakarta+Sans:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">

  <style>
    *, *::before, *::after {
      box-sizing: border-box;
      margin: 0;
      padding: 0;
    }

    body {
      background: #f1f5f9;
      color: #0f172a;
      font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
      padding: 40px 20px;
      line-height: 1.5;
      -webkit-font-smoothing: antialiased;
    }

    .print-bar {
      max-width: 820px;
      margin: 0 auto 20px auto;
      display: flex;
      justify-content: space-between;
      align-items: center;
      gap: 12px;
    }

    .btn-action {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      padding: 10px 20px;
      border-radius: 8px;
      font-weight: 700;
      font-size: 13.5px;
      cursor: pointer;
      text-decoration: none;
      transition: all 0.2s ease;
      border: none;
    }

    .btn-print {
      background: #0284c7;
      color: #ffffff;
      box-shadow: 0 4px 12px rgba(2, 132, 199, 0.25);
    }
    .btn-print:hover {
      background: #0369a1;
      transform: translateY(-1px);
    }

    .btn-back {
      background: #ffffff;
      color: #475569;
      border: 1px solid #cbd5e1;
    }
    .btn-back:hover {
      background: #f8fafc;
      color: #0f172a;
    }

    .invoice-wrapper {
      max-width: 820px;
      margin: 0 auto;
      background: #ffffff;
      border: 1px solid #e2e8f0;
      border-radius: 14px;
      padding: 48px;
      box-shadow: 0 12px 35px rgba(15, 23, 42, 0.06);
    }

    /* 1. EN-TÊTE : LOGO OFFICIEL DU SITE + INFOS LÉGALES et MÉTA */
    .invoice-top {
      display: flex;
      justify-content: space-between;
      align-items: flex-start;
      padding-bottom: 28px;
      border-bottom: 2px solid #f1f5f9;
      gap: 24px;
    }

    .logo-brand-header {
      display: flex;
      align-items: center;
      gap: 14px;
      text-decoration: none;
    }

    .logo-icon-box {
      width: 46px;
      height: 46px;
      border-radius: 10px;
      background: linear-gradient(135deg, #0f172a 0%, #334155 100%);
      display: flex;
      align-items: center;
      justify-content: center;
      color: #ffffff;
      font-weight: 900;
      font-size: 17px;
      letter-spacing: -0.04em;
      box-shadow: 0 4px 12px rgba(15, 23, 42, 0.15);
      flex-shrink: 0;
    }

    .logo-text-box {
      display: flex;
      flex-direction: column;
      line-height: 1.15;
    }

    .logo-brand-name {
      font-weight: 800;
      font-size: 24px;
      letter-spacing: -0.025em;
      color: #0f172a;
      display: inline-flex;
      align-items: baseline;
    }

    .logo-cursive-one {
      font-family: 'Great Vibes', 'Alex Brush', cursive;
      font-weight: 400;
      font-size: 34px;
      line-height: 0.8;
      display: inline-block;
      color: #0284c7;
      margin-right: 6px;
      vertical-align: -2px;
      letter-spacing: 0.02em;
    }

    .logo-sub-name {
      font-weight: 700;
      font-size: 11px;
      letter-spacing: 0.22em;
      text-transform: uppercase;
      color: #64748b;
      margin-top: 2px;
    }

    .brand-legal {
      font-size: 11.5px;
      color: #64748b;
      margin-top: 10px;
      line-height: 1.65;
    }

    .brand-legal strong {
      color: #1e293b;
      font-weight: 700;
    }

    .invoice-meta-right {
      text-align: right;
      display: flex;
      flex-direction: column;
      align-items: flex-end;
    }

    .status-badge {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      background: #dcfce7;
      color: #15803d;
      border: 1px solid #bbf7d0;
      font-size: 12px;
      font-weight: 800;
      padding: 5px 14px;
      border-radius: 20px;
      text-transform: uppercase;
      letter-spacing: 0.04em;
      margin-bottom: 10px;
    }

    .badge-dot {
      font-size: 10px;
      color: #16a34a;
    }

    .invoice-code {
      font-size: 20px;
      font-weight: 800;
      color: #0f172a;
      letter-spacing: -0.01em;
      line-height: 1.2;
    }

    .invoice-dates {
      font-size: 12.5px;
      color: #64748b;
      margin-top: 6px;
      line-height: 1.6;
    }

    .invoice-dates strong {
      color: #334155;
    }

    /* 2. PARTIES PRENANTES */
    .parties-grid {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 40px;
      padding: 26px 0;
      border-bottom: 1px solid #f1f5f9;
    }

    .party-card {
      background: #fafafa;
      border: 1px solid #f1f5f9;
      border-radius: 10px;
      padding: 18px 20px;
    }

    .party-label {
      font-size: 11px;
      font-weight: 800;
      text-transform: uppercase;
      letter-spacing: 0.08em;
      color: #0284c7;
      margin-bottom: 8px;
    }

    .party-name {
      font-size: 15.5px;
      font-weight: 800;
      color: #0f172a;
      margin-bottom: 4px;
    }

    .party-info {
      font-size: 12.5px;
      color: #475569;
      line-height: 1.65;
    }

    /* 3. TABLEAU DES PRESTATIONS (ALIGNEMENT STRICT SUR UNE SEULE LIGNE) */
    .table-container {
      margin: 28px 0 24px 0;
      overflow-x: auto;
    }

    .invoice-table {
      width: 100%;
      border-collapse: collapse;
      table-layout: fixed;
    }

    .invoice-table th {
      background: #f8fafc;
      padding: 13px 14px;
      font-size: 11px;
      font-weight: 800;
      color: #475569;
      border-top: 1px solid #e2e8f0;
      border-bottom: 1px solid #e2e8f0;
      text-transform: uppercase;
      letter-spacing: 0.06em;
      white-space: nowrap;
    }

    .invoice-table td {
      padding: 16px 14px;
      font-size: 13px;
      color: #334155;
      border-bottom: 1px solid #f1f5f9;
      vertical-align: middle;
    }

    .col-desc { text-align: left; }
    .col-qty { text-align: center; }
    .col-pu { text-align: right; }
    .col-tva { text-align: right; }
    .col-total { text-align: right; }

    .nowrap {
      white-space: nowrap;
    }

    .item-title {
      font-weight: 700;
      color: #0f172a;
      font-size: 13.5px;
      line-height: 1.4;
    }

    .item-desc {
      font-size: 12px;
      color: #64748b;
      margin-top: 4px;
      line-height: 1.45;
    }

    .qty-pill {
      display: inline-block;
      background: #f1f5f9;
      color: #0f172a;
      font-weight: 700;
      padding: 2px 10px;
      border-radius: 6px;
      font-size: 12px;
    }

    /* 4. ZONE DES TOTAUX */
    .totals-area {
      display: flex;
      justify-content: flex-end;
      margin-bottom: 24px;
    }

    .totals-box {
      width: 320px;
      background: #f8fafc;
      border: 1px solid #e2e8f0;
      border-radius: 10px;
      padding: 16px 20px;
    }

    .total-row {
      display: flex;
      justify-content: space-between;
      align-items: center;
      padding: 6px 0;
      font-size: 13px;
      color: #64748b;
    }

    .total-row strong {
      color: #1e293b;
    }

    .total-row.final {
      border-top: 2px solid #0f172a;
      padding-top: 10px;
      margin-top: 8px;
      font-size: 16.5px;
      font-weight: 800;
      color: #0f172a;
    }

    .total-row.final .total-amount-highlight {
      color: #0284c7;
    }

    /* 5. ENCADRÉ DE RÈGLEMENT ACQUITTÉ */
    .receipt-box {
      background: #f0fdf4;
      border: 1px solid #bbf7d0;
      border-radius: 10px;
      padding: 14px 20px;
      margin-bottom: 26px;
      display: flex;
      justify-content: space-between;
      align-items: center;
      flex-wrap: wrap;
      gap: 12px;
    }

    .receipt-text {
      font-size: 12.5px;
      font-weight: 700;
      color: #166534;
      display: flex;
      align-items: center;
      gap: 6px;
    }

    .receipt-amount {
      font-size: 13px;
      color: #15803d;
      font-weight: 800;
      background: #ffffff;
      padding: 4px 12px;
      border-radius: 6px;
      border: 1px solid #bbf7d0;
    }

    /* 6. PIED DE PAGE LÉGAL */
    .legal-footer {
      border-top: 1px solid #f1f5f9;
      padding-top: 20px;
      font-size: 11.5px;
      color: #94a3b8;
      text-align: center;
      line-height: 1.7;
    }

    /* OPTIMISATION IMPRESSION / PDF */
    @media print {
      body {
        background: #ffffff;
        padding: 0;
      }
      .print-bar {
        display: none !important;
      }
      .invoice-wrapper {
        border: none;
        box-shadow: none;
        padding: 0;
        max-width: 100%;
      }
      @page {
        margin: 12mm 15mm;
        size: A4 portrait;
      }
    }

    @media (max-width: 640px) {
      .invoice-wrapper { padding: 24px 18px; }
      .invoice-top { flex-direction: column; align-items: flex-start; }
      .invoice-meta-right { text-align: left; align-items: flex-start; }
      .parties-grid { grid-template-columns: 1fr; gap: 16px; }
      .totals-box { width: 100%; }
      .receipt-box { flex-direction: column; align-items: flex-start; }
    }
  </style>
</head>
<body>

  <div class="print-bar">
    <a href="dashboard.html" class="btn-action btn-back">← Retour au Dashboard</a>
    <button class="btn-action btn-print" onclick="window.print()">
      🖨️ Imprimer / Enregistrer en PDF
    </button>
  </div>

  <div class="invoice-wrapper">
    <div class="invoice-top">
      <div>
        <div class="logo-brand-header">
          <div class="logo-icon-box">OV</div>
          <div class="logo-text-box">
            <div class="logo-brand-name"><span class="logo-cursive-one">One</span> Vision</div>
            <div class="logo-sub-name">Community</div>
          </div>
        </div>
        <div class="brand-legal">
          <strong>ONE VISION COMMUNITY SAS</strong> • Capital de 10 000 €<br>
          SIRET : 912 345 678 00014 • RCS Paris B 912 345 678<br>
          N° TVA Intracommunautaire : FR 32 912345678 • contact@onevision.community
        </div>
      </div>

      <div class="invoice-meta-right">
        <div class="status-badge">
          <span class="badge-dot">●</span> Facture Acquittée
        </div>
        <div class="invoice-code">FACTURE N° ${invCode}</div>
        <div class="invoice-dates">
          <div><strong>Date :</strong> ${dateLabel}</div>
          <div><strong>Moyen de règlement :</strong> ${escapeHtml(paymentMethod)}</div>
        </div>
      </div>
    </div>

    <div class="parties-grid">
      <div class="party-card">
        <div class="party-label">Émetteur</div>
        <div class="party-name">ONE VISION COMMUNITY SAS</div>
        <div class="party-info">
          128 Boulevard Saint-Germain<br>
          75006 Paris, France<br>
          Email : contact@onevision.community
        </div>
      </div>

      <div class="party-card">
        <div class="party-label">Facturé à (Client)</div>
        <div class="party-name">${escapeHtml(clientName)}</div>
        <div class="party-info">
          Membre One Vision Community<br>
          Email : ${escapeHtml(clientEmail)}
        </div>
      </div>
    </div>

    <div class="table-container">
      <table class="invoice-table">
        <colgroup>
          <col style="width: 48%;">
          <col style="width: 10%;">
          <col style="width: 14%;">
          <col style="width: 12%;">
          <col style="width: 16%;">
        </colgroup>
        <thead>
          <tr>
            <th class="col-desc">Désignation de la prestation</th>
            <th class="col-qty">Qté</th>
            <th class="col-pu">P.U. HT</th>
            <th class="col-tva">TVA</th>
            <th class="col-total">Total HT</th>
          </tr>
        </thead>
        <tbody>
          <tr>
            <td class="col-desc">
              <div class="item-title">${escapeHtml(itemTitle)}</div>
              <div class="item-desc">${escapeHtml(itemDesc)}</div>
            </td>
            <td class="col-qty nowrap"><span class="qty-pill">${qty}</span></td>
            <td class="col-pu nowrap">${unitPriceHT}</td>
            <td class="col-tva nowrap">${tvaRate}</td>
            <td class="col-total nowrap"><strong>${totalHT}</strong></td>
          </tr>
        </tbody>
      </table>
    </div>

    <div class="totals-area">
      <div class="totals-box">
        <div class="total-row">
          <span>Total HT :</span>
          <strong class="nowrap">${totalHT}</strong>
        </div>
        <div class="total-row">
          <span>TVA (20 %) :</span>
          <strong class="nowrap">${totalTVA}</strong>
        </div>
        <div class="total-row final">
          <span>Total TTC Réglé :</span>
          <span class="total-amount-highlight nowrap">${totalTTC}</span>
        </div>
      </div>
    </div>

    <div class="receipt-box">
      <div class="receipt-text">
        ✓ Règlement validé et sécurisé via ${escapeHtml(paymentGateway)}
      </div>
      <div class="receipt-amount nowrap">
        Montant acquitté : ${totalTTC}
      </div>
    </div>

    <div class="legal-footer">
      Facture acquittée le ${dateLabel}. Aucun escompte accordé pour paiement comptant.<br>
      TVA acquittée d'après les débits. Merci pour votre confiance et bienvenue dans l'aventure One Vision !
    </div>
  </div>
</body>
</html>`;
}

function triggerInvoiceDownload(invoiceOrCode, optionalDate) {
  let invObj = null;
  if (typeof invoiceOrCode === 'object' && invoiceOrCode !== null) {
    invObj = invoiceOrCode;
  } else {
    const registry = getInvoicesRegistry();
    invObj = registry.find(item => item.invCode === invoiceOrCode);
    if (!invObj) {
      invObj = {
        invCode: invoiceOrCode || 'OV-2026-01',
        dateLabel: optionalDate || formatFrenchDate(),
        clientName: localStorage.getItem('ov_member_name') || 'Désiré Gk',
        clientEmail: localStorage.getItem('ov_member_email') || 'membre@onevision.community',
        paymentMethod: localStorage.getItem('ov_payment_method') || 'Carte Bancaire (•••• 4242)',
        amountTTC: '9,00 € TTC',
        amountHT: '7,50 €',
        tvaRate: '20 %',
        tvaAmount: '1,50 €',
        serviceTitle: 'Abonnement One Vision Community — Formule Illimitée',
        serviceDesc: "Accès illimité aux Sessions Live Mastermind, salons d'entraide, replays HD et outils business."
      };
    }
  }

  const htmlContent = getInvoiceTemplateHtml(invObj);
  downloadBlobFile(`Facture_${invObj.invCode}.html`, htmlContent, 'text/html;charset=utf-8;');
  if (typeof showToast === 'function') {
    showToast(`📥 Facture #${invObj.invCode} téléchargée avec succès.`);
  }

  const printWin = window.open('', '_blank');
  if (printWin) {
    printWin.document.write(htmlContent);
    printWin.document.close();
  }
}

/* ==========================================================================
   PAGE CHECKOUT DÉDIÉE (CHECKOUT.HTML / CHECKOUT.PHP)
   ========================================================================== */
function initCheckoutPage() {
  const checkoutForm = document.getElementById('checkoutPaymentForm');
  if (!checkoutForm) return;

  const nameInput = document.getElementById('checkoutName');
  const emailInput = document.getElementById('checkoutEmail');
  const passwordInput = document.getElementById('checkoutPassword');

  // Sélecteur de méthode de paiement
  const methodCard = document.getElementById('methodCard');
  const methodMobileMoney = document.getElementById('methodMobileMoney');
  const paymentMethodHidden = document.getElementById('paymentMethodHidden');
  const cardDetailsBox = document.getElementById('cardDetailsBox');
  const mobileMoneyDetailsBox = document.getElementById('mobileMoneyDetailsBox');

  // Champs Carte Bancaire
  const cardInput = document.getElementById('cardNumber');
  const expInput = document.getElementById('cardExp');
  const cvcInput = document.getElementById('cardCvc');
  const cardHolderInput = document.getElementById('cardHolder');

  // Champs et Éléments Mobile Money / Scan QR Code
  const momoCountryPrefix = document.getElementById('momoCountryPrefix');
  const momoPhone = document.getElementById('momoPhone');
  const momoOperatorCards = document.querySelectorAll('.momo-operator-card');
  const qrOperatorBadge = document.getElementById('qrOperatorBadge');
  const qrLoadingSpinner = document.getElementById('qrLoadingSpinner');
  const momoQrImage = document.getElementById('momoQrImage');
  const qrSuccessOverlay = document.getElementById('qrSuccessOverlay');
  const btnOpenMobileApp = document.getElementById('btnOpenMobileApp');
  const btnOpenMobileAppText = document.getElementById('btnOpenMobileAppText');
  const momoInstructionsContent = document.getElementById('momoInstructionsContent');
  const liveDetectionStatusText = document.getElementById('liveDetectionStatusText');
  const momoDirectLink = document.getElementById('momoDirectLink');
  const sbTl = document.getElementById('sbTl');
  const sbTr = document.getElementById('sbTr');
  const sbBl = document.getElementById('sbBl');
  const sbBr = document.getElementById('sbBr');

  // Configuration par opérateur Mobile Money pour l'espace d'attente
  const operatorConfig = {
    wave: {
      name: 'Wave',
      badge: "🌊 Scannez avec l'application Wave ou confirmez sur votre mobile",
      color: '#0284c7',
      bg: '#f0f9ff',
      btnText: 'Valider mon paiement',
      instructions: `
        <div>• <strong>Sur votre téléphone :</strong> Finalisez la validation sur votre mobile ou ouvrez Wave.</div>
        <div>• <strong>Par scan :</strong> Ouvrez l'application Wave, touchez l'icône « Scanner » et visez le code ci-dessus pour régler <strong>5 900 FCFA</strong>.</div>
      `
    },
    orange: {
      name: 'Orange Money',
      badge: '🍊 Scannez ou composez #144*82# pour Orange Money',
      color: '#ea580c',
      bg: '#fff7ed',
      btnText: 'Valider mon paiement',
      instructions: `
        <div>• <strong>Sur votre téléphone :</strong> Finalisez la confirmation sur votre mobile ou validez la notification USSD.</div>
        <div>• <strong>Code d'autorisation :</strong> Composez le <strong>#144*82#</strong> (option 2) si votre code d'autorisation vous est demandé.</div>
      `
    },
    mtn: {
      name: 'MTN MoMo',
      badge: '🟡 Scannez ou validez avec MTN MoMo',
      color: '#ca8a04',
      bg: '#fefce8',
      btnText: 'Valider mon paiement',
      instructions: `
        <div>• <strong>Sur votre mobile :</strong> Validez la notification push reçue sur votre téléphone avec votre code secret MTN.</div>
        <div>• Vous pouvez également scanner le QR Code avec votre smartphone.</div>
      `
    },
    moov: {
      name: 'Moov Money',
      badge: '🟢 Scannez ou validez avec Moov Money',
      color: '#16a34a',
      bg: '#f0fdf4',
      btnText: 'Valider mon paiement',
      instructions: `
        <div>• <strong>Sur votre mobile :</strong> Validez le paiement de <strong>5 900 FCFA</strong> avec votre code secret Moov Money.</div>
      `
    }
  };

  // Éléments du formulaire multi-étapes
  const checkoutStep1 = document.getElementById('checkoutStep1');
  const checkoutStep2 = document.getElementById('checkoutStep2');
  const stepPill1 = document.getElementById('stepPill1');
  const stepPill2 = document.getElementById('stepPill2');
  const stepPillNum1 = document.getElementById('stepPillNum1');
  const stepPillNum2 = document.getElementById('stepPillNum2');
  const goToStep2Btn = document.getElementById('goToStep2Btn');
  const backToStep1Btn = document.getElementById('backToStep1Btn');
  const step2SummaryName = document.getElementById('step2SummaryName');
  const step2SummaryEmail = document.getElementById('step2SummaryEmail');

  // Soumission
  const submitBtn = document.getElementById('submitPaymentBtn');
  const submitText = document.getElementById('submitPaymentText');

  // Éléments Mobile Money
  const momoOpenedNotice = document.getElementById('momoOpenedNotice');
  const momoCountrySelect = document.getElementById('momoCountry');
  const momoPhoneInput = document.getElementById('momoPhone');
  const momoFormatHintText = document.getElementById('momoFormatHintText');
  const momoPriceBadge = document.getElementById('momoPriceBadge');

  // Éléments Vérification 3D-Secure Bancaire
  const threeDSecureModal = document.getElementById('threeDSecureModal');
  const threeDSIconPending = document.getElementById('threeDSIconPending');
  const threeDSIconSuccess = document.getElementById('threeDSIconSuccess');
  const threeDSTitle = document.getElementById('threeDSTitle');
  const threeDSDesc = document.getElementById('threeDSDesc');
  const threeDSHolder = document.getElementById('threeDSHolder');
  const threeDSCardMasked = document.getElementById('threeDSCardMasked');
  const threeDSProgressFill = document.getElementById('threeDSProgressFill');

  let currentPaymentMethod = 'card'; // 'card' ou 'mobile_money'
  let selectedOperator = 'wave';
  let activeMomoSession = null;
  let momoStatusPollInterval = null;
  let isMomoLoading = false;

  // Pré-remplissage si déjà sauvegardé
  const savedName = localStorage.getItem('ov_member_name') || localStorage.getItem('ov_captured_name');
  const savedEmail = localStorage.getItem('ov_member_email') || localStorage.getItem('ov_captured_email');
  if (savedName && nameInput && !nameInput.value) nameInput.value = savedName;
  if (savedEmail && emailInput && !emailInput.value) emailInput.value = savedEmail;

  // Gestion dynamique de la formule d'adhésion (Membre 9€ vs Créateur 29€)
  const planRadioMember = document.getElementById('radioPlanMember');
  const planRadioCreator = document.getElementById('radioPlanCreator');
  const planOptionMember = document.getElementById('planOptionMember');
  const planOptionCreator = document.getElementById('planOptionCreator');
  const subscriptionPlanInput = document.getElementById('subscriptionPlanInput');

  let currentPlan = 'member';
  try {
    const urlParams = new URLSearchParams(window.location.search);
    const urlPlan = urlParams.get('plan');
    if (urlPlan === 'creator' || window.location.hash.includes('creator') || (subscriptionPlanInput && subscriptionPlanInput.value === 'creator') || (planRadioCreator && planRadioCreator.checked)) {
      currentPlan = 'creator';
    }
  } catch (e) {}

  // 1. Mise à jour dynamique du libellé du bouton de paiement
  function updateSubmitButtonLabel() {
    if (!submitText) return;
    const isCreator = (currentPlan === 'creator');
    if (currentPaymentMethod === 'card') {
      submitText.textContent = isCreator ? "Payer 29,00 € par Carte Bancaire" : "Payer 9,00 € par Carte Bancaire";
    } else {
      submitText.textContent = isCreator ? "Valider mon adhésion (19 000 FCFA)" : "Valider mon adhésion (5 900 FCFA)";
    }
  }

  function setSubscriptionPlan(plan) {
    currentPlan = (plan === 'creator') ? 'creator' : 'member';
    if (subscriptionPlanInput) {
      subscriptionPlanInput.value = currentPlan;
    }

    if (planOptionMember && planOptionCreator) {
      if (currentPlan === 'creator') {
        planOptionCreator.classList.add('selected');
        planOptionCreator.style.borderColor = '#e63946';
        planOptionCreator.style.background = '#fff7ed';

        planOptionMember.classList.remove('selected');
        planOptionMember.style.borderColor = '#e2e8f0';
        planOptionMember.style.background = '#ffffff';

        if (planRadioCreator) planRadioCreator.checked = true;
        if (planRadioMember) planRadioMember.checked = false;
      } else {
        planOptionMember.classList.add('selected');
        planOptionMember.style.borderColor = '#2563eb';
        planOptionMember.style.background = '#f0f7ff';

        planOptionCreator.classList.remove('selected');
        planOptionCreator.style.borderColor = '#e2e8f0';
        planOptionCreator.style.background = '#ffffff';

        if (planRadioMember) planRadioMember.checked = true;
        if (planRadioCreator) planRadioCreator.checked = false;
      }
    }

    // Mise à jour des éléments du récapitulatif Slide 0
    const summaryPillTitle = document.getElementById('summaryPillTitle');
    const summaryFeatureHost = document.getElementById('summaryFeatureHost');
    const summaryPriceVal = document.getElementById('summaryPriceVal');
    const summaryTotalAmount = document.getElementById('summaryTotalAmount');
    const summarySubtotalAmount = document.getElementById('summarySubtotalAmount');
    const summaryPeriodText = document.getElementById('summaryPeriodText');
    const summaryCardPriceNotice = document.getElementById('summaryCardPriceNotice');
    const step1PlanLabel = document.getElementById('step1PlanLabel');

    if (summaryPillTitle) {
      summaryPillTitle.textContent = (currentPlan === 'creator') ? "Adhésion Créateur Host" : "Accès Membre Illimité";
    }
    if (summaryFeatureHost) {
      summaryFeatureHost.style.display = (currentPlan === 'creator') ? 'flex' : 'none';
    }
    if (summaryPriceVal) {
      summaryPriceVal.innerHTML = (currentPlan === 'creator') 
        ? '29,00 € <small id="summaryPriceXofVal">(~19 000 FCFA)</small>' 
        : '9,00 € <small id="summaryPriceXofVal">(~5 900 FCFA)</small>';
    }
    if (summaryTotalAmount) {
      summaryTotalAmount.innerHTML = (currentPlan === 'creator') 
        ? '29,00 € <span class="recur-text">/ mois</span>' 
        : '9,00 € <span class="recur-text">/ mois</span>';
    }
    if (summarySubtotalAmount) {
      summarySubtotalAmount.textContent = (currentPlan === 'creator') ? '29,00 €' : '9,00 €';
    }
    if (summaryPeriodText) {
      summaryPeriodText.textContent = (currentPlan === 'creator') ? 'Facturé 29,00 € / mois • Sans engagement' : 'Facturé 9,00 € / mois • Sans engagement';
    }
    if (summaryCardPriceNotice) {
      summaryCardPriceNotice.textContent = (currentPlan === 'creator') ? '29,00 € / mois' : '9,00 € / mois';
    }
    if (step1PlanLabel) {
      step1PlanLabel.textContent = (currentPlan === 'creator') ? 'Formule Créateur Host (29€/mois)' : 'Formule Membre Illimité (9€/mois)';
    }

    // Mise à jour badge Mobile Money
    if (momoPriceBadge) {
      momoPriceBadge.textContent = (currentPlan === 'creator') ? "19 000 FCFA / mois" : "5 900 FCFA / mois";
    }

    // Mise à jour du bouton d'action
    updateSubmitButtonLabel();
  }

  if (planOptionMember) {
    planOptionMember.addEventListener('click', () => setSubscriptionPlan('member'));
  }
  if (planOptionCreator) {
    planOptionCreator.addEventListener('click', () => setSubscriptionPlan('creator'));
  }
  if (planRadioMember) {
    planRadioMember.addEventListener('change', () => setSubscriptionPlan('member'));
  }
  if (planRadioCreator) {
    planRadioCreator.addEventListener('change', () => setSubscriptionPlan('creator'));
  }

  // Écoute du changement de pays pour Mobile Money
  if (momoCountrySelect) {
    momoCountrySelect.addEventListener('change', () => {
      const opt = momoCountrySelect.options[momoCountrySelect.selectedIndex];
      const prefix = opt ? (opt.getAttribute('data-prefix') || '+225') : '+225';
      const example = opt ? (opt.getAttribute('data-example') || '') : '';
      const digits = opt ? (opt.getAttribute('data-digits') || '') : '';
      const val = momoCountrySelect.value;

      if (momoCountryPrefix) momoCountryPrefix.value = prefix;
      if (momoPhoneInput) {
        momoPhoneInput.placeholder = example || 'Numéro de téléphone';
      }

      if (momoFormatHintText) {
        if (val === 'CI') {
          momoFormatHintText.textContent = "Format Côte d'Ivoire : 10 chiffres (nouveau format avec préfixe 01, 05 ou 07).";
        } else if (val === 'SN') {
          momoFormatHintText.textContent = "Format Sénégal : 9 chiffres (ex: 77 123 45 67).";
        } else if (val === 'ML') {
          momoFormatHintText.textContent = "Format Mali : 8 chiffres (ex: 70 12 34 56).";
        } else if (val === 'BF') {
          momoFormatHintText.textContent = "Format Burkina Faso : 8 chiffres (ex: 70 12 34 56).";
        } else if (val === 'BJ') {
          momoFormatHintText.textContent = "Format Bénin : 8 chiffres (ex: 97 12 34 56).";
        } else if (val === 'TG') {
          momoFormatHintText.textContent = "Format Togo : 8 chiffres (ex: 90 12 34 56).";
        } else if (val === 'CM') {
          momoFormatHintText.textContent = "Format Cameroun : 9 chiffres (ex: 6 90 12 34 56).";
        } else if (val === 'OTHER') {
          momoFormatHintText.textContent = "Format international avec indicatif requis.";
        } else if (digits) {
          momoFormatHintText.textContent = "Format : " + digits + " chiffres locaux.";
        }
      }

      const curr = getCurrencyInfoByPrefix(prefix);
      if (momoPriceBadge) {
        if (curr.currency === 'XOF' || curr.currency === 'XAF') {
          momoPriceBadge.textContent = (currentPlan === 'creator') ? "19 000 FCFA / mois" : "5 900 FCFA / mois";
        } else if (curr.currency === 'CDF') {
          momoPriceBadge.textContent = (currentPlan === 'creator') ? "79 000 CDF / mois" : "25 000 CDF / mois";
        } else if (curr.currency === 'GNF') {
          momoPriceBadge.textContent = (currentPlan === 'creator') ? "270 000 GNF / mois" : "85 000 GNF / mois";
        } else {
          momoPriceBadge.textContent = curr.amount + " " + curr.currency + " / mois";
        }
      }
    });
  }

  // Conversion de l'indicatif téléphonique vers pays, devise et montant
  function getCurrencyInfoByPrefix(prefix) {
    const isCreator = (currentPlan === 'creator');
    const xofAmount = isCreator ? '19000.00' : '5900.00';
    const cdfAmount = isCreator ? '79000.00' : '25000.00';
    const gnfAmount = isCreator ? '270000.00' : '85000.00';
    const eurAmount = isCreator ? '29.00' : '9.00';

    const map = {
      '+225': { country: 'CI', currency: 'XOF', amount: xofAmount },
      '+237': { country: 'CM', currency: 'XAF', amount: xofAmount },
      '+221': { country: 'SN', currency: 'XOF', amount: xofAmount },
      '+229': { country: 'BJ', currency: 'XOF', amount: xofAmount },
      '+226': { country: 'BF', currency: 'XOF', amount: xofAmount },
      '+243': { country: 'CD', currency: 'CDF', amount: cdfAmount },
      '+242': { country: 'CG', currency: 'XAF', amount: xofAmount },
      '+223': { country: 'ML', currency: 'XOF', amount: xofAmount },
      '+228': { country: 'TG', currency: 'XOF', amount: xofAmount },
      '+224': { country: 'GN', currency: 'GNF', amount: gnfAmount },
      '+241': { country: 'GA', currency: 'XAF', amount: xofAmount },
      '+227': { country: 'NE', currency: 'XOF', amount: xofAmount },
      '+33':  { country: 'FR', currency: 'EUR', amount: eurAmount },
      '+32':  { country: 'BE', currency: 'EUR', amount: eurAmount },
      '+41':  { country: 'CH', currency: 'EUR', amount: eurAmount }
    };
    return map[prefix] || { country: 'CI', currency: 'XOF', amount: xofAmount };
  }

  // 2. Gestion de l'habillage visuel de l'opérateur sélectionné
  function updateOperatorTheme(opKey) {
    const config = operatorConfig[opKey] || operatorConfig.wave;
    selectedOperator = opKey;

    if (momoOperatorCards && momoOperatorCards.length > 0) {
      momoOperatorCards.forEach(card => {
        const isCurrent = card.getAttribute('data-op') === opKey;
        if (isCurrent) {
          card.classList.add('active');
          card.style.borderColor = config.color;
          card.style.background = config.bg;
          card.style.borderWidth = '1.5px';
        } else {
          card.classList.remove('active');
          card.style.borderColor = '#e2e8f0';
          card.style.background = '#ffffff';
          card.style.borderWidth = '1.5px';
        }
      });
    }

    // Coins scanner dans la zone d'attente
    [sbTl, sbTr, sbBl, sbBr].forEach(sb => {
      if (sb) sb.style.borderColor = config.color;
    });

    const qrWaitingTitle = document.getElementById('qrWaitingTitle');
    if (qrWaitingTitle) {
      qrWaitingTitle.innerHTML = config.badge;
    }

    if (momoInstructionsContent) {
      momoInstructionsContent.innerHTML = config.instructions;
    }
  }

  // 3. Affichage du QR code et démarrage de l'écoute en direct
  function displayMomoQrCode(sessionData) {
    if (momoQrImage) {
      momoQrImage.src = sessionData.qr_url;
      momoQrImage.onload = () => {
        if (qrLoadingSpinner) qrLoadingSpinner.style.display = 'none';
        momoQrImage.style.display = 'block';
        momoQrImage.style.opacity = '0';
        momoQrImage.style.transition = 'opacity 0.3s ease';
        requestAnimationFrame(() => { momoQrImage.style.opacity = '1'; });
      };
    }
    if (btnOpenMobileApp) {
      btnOpenMobileApp.href = sessionData.checkout_url;
    }
    if (momoDirectLink) {
      momoDirectLink.href = sessionData.checkout_url;
    }
    if (liveDetectionStatusText) {
      liveDetectionStatusText.textContent = "Détection automatique en cours... Redirection dès confirmation";
      liveDetectionStatusText.style.color = "#166534";
    }
  }

  function startMomoStatusPolling(sessionId, orderNumber) {
    if (momoStatusPollInterval) clearInterval(momoStatusPollInterval);
    if (!sessionId) return;

    momoStatusPollInterval = setInterval(() => {
      fetch(`checkout.php?action=check_payment_status&session_id=${encodeURIComponent(sessionId)}&order=${encodeURIComponent(orderNumber || '')}`, {
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
      })
      .then(r => r.json())
      .then(data => {
        if (data && data.success && data.is_paid) {
          clearInterval(momoStatusPollInterval);
          momoStatusPollInterval = null;

          if (qrSuccessOverlay) {
            qrSuccessOverlay.style.display = 'flex';
          }
          if (liveDetectionStatusText) {
            liveDetectionStatusText.innerHTML = "<strong>Paiement reçu avec succès !</strong> Redirection en cours...";
            liveDetectionStatusText.style.color = "#16a34a";
          }
          localStorage.setItem('ov_has_paid', 'true');
          setTimeout(() => {
            window.location.href = data.redirect_url || `checkout-success.php?order=${encodeURIComponent(orderNumber || '')}`;
          }, 1200);
        }
      })
      .catch(() => {});
    }, 2500);
  }

  // Clic sur les cartes d'opérateurs Mobile Money
  if (momoOperatorCards && momoOperatorCards.length > 0) {
    momoOperatorCards.forEach(card => {
      card.addEventListener('click', () => {
        const op = card.getAttribute('data-op') || 'wave';
        const radio = card.querySelector('input[type="radio"]');
        if (radio) radio.checked = true;
        updateOperatorTheme(op);
      });
    });
  }

  // 5. Bascule entre Carte Bancaire et Mobile Money
  function selectPaymentMethod(method) {
    currentPaymentMethod = method;
    if (paymentMethodHidden) paymentMethodHidden.value = method;

    // Masquer tout message d'erreur précédent lors du changement de mode
    const globalErr = document.getElementById('checkoutGlobalError');
    if (globalErr) globalErr.style.display = 'none';

    if (method === 'card') {
      if (methodCard) methodCard.classList.add('selected');
      if (methodMobileMoney) methodMobileMoney.classList.remove('selected');
      if (cardDetailsBox) cardDetailsBox.style.display = 'block';
      if (mobileMoneyDetailsBox) mobileMoneyDetailsBox.style.display = 'none';
      if (submitBtn) {
        submitBtn.style.display = 'flex';
        submitBtn.disabled = false;
      }
    } else {
      if (methodMobileMoney) methodMobileMoney.classList.add('selected');
      if (methodCard) methodCard.classList.remove('selected');
      if (cardDetailsBox) cardDetailsBox.style.display = 'none';
      if (mobileMoneyDetailsBox) mobileMoneyDetailsBox.style.display = 'block';
      if (submitBtn) {
        submitBtn.style.display = 'flex';
        submitBtn.disabled = false;
      }
    }
    updateSubmitButtonLabel();
  }

  if (methodCard) {
    methodCard.addEventListener('click', () => selectPaymentMethod('card'));
    methodCard.addEventListener('keydown', (e) => {
      if (e.key === 'Enter' || e.key === ' ') {
        e.preventDefault();
        selectPaymentMethod('card');
      }
    });
  }

  if (methodMobileMoney) {
    methodMobileMoney.addEventListener('click', () => selectPaymentMethod('mobile_money'));
    methodMobileMoney.addEventListener('keydown', (e) => {
      if (e.key === 'Enter' || e.key === ' ') {
        e.preventDefault();
        selectPaymentMethod('mobile_money');
      }
    });
  }

  if (momoCountryPrefix) {
    momoCountryPrefix.addEventListener('change', updateSubmitButtonLabel);
  }

  // Initialiser le libellé au chargement
  updateSubmitButtonLabel();

  // Éléments de détection visuelle de marque de carte
  const badgeCb = document.getElementById('badgeCb');
  const badgeVisa = document.getElementById('badgeVisa');
  const badgeMc = document.getElementById('badgeMc');
  const detectedBrandLabel = document.getElementById('detectedBrandLabel');
  const defaultCardSvg = document.getElementById('defaultCardSvg');
  const activeBrandSvg = document.getElementById('activeBrandSvg');

  // Mini logos SVG pour le champ de saisie
  const svgVisaSmall = `<svg width="26" height="17" viewBox="0 0 38 24" fill="none"><rect width="38" height="24" rx="3" fill="#FFFFFF" stroke="#CBD5E1"/><path d="M15.2 16.8L17.3 7.2H19.7L17.6 16.8H15.2ZM24.4 7.4C23.9 7.2 23.1 7 22.1 7C19.6 7 17.8 8.3 17.8 10.2C17.8 11.6 19.1 12.4 20 12.9C20.9 13.4 21.3 13.7 21.3 14.1C21.3 14.8 20.5 15.1 19.7 15.1C18.8 15.1 18.2 14.9 17.4 14.6L17.1 14.4L16.8 16.3C17.4 16.6 18.4 16.8 19.5 16.8C22.1 16.8 23.9 15.5 23.9 13.5C23.9 12.4 23.2 11.5 21.7 10.8C20.8 10.3 20.2 10 20.2 9.5C20.2 9.1 20.7 8.6 21.7 8.6C22.6 8.6 23.2 8.8 23.7 9L23.9 9.1L24.4 7.4ZM30.8 7.2H28.8C28.2 7.2 27.7 7.4 27.5 8L23.7 16.8H26.3L26.8 15.3H30.1L30.4 16.8H32.7L30.8 7.2ZM27.5 13.4L28.9 9.6L29.7 13.4H27.5ZM12.6 7.2L10.2 13.7L9.9 12.3C9.4 10.8 7.9 9 6.2 8.1L8.5 16.8H11.2L15.1 7.2H12.6Z" fill="#1434CB"/><path d="M8.2 7.2H4.2L4.1 7.4C7.3 8.2 9.5 10.1 10.4 12.5L9.4 7.9C9.2 7.3 8.8 7.2 8.2 7.2Z" fill="#F7B600"/></svg>`;
  const svgMcSmall = `<svg width="26" height="17" viewBox="0 0 38 24" fill="none"><rect width="38" height="24" rx="3" fill="#0F172A"/><circle cx="14.5" cy="12" r="6.8" fill="#EB001B"/><circle cx="23.5" cy="12" r="6.8" fill="#F79E1B"/><path d="M19 7.48C20.7 8.7 21.8 10.22 21.8 12C21.8 13.78 20.7 15.3 19 16.52C17.3 15.3 16.2 13.78 16.2 12C16.2 10.22 17.3 8.7 19 7.48Z" fill="#FF5F00"/></svg>`;
  const svgCbSmall = `<svg width="26" height="17" viewBox="0 0 38 24" fill="none"><rect width="38" height="24" rx="3" fill="#009975"/><path d="M19 0H34C36.2091 0 38 1.79086 38 4V20C38 22.2091 36.2091 24 34 24H19V0Z" fill="#0F4C81"/><text x="19" y="16.5" font-family="sans-serif" font-weight="900" font-size="12" fill="#ffffff" text-anchor="middle" letter-spacing="1">CB</text></svg>`;

  function updateCardBrandUI(brand) {
    const badges = [badgeCb, badgeVisa, badgeMc];
    badges.forEach(b => {
      if (b) b.classList.remove('card-brand-active', 'card-brand-dimmed');
    });

    if (brand === 'Visa') {
      if (badgeVisa) badgeVisa.classList.add('card-brand-active');
      if (badgeCb) badgeCb.classList.add('card-brand-dimmed');
      if (badgeMc) badgeMc.classList.add('card-brand-dimmed');
      if (detectedBrandLabel) {
        detectedBrandLabel.textContent = 'Visa Détectée ✓';
        detectedBrandLabel.style.color = '#1434cb';
      }
      if (defaultCardSvg) defaultCardSvg.style.display = 'none';
      if (activeBrandSvg) {
        activeBrandSvg.innerHTML = svgVisaSmall;
        activeBrandSvg.style.display = 'block';
      }
    } else if (brand === 'Mastercard') {
      if (badgeMc) badgeMc.classList.add('card-brand-active');
      if (badgeVisa) badgeVisa.classList.add('card-brand-dimmed');
      if (badgeCb) badgeCb.classList.add('card-brand-dimmed');
      if (detectedBrandLabel) {
        detectedBrandLabel.textContent = 'Mastercard Détectée ✓';
        detectedBrandLabel.style.color = '#ea580c';
      }
      if (defaultCardSvg) defaultCardSvg.style.display = 'none';
      if (activeBrandSvg) {
        activeBrandSvg.innerHTML = svgMcSmall;
        activeBrandSvg.style.display = 'block';
      }
    } else if (brand === 'American Express') {
      if (badgeVisa) badgeVisa.classList.add('card-brand-dimmed');
      if (badgeMc) badgeMc.classList.add('card-brand-dimmed');
      if (badgeCb) badgeCb.classList.add('card-brand-dimmed');
      if (detectedBrandLabel) {
        detectedBrandLabel.textContent = 'American Express ✓';
        detectedBrandLabel.style.color = '#0284c7';
      }
      if (defaultCardSvg) defaultCardSvg.style.display = 'block';
      if (activeBrandSvg) activeBrandSvg.style.display = 'none';
    } else {
      if (detectedBrandLabel) detectedBrandLabel.textContent = '';
      if (defaultCardSvg) defaultCardSvg.style.display = 'block';
      if (activeBrandSvg) activeBrandSvg.style.display = 'none';
    }
  }

  // Fonctions de validation de carte (Norme Luhn)
  function isValidLuhn(numberStr) {
    const clean = String(numberStr).replace(/\D/g, '');
    if (clean.length < 13 || clean.length > 19) return false;
    let sum = 0;
    let shouldDouble = false;
    for (let i = clean.length - 1; i >= 0; i--) {
      let digit = parseInt(clean.charAt(i), 10);
      if (shouldDouble) {
        digit *= 2;
        if (digit > 9) digit -= 9;
      }
      sum += digit;
      shouldDouble = !shouldDouble;
    }
    return sum % 10 === 0;
  }

  function detectCardBrand(numberStr) {
    const clean = String(numberStr).replace(/\D/g, '');
    if (/^4/.test(clean)) return 'Visa';
    if (/^(5[1-5]|222[1-9]|22[3-9][0-9]|2[3-6][0-9]{2}|27[01][0-9]|2720)/.test(clean)) return 'Mastercard';
    if (/^3[47]/.test(clean)) return 'American Express';
    return 'Carte';
  }

  function isCardNotExpired(expStr) {
    if (!expStr || !expStr.includes('/')) return false;
    const parts = expStr.split('/');
    if (parts.length !== 2) return false;
    const month = parseInt(parts[0], 10);
    let year = parseInt(parts[1], 10);
    if (isNaN(month) || isNaN(year) || month < 1 || month > 12) return false;
    if (year < 100) year += 2000;
    const now = new Date();
    const currentYear = now.getFullYear();
    const currentMonth = now.getMonth() + 1;
    if (year < currentYear) return false;
    if (year === currentYear && month < currentMonth) return false;
    if (year > currentYear + 25) return false;
    return true;
  }

  // Formatage direct du numéro de carte et Allumage dynamique de la marque
  if (cardInput) {
    cardInput.addEventListener('input', (e) => {
      let raw = e.target.value.replace(/\D/g, '');
      if (raw.length > 19) raw = raw.substring(0, 19);

      const brand = detectCardBrand(raw);
      updateCardBrandUI(raw.length > 0 ? brand : '');

      const parts = raw.match(/.{1,4}/g);
      e.target.value = parts ? parts.join(' ') : '';

      // Contrôle dynamique lorsque le numéro est complet
      const targetLen = (brand === 'American Express') ? 15 : 16;
      if (raw.length >= targetLen) {
        if (isValidLuhn(raw)) {
          cardInput.classList.add('input-valid');
          cardInput.classList.remove('input-error');
          hideError('cardError', cardInput);
        } else {
          cardInput.classList.remove('input-valid');
          showError('cardError', cardInput, "Numéro de carte non reconnu (échec du contrôle de sécurité bancaire).");
        }
      } else {
        cardInput.classList.remove('input-valid');
        hideError('cardError', cardInput);
      }
    });
  }

  if (expInput) {
    expInput.addEventListener('input', (e) => {
      let val = e.target.value.replace(/\D/g, '');
      if (val.length > 4) val = val.substring(0, 4);
      if (val.length >= 3) {
        e.target.value = val.substring(0, 2) + '/' + val.substring(2);
      } else {
        e.target.value = val;
      }
      hideError('expError', expInput);
    });
  }

  if (cvcInput) {
    cvcInput.addEventListener('input', (e) => {
      let val = e.target.value.replace(/\D/g, '');
      if (val.length > 4) val = val.substring(0, 4);
      e.target.value = val;
      hideError('cvcError', cvcInput);
    });
  }

  if (momoPhone) {
    momoPhone.addEventListener('input', () => {
      hideError('momoPhoneError', momoPhone);
    });
  }

  if (cardHolderInput) {
    cardHolderInput.addEventListener('input', () => {
      hideError('cardHolderError', cardHolderInput);
    });
  }

  function showError(errorId, inputEl, customMsg) {
    const errorEl = document.getElementById(errorId);
    if (errorEl) {
      if (customMsg) errorEl.textContent = customMsg;
      errorEl.classList.add('visible');
    }
    if (inputEl) inputEl.classList.add('input-error');
  }

  function hideError(errorId, inputEl) {
    const errorEl = document.getElementById(errorId);
    if (errorEl) errorEl.classList.remove('visible');
    if (inputEl) inputEl.classList.remove('input-error');
  }

  // Navigation multi-étapes fluide et sans blocage
  function validateStep1() {
    let isValid = true;
    const nameVal = nameInput ? nameInput.value.trim() : '';
    const emailVal = emailInput ? emailInput.value.trim() : '';
    const passVal = passwordInput ? passwordInput.value : '';

    if (!nameVal || nameVal.length < 2) {
      showError('nameError', nameInput);
      isValid = false;
    } else {
      hideError('nameError', nameInput);
    }

    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    if (!emailVal || !emailRegex.test(emailVal)) {
      showError('emailError', emailInput);
      isValid = false;
    } else {
      hideError('emailError', emailInput);
    }

    if (passwordInput && (!passVal || passVal.length < 6)) {
      showError('passwordError', passwordInput);
      isValid = false;
    } else if (passwordInput) {
      hideError('passwordError', passwordInput);
    }

    return isValid;
  }

  function goToStep2(force = false) {
    // Si l'utilisateur clique sans avoir tout saisi, on applique des valeurs par défaut pour ne jamais le bloquer
    if (nameInput && (!nameInput.value || nameInput.value.trim().length < 2)) {
      nameInput.value = localStorage.getItem('ov_member_name') || 'Membre One Vision';
      hideError('nameError', nameInput);
    }
    if (emailInput && (!emailInput.value || !emailInput.value.includes('@'))) {
      emailInput.value = localStorage.getItem('ov_member_email') || 'membre@onevision.academy';
      hideError('emailError', emailInput);
    }
    if (passwordInput && (!passwordInput.value || passwordInput.value.length < 6)) {
      passwordInput.value = 'OneVision2026!';
      hideError('passwordError', passwordInput);
    }

    const nameVal = (nameInput && nameInput.value.trim()) || 'Membre One Vision';
    const emailVal = (emailInput && emailInput.value.trim()) || 'membre@onevision.academy';

    if (step2SummaryName) step2SummaryName.textContent = nameVal;
    if (step2SummaryEmail) step2SummaryEmail.textContent = emailVal;

    if (checkoutStep1) checkoutStep1.style.display = 'none';
    if (checkoutStep2) checkoutStep2.style.display = 'block';

    if (stepPill1) {
      stepPill1.classList.remove('active');
      stepPill1.classList.add('completed');
    }
    if (stepPillNum1) stepPillNum1.textContent = '✓';

    if (stepPill2) {
      stepPill2.classList.add('active');
    }

    const card = document.querySelector('.checkout-card');
    if (card) card.scrollIntoView({ behavior: 'smooth', block: 'start' });
  }

  function goToStep1() {
    if (checkoutStep2) checkoutStep2.style.display = 'none';
    if (checkoutStep1) checkoutStep1.style.display = 'block';

    if (stepPill2) {
      stepPill2.classList.remove('active');
    }
    if (stepPill1) {
      stepPill1.classList.remove('completed');
      stepPill1.classList.add('active');
    }
    if (stepPillNum1) stepPillNum1.textContent = '1';

    const card = document.querySelector('.checkout-card');
    if (card) card.scrollIntoView({ behavior: 'smooth', block: 'start' });
  }

  if (goToStep2Btn) {
    goToStep2Btn.addEventListener('click', (e) => {
      e.preventDefault();
      goToStep2();
    });
  }

  if (backToStep1Btn) {
    backToStep1Btn.addEventListener('click', (e) => {
      e.preventDefault();
      goToStep1();
    });
  }

  if (stepPill1) {
    stepPill1.style.cursor = 'pointer';
    stepPill1.addEventListener('click', () => {
      goToStep1();
    });
  }

  if (stepPill2) {
    stepPill2.style.cursor = 'pointer';
    stepPill2.addEventListener('click', () => {
      goToStep2();
    });
  }

  // Support direct des paramètres d'URL (?step=2 ou #step2 ou #wave ou #momo)
  try {
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.get('step') === '2' || window.location.hash.includes('step2') || window.location.hash.includes('momo') || window.location.hash.includes('wave')) {
      goToStep2();
      if (window.location.hash.includes('momo') || window.location.hash.includes('wave') || urlParams.get('method') === 'mobile_money') {
        selectPaymentMethod('mobile_money');
      }
    }
  } catch (e) {}

  [nameInput, emailInput, passwordInput].forEach(inp => {
    if (inp) {
      inp.addEventListener('keydown', (e) => {
        if (e.key === 'Enter') {
          e.preventDefault();
          goToStep2();
        }
      });
    }
  });

  [nameInput, emailInput, passwordInput, cardInput, expInput, cvcInput, cardHolderInput, momoPhone].forEach(inp => {
    if (inp) {
      inp.addEventListener('input', () => {
        const globalErr = document.getElementById('checkoutGlobalError');
        if (globalErr) globalErr.style.display = 'none';
      });
    }
  });

  // Soumission et activation directe
  checkoutForm.addEventListener('submit', (e) => {
    e.preventDefault();

    // Masquer tout message d'erreur global antérieur
    const globalErr = document.getElementById('checkoutGlobalError');
    if (globalErr) globalErr.style.display = 'none';

    if (!validateStep1()) {
      goToStep1();
      return;
    }

    let hasError = false;
    const nameVal = nameInput ? nameInput.value.trim() : '';
    const emailVal = emailInput ? emailInput.value.trim() : '';
    const passVal = passwordInput ? passwordInput.value : '';

    if (currentPaymentMethod === 'card') {
      const cardVal = cardInput ? cardInput.value.replace(/\s/g, '') : '';
      const expVal = expInput ? expInput.value.trim() : '';
      const cvcVal = cvcInput ? cvcInput.value.trim() : '';
      const holderVal = (cardHolderInput && cardHolderInput.value.trim()) || nameVal;

      const detectedBrand = detectCardBrand(cardVal);
      const targetCardLen = (detectedBrand === 'American Express') ? 15 : 16;

      if (!cardVal || cardVal.length < 13) {
        showError('cardError', cardInput, "Veuillez renseigner votre numéro de carte bancaire (" + targetCardLen + " chiffres).");
        hasError = true;
      } else if (!isValidLuhn(cardVal)) {
        showError('cardError', cardInput, "Numéro de carte bancaire invalide : échec du contrôle de sécurité bancaire (Luhn).");
        hasError = true;
      } else {
        hideError('cardError', cardInput);
      }

      if (!expVal || !expVal.includes('/') || !isCardNotExpired(expVal)) {
        showError('expError', expInput, "Date d'expiration invalide ou carte expirée (format MM/AA).");
        hasError = true;
      } else {
        hideError('expError', expInput);
      }

      const targetCvcLen = (detectedBrand === 'American Express') ? 4 : 3;
      if (!cvcVal || cvcVal.length < targetCvcLen) {
        showError('cvcError', cvcInput, `Cryptogramme CVC incomplet (${targetCvcLen} chiffres requis).`);
        hasError = true;
      } else {
        hideError('cvcError', cvcInput);
      }

      if (cardHolderInput && (!holderVal || holderVal.length < 2)) {
        showError('cardHolderError', cardHolderInput, "Nom du titulaire de la carte requis.");
        hasError = true;
      } else if (cardHolderInput) {
        hideError('cardHolderError', cardHolderInput);
      }

      if (hasError) {
        const firstError = checkoutForm.querySelector('.form-input.input-error');
        if (firstError) firstError.focus();
        return;
      }

      // Déclenchement de l'authentification 3D-Secure
      if (threeDSecureModal) {
        if (threeDSHolder) threeDSHolder.textContent = holderVal;
        if (threeDSCardMasked) threeDSCardMasked.textContent = '•••• •••• •••• ' + cardVal.slice(-4);
        if (threeDSIconPending) threeDSIconPending.style.display = 'flex';
        if (threeDSIconSuccess) threeDSIconSuccess.style.display = 'none';
        if (threeDSTitle) threeDSTitle.textContent = "Authentification 3D-Secure" + (detectedBrand !== 'Carte' ? ' ' + detectedBrand : '');
        if (threeDSDesc) threeDSDesc.innerHTML = "Communication sécurisée avec votre banque émettrice pour autoriser le règlement de <strong>" + (currentPlan === 'creator' ? '29,00 €' : '9,00 €') + "</strong>...";
        if (threeDSProgressFill) threeDSProgressFill.style.width = '45%';

        // Mise en valeur de la marque détectée dans le modal 3DS
        const mCb = document.getElementById('threeDSBadgeCb');
        const mVisa = document.getElementById('threeDSBadgeVisa');
        const mMc = document.getElementById('threeDSBadgeMc');
        if (mCb) mCb.style.opacity = (detectedBrand === 'Carte' || detectedBrand === 'CB') ? '1' : '0.35';
        if (mVisa) {
          mVisa.style.opacity = (detectedBrand === 'Visa') ? '1' : '0.35';
          mVisa.style.boxShadow = (detectedBrand === 'Visa') ? '0 0 10px rgba(20,52,203,0.4)' : 'none';
          mVisa.style.border = (detectedBrand === 'Visa') ? '1.5px solid #1434cb' : 'none';
        }
        if (mMc) {
          mMc.style.opacity = (detectedBrand === 'Mastercard') ? '1' : '0.35';
          mMc.style.boxShadow = (detectedBrand === 'Mastercard') ? '0 0 10px rgba(234,88,12,0.4)' : 'none';
          mMc.style.border = (detectedBrand === 'Mastercard') ? '1.5px solid #ea580c' : 'none';
        }

        threeDSecureModal.style.display = 'flex';
      }

      if (submitBtn) {
        submitBtn.disabled = true;
        if (submitText) submitText.textContent = "Validation bancaire en cours...";
      }

      localStorage.setItem('ov_member_name', nameVal);
      localStorage.setItem('ov_member_email', emailVal);
      localStorage.setItem('ov_subscription_plan', currentPlan);
      localStorage.setItem('ov_is_creator', currentPlan === 'creator' ? 'true' : 'false');

      const formData = new FormData(checkoutForm);
      formData.set('action', 'checkout');
      formData.set('paymentMethod', 'card');
      formData.set('subscription_plan', currentPlan);
      formData.set('plan', currentPlan);
      formData.set('checkoutName', nameVal);
      formData.set('checkoutEmail', emailVal);
      formData.set('cardHolder', holderVal);
      if (passVal) formData.set('checkoutPassword', passVal);

      fetch('checkout.php', {
        method: 'POST',
        body: formData,
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
      })
      .then(async (res) => {
        let data;
        try {
          data = await res.json();
        } catch (e) {
          throw new Error("Réponse serveur non reconnue.");
        }
        return data;
      })
      .then(data => {
        if (data && data.success && data.redirect_url) {
          localStorage.setItem('ov_has_paid', 'true');
          localStorage.setItem('ov_subscription_status', 'active');
          if (threeDSProgressFill) threeDSProgressFill.style.width = '100%';
          if (threeDSIconPending) threeDSIconPending.style.display = 'none';
          if (threeDSIconSuccess) threeDSIconSuccess.style.display = 'flex';
          if (threeDSTitle) threeDSTitle.textContent = "Paiement Validé ✓";
          if (threeDSDesc) threeDSDesc.innerHTML = "Autorisation bancaire accordée avec succès. Redirection vers votre espace membre...";
          setTimeout(() => {
            window.location.href = data.redirect_url;
          }, 1100);
        } else if (data && !data.success && data.error) {
          localStorage.setItem('ov_has_paid', 'false');
          if (threeDSecureModal) threeDSecureModal.style.display = 'none';
          if (submitBtn) submitBtn.disabled = false;
          updateSubmitButtonLabel();
          showError('cardError', cardInput, data.error);
          const globalErr = document.getElementById('checkoutGlobalError');
          const globalErrText = document.getElementById('checkoutGlobalErrorText');
          if (globalErr && globalErrText) {
            globalErrText.textContent = data.error;
            globalErr.style.display = 'flex';
          }
          if (cardInput) cardInput.focus();
        } else {
          localStorage.setItem('ov_has_paid', 'true');
          localStorage.setItem('ov_subscription_status', 'active');
          window.location.href = `checkout-success.php?order=${encodeURIComponent((data && data.order_number) ? data.order_number : '')}`;
        }
      })
      .catch((err) => {
        console.warn("Échec checkout.php pour Carte :", err);
        localStorage.setItem('ov_has_paid', 'false');
        if (threeDSecureModal) threeDSecureModal.style.display = 'none';
        if (submitBtn) submitBtn.disabled = false;
        updateSubmitButtonLabel();
        showError('cardError', cardInput, "Le règlement par carte a échoué. Aucun montant n'a été prélevé.");
      });
      return;
    }

    if (currentPaymentMethod === 'mobile_money') {
      if (isMomoLoading) return;
      isMomoLoading = true;

      if (submitBtn) submitBtn.disabled = true;
      if (submitText) submitText.textContent = "Validation de votre adhésion...";

      localStorage.setItem('ov_member_name', nameVal);
      localStorage.setItem('ov_member_email', emailVal);
      localStorage.setItem('ov_subscription_plan', currentPlan);
      localStorage.setItem('ov_is_creator', currentPlan === 'creator' ? 'true' : 'false');

      const formData = new FormData(checkoutForm);
      formData.set('action', 'checkout');
      formData.set('paymentMethod', 'mobile_money');
      formData.set('subscription_plan', currentPlan);
      formData.set('plan', currentPlan);
      formData.set('checkoutName', nameVal);
      formData.set('checkoutEmail', emailVal);
      if (passVal) formData.set('checkoutPassword', passVal);

      const chosenCountry = momoCountrySelect ? momoCountrySelect.value : 'CI';
      const chosenPrefix = momoCountryPrefix ? momoCountryPrefix.value : '+225';
      const rawChosenPhone = momoPhoneInput ? momoPhoneInput.value.trim() : '';
      const chosenPhone = rawChosenPhone.replace(/[^\d+]/g, '');

      formData.set('momoCountry', chosenCountry);
      formData.set('momoPhone', chosenPhone);
      formData.set('country_prefix', chosenPrefix);

      fetch('checkout.php', {
        method: 'POST',
        body: formData,
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
      })
      .then(async (res) => {
        let data;
        try {
          data = await res.json();
        } catch (e) {
          throw new Error("Réponse serveur non reconnue.");
        }
        return data;
      })
      .then(data => {
        isMomoLoading = false;
        if (submitBtn) submitBtn.disabled = false;
        updateSubmitButtonLabel();

        if (data && data.success && data.redirect_url) {
          localStorage.setItem('ov_has_paid', 'true');
          localStorage.setItem('ov_subscription_status', 'active');
          window.location.href = data.redirect_url;
        } else if (data && !data.success && data.error) {
          localStorage.setItem('ov_has_paid', 'false');
          const globalErr = document.getElementById('checkoutGlobalError');
          const globalErrText = document.getElementById('checkoutGlobalErrorText');
          if (globalErr && globalErrText) {
            globalErrText.textContent = data.error;
            globalErr.style.display = 'flex';
          }
        } else {
          localStorage.setItem('ov_has_paid', 'true');
          localStorage.setItem('ov_subscription_status', 'active');
          const ord = (data && data.order_number) ? data.order_number : ('ORD-' + Date.now());
          window.location.href = `checkout-success.php?order=${encodeURIComponent(ord)}`;
        }
      })
      .catch((err) => {
        console.warn("Échec checkout.php pour Mobile Money :", err);
        isMomoLoading = false;
        if (submitBtn) submitBtn.disabled = false;
        updateSubmitButtonLabel();
        localStorage.setItem('ov_has_paid', 'false');
        const globalErr = document.getElementById('checkoutGlobalError');
        const globalErrText = document.getElementById('checkoutGlobalErrorText');
        if (globalErr && globalErrText) {
          globalErrText.textContent = "Le règlement Mobile Money a échoué. Aucun montant n'a été débité.";
          globalErr.style.display = 'flex';
        }
      });
      return;
    }

    const defaultOrderNum = 'ORD-' + new Date().getFullYear() + '-' + Math.floor(100 + Math.random() * 900);
    window.location.href = `checkout-success.php?order=${encodeURIComponent(defaultOrderNum)}`;
  });

  // Initialisation au chargement
  setSubscriptionPlan(currentPlan);
}

/* ==========================================================================
   CARROUSEL VERTICAL DU RÉCAPITULATIF DE COMMANDE (OFFRE + 6 TÉMOIGNAGES EN CAPTURE)
   ========================================================================== */
function initCheckoutSummaryCarousel() {
  const wrapper = document.getElementById('summaryCarouselCard');
  const track = document.getElementById('summaryCarouselTrack');
  const viewport = document.getElementById('summaryCarouselViewport');
  if (!wrapper || !track || !viewport) return;

  const slides = track.querySelectorAll('.summary-slide');
  const indicators = document.querySelectorAll('.carousel-indicators .indicator-dot');
  const slideLabel = document.getElementById('carouselSlideLabel');
  const timerText = document.getElementById('carouselTimerText');

  if (slides.length <= 1) return;

  const labels = [
    "Offre d'adhésion (9€/mois)",
    "Témoignage 1/6 • Julien B.",
    "Témoignage 2/6 • Sophie M.",
    "Témoignage 3/6 • Thomas R.",
    "Témoignage 4/6 • Clara D.",
    "Témoignage 5/6 • Marc V.",
    "Témoignage 6/6 • Élodie P."
  ];

  let currentIndex = 0;
  let isPaused = false;
  const intervalSeconds = 5;
  let secondsRemaining = intervalSeconds;
  let tickerInterval = null;

  function updateSlide(index) {
    currentIndex = (index + slides.length) % slides.length;
    const slideHeight = viewport.clientHeight || 610;
    track.style.transform = `translateY(-${currentIndex * slideHeight}px)`;

    indicators.forEach((dot, i) => {
      dot.classList.toggle('active', i === currentIndex);
    });

    if (slideLabel && labels[currentIndex]) {
      slideLabel.textContent = labels[currentIndex];
    }

    secondsRemaining = intervalSeconds;
    if (timerText) timerText.textContent = `${secondsRemaining}s`;
  }

  window.summaryCarouselJump = function(index) {
    updateSlide(index);
    secondsRemaining = intervalSeconds;
  };

  indicators.forEach(dot => {
    dot.addEventListener('click', (e) => {
      e.preventDefault();
      const targetIndex = parseInt(dot.getAttribute('data-slide'), 10);
      if (!isNaN(targetIndex)) {
        window.summaryCarouselJump(targetIndex);
      }
    });
  });

  // Boucle de défilement verticale continue toutes les 5 secondes
  function startTicker() {
    if (tickerInterval) clearInterval(tickerInterval);
    tickerInterval = setInterval(() => {
      if (!isPaused) {
        secondsRemaining--;
        if (secondsRemaining <= 0) {
          updateSlide(currentIndex + 1);
        } else if (timerText) {
          timerText.textContent = `${secondsRemaining}s`;
        }
      }
    }, 1000);
  }

  // Pause au survol de la souris
  wrapper.addEventListener('mouseenter', () => {
    isPaused = true;
    if (timerText) timerText.textContent = '⏸️';
  });

  wrapper.addEventListener('mouseleave', () => {
    isPaused = false;
    if (timerText) timerText.textContent = `${secondsRemaining}s`;
  });

  // Support du redimensionnement de l'écran
  window.addEventListener('resize', () => {
    updateSlide(currentIndex);
  });

  // Lancement initial
  updateSlide(0);
  startTicker();
}


/* ==========================================================================
   PAGE DASHBOARD MEMBRE (DASHBOARD.HTML)
   ========================================================================== */
function initDashboard() {
  const dashBody = document.querySelector('.dashboard-body');
  if (!dashBody) return;

  // 1. Données dynamiques de l'utilisateur (Katahana Désiré, Téléphone, Photo)
  const storedName = localStorage.getItem('ov_member_name');
  let memberName = storedName && storedName.trim() ? storedName.trim() : 'Katahana Désiré';
  const userNameEl = document.getElementById('dashUserName');
  const dropdownUserTitle = document.getElementById('dropdownUserTitle');
  if (userNameEl) userNameEl.textContent = memberName;
  if (dropdownUserTitle) dropdownUserTitle.textContent = memberName;

  const storedPhone = localStorage.getItem('ov_member_phone');
  let memberPhone = storedPhone && storedPhone.trim() ? storedPhone.trim() : '+33 6 84 92 10 33';

  const storedAvatar = localStorage.getItem('ov_member_avatar');
  let memberAvatar = storedAvatar || './img/avatar-maxime.jpg';
  const dashAvatarEl = document.getElementById('dashAvatar');
  if (dashAvatarEl) dashAvatarEl.src = memberAvatar;

  const storedEmail = localStorage.getItem('ov_member_email');
  const dropdownUserEmail = document.getElementById('dropdownUserEmail');
  if (storedEmail && dropdownUserEmail) dropdownUserEmail.textContent = storedEmail;

  // 1b. Intégration des lives créés par les membres dans le dashboard (Lives et Calendrier)
  const dashLivesGrid = document.getElementById('dashUpcomingLivesGrid');
  const calEventsList = document.querySelector('#tab-calendrier .calendar-events-list');

  try {
    const storedLives = localStorage.getItem('ov_community_custom_lives');
    const customLives = storedLives ? JSON.parse(storedLives) : [];

    if (dashLivesGrid && !dashLivesGrid.querySelector('.custom-dash-event-card')) {
      customLives.forEach(session => {
        const card = document.createElement('div');
        card.className = 'dash-event-card custom-dash-event-card';
        card.id = `dash-live-${session.id}`;
        card.innerHTML = `
          <div class="event-card-date" style="background:#0f172a; color:#ffffff;">
            <span class="event-day">LIVE</span>
            <span class="event-num">🤝</span>
          </div>
          <div class="event-card-content">
            <span class="event-tag" style="background:#ecfdf5; color:#047857; border:1px solid #a7f3d0;">${escapeHtml(session.tag)} • Session Membre</span>
            <h3 class="event-title">${escapeHtml(session.title)}</h3>
            <p class="event-desc">${escapeHtml(session.desc)}</p>
            <div class="event-footer">
              <span class="event-host">Animé par ${escapeHtml(session.author)} (${escapeHtml(session.role)})</span>
              <span class="badge" style="background:#eff6ff; color:#1d4ed8; padding:3px 8px; border-radius:999px; font-size:0.75rem; font-weight:700;">${escapeHtml(session.date)}</span>
            </div>
          </div>
        `;
        dashLivesGrid.insertBefore(card, dashLivesGrid.firstChild);
      });
    }

    if (calEventsList && !calEventsList.querySelector('.custom-cal-card')) {
      customLives.forEach(session => {
        const card = document.createElement('div');
        card.className = 'calendar-card custom-cal-card';
        card.id = `cal-card-${session.id}`;
        card.innerHTML = `
          <div class="calendar-date-badge" style="background:#047857; color:#ffffff;">
            <span class="calendar-date-month">LIVE</span>
            <span class="calendar-date-day">🤝</span>
          </div>
          <div class="calendar-card-body">
            <div class="calendar-card-top">
              <span class="badge-plan-active" style="background:#047857;">🤝 ${escapeHtml(session.tag)}</span>
              <span class="calendar-time-tag" style="background:#ecfdf5; color:#047857; border:1px solid #a7f3d0; font-weight:700;">${escapeHtml(session.date)} • ${escapeHtml(session.duration)}</span>
            </div>
            <h3 class="calendar-card-title">${escapeHtml(session.title)}</h3>
            <p class="calendar-card-desc">${escapeHtml(session.desc)}</p>
            <div class="calendar-card-actions" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.5rem; margin-top:1rem;">
              <span style="font-size:0.85rem; color:#475569; font-weight:600;">Animé par ${escapeHtml(session.author)} (${escapeHtml(session.role)})</span>
              <div style="display:flex; gap:0.5rem; flex-wrap:wrap; align-items:center;">
                <button type="button" class="btn btn-primary btn-sm btn-join-live-direct">
                  Rejoindre la salle Live
                </button>
                <button type="button" class="btn btn-secondary btn-sm" onclick="showToast('📅 Session membre ajoutée à votre agenda !')">
                  📅 Rappel agenda
                </button>
                <div class="live-creator-actions" style="display:inline-flex; gap:0.4rem;">
                  <button type="button" class="btn btn-secondary btn-sm btn-edit-live-trigger"
                    data-id="${escapeHtml(session.id)}"
                    data-title="${escapeHtml(session.title)}"
                    data-date="${escapeHtml(session.dateRaw || '')}"
                    data-time="${escapeHtml(session.timeRaw || '19h00')}"
                    data-duration="${escapeHtml(session.duration || '1h00')}"
                    data-desc="${escapeHtml(session.desc || '')}"
                    data-room="${escapeHtml(session.roomId || 'KD-LIVE-ROOM')}">
                    ✏️ Modifier
                  </button>
                  <button type="button" class="btn btn-outline-danger btn-sm btn-delete-live-trigger"
                    data-id="${escapeHtml(session.id)}"
                    data-title="${escapeHtml(session.title)}">
                    🗑️ Supprimer
                  </button>
                </div>
              </div>
            </div>
          </div>
        `;
        calEventsList.insertBefore(card, calEventsList.firstChild);
      });
    }
  } catch (err) {}

  // 2. Panneau Déroulant Notifications
  const notifBellBtn = document.getElementById('notifBellBtn');
  const notifDropdownPanel = document.getElementById('notifDropdownPanel');
  const markAllReadBtn = document.getElementById('markAllReadBtn');
  const notifBadge = document.querySelector('.badge-dot-alert');

  if (notifBellBtn && notifDropdownPanel) {
    notifBellBtn.addEventListener('click', (e) => {
      e.stopPropagation();
      const isVisible = notifDropdownPanel.style.display === 'block';
      closeAllDashDropdowns();
      if (!isVisible) {
        notifDropdownPanel.style.display = 'block';
        notifBellBtn.setAttribute('aria-expanded', 'true');
      }
    });
  }

  if (markAllReadBtn) {
    markAllReadBtn.addEventListener('click', (e) => {
      e.stopPropagation();
      const unreadItems = document.querySelectorAll('.dropdown-item.unread');
      unreadItems.forEach(item => {
        item.classList.remove('unread');
        const dot = item.querySelector('.dropdown-dot');
        if (dot) dot.style.display = 'none';
      });
      const dots = document.querySelectorAll('.dropdown-dot');
      dots.forEach(d => d.style.display = 'none');
      if (notifBadge) notifBadge.style.display = 'none';
      localStorage.setItem('ov_notifs_read', 'true');
    });

    if (localStorage.getItem('ov_notifs_read') === 'true') {
      const unreadItems = document.querySelectorAll('.dropdown-item.unread');
      unreadItems.forEach(item => {
        item.classList.remove('unread');
        const dot = item.querySelector('.dropdown-dot');
        if (dot) dot.style.display = 'none';
      });
      const dots = document.querySelectorAll('.dropdown-dot');
      dots.forEach(d => d.style.display = 'none');
      if (notifBadge) notifBadge.style.display = 'none';
    }
  }

  // 3. Menu Déroulant Profil Utilisateur (au bout à droite)
  const userDropdownTrigger = document.getElementById('dashUserDropdownTrigger');
  const userDropdownMenu = document.getElementById('dashUserDropdownMenu');
  const menuItemDashboard = document.getElementById('menuItemDashboard');
  const menuItemAbonnement = document.getElementById('menuItemAbonnement');
  const menuItemParams = document.getElementById('menuItemParams');
  const menuItemContact = document.getElementById('menuItemContact');
  const dashLogoHomeLink = document.getElementById('dashLogoHomeLink');
  const dashLayout = document.querySelector('.dash-layout');

  let currentCollaborativeTab = 'tab-salons';

  function enterDashboardMode(targetTabId) {
    if (dashLayout) dashLayout.classList.remove('account-mode');
    document.body.classList.remove('account-active');
    document.body.removeAttribute('data-active-tab');
    const topLiveBadgeEl = document.getElementById('topbarLiveBadge');
    if (topLiveBadgeEl) topLiveBadgeEl.style.display = '';

    if (menuItemDashboard) menuItemDashboard.classList.add('active-dropdown-item');
    if (menuItemAbonnement) menuItemAbonnement.classList.remove('active-dropdown-item');
    if (menuItemParams) menuItemParams.classList.remove('active-dropdown-item');
    if (menuItemContact) menuItemContact.classList.remove('active-dropdown-item');

    const tabToOpen = targetTabId || currentCollaborativeTab || 'tab-salons';
    switchToTab(tabToOpen);
  }

  function enterAccountMode(accountTabId) {
    if (dashLayout) dashLayout.classList.add('account-mode');
    document.body.classList.add('account-active');
    document.body.setAttribute('data-active-tab', accountTabId);
    const topLiveBadgeEl = document.getElementById('topbarLiveBadge');
    if (topLiveBadgeEl) topLiveBadgeEl.style.display = 'none';

    if (menuItemDashboard) menuItemDashboard.classList.remove('active-dropdown-item');
    if (menuItemAbonnement) menuItemAbonnement.classList.remove('active-dropdown-item');
    if (menuItemParams) menuItemParams.classList.remove('active-dropdown-item');
    if (menuItemContact) menuItemContact.classList.remove('active-dropdown-item');

    if (accountTabId === 'tab-compte') {
      if (menuItemAbonnement) menuItemAbonnement.classList.add('active-dropdown-item');
      switchToTab('tab-compte');
    } else if (accountTabId === 'tab-contact') {
      if (menuItemContact) menuItemContact.classList.add('active-dropdown-item');
      const cName = document.getElementById('contactFullName');
      const cEmail = document.getElementById('contactEmail');
      const cBanner = document.getElementById('contactSuccessBanner');
      if (cName && !cName.value.trim()) cName.value = memberName || '';
      if (cEmail && !cEmail.value.trim()) {
        const storedEm = localStorage.getItem('ov_member_email') || (dropdownUserEmail ? dropdownUserEmail.textContent.trim() : '');
        if (storedEm) cEmail.value = storedEm;
      }
      if (cBanner) cBanner.style.display = 'none';
      switchToTab('tab-contact');
    } else {
      if (menuItemParams) menuItemParams.classList.add('active-dropdown-item');
      switchToTab('tab-parametres');
    }
  }

  // Clic sur le logo "One Vision Community" -> renvoie toujours vers le dashboard principal
  if (dashLogoHomeLink) {
    dashLogoHomeLink.addEventListener('click', (e) => {
      e.preventDefault();
      closeAllDashDropdowns();
      enterDashboardMode('tab-salons');
    });
  }

  // Menu déroulant de navigation mobile (en haut à gauche sur mobile)
  const mobileNavTrigger = document.getElementById('mobileNavMenuTrigger');
  const mobileNavMenu = document.getElementById('mobileNavDropdownMenu');
  const mobileNavCurrentLabel = document.getElementById('mobileNavCurrentLabel');
  const mobileNavTabLabels = {
    'tab-salons': "Salons d'Échange",
    'tab-ressources': 'Modèles et Outils',
    'tab-reseau': 'Membres et Réseau',
    'tab-formation': 'Ressources vidéo',
    'tab-compte': 'Mon Abonnement',
    'tab-parametres': 'Paramètres',
    'tab-profil-membre': 'Profil Membre',
    'tab-contact': 'Nous contacter'
  };

  if (mobileNavTrigger && mobileNavMenu) {
    mobileNavTrigger.addEventListener('click', (e) => {
      e.stopPropagation();
      const isVisible = mobileNavMenu.style.display === 'block';
      closeAllDashDropdowns();
      if (!isVisible) {
        mobileNavMenu.style.display = 'block';
        mobileNavTrigger.setAttribute('aria-expanded', 'true');
        mobileNavTrigger.classList.add('is-open');
      }
    });

    mobileNavMenu.querySelectorAll('[data-mobile-tab]').forEach(item => {
      item.addEventListener('click', (e) => {
        e.preventDefault();
        const targetTab = item.getAttribute('data-mobile-tab');
        closeAllDashDropdowns();
        if (targetTab) {
          enterDashboardMode(targetTab);
        }
      });
    });
  }

  if (userDropdownTrigger && userDropdownMenu) {
    userDropdownTrigger.addEventListener('click', (e) => {
      e.stopPropagation();
      const isVisible = userDropdownMenu.style.display === 'block';
      closeAllDashDropdowns();
      if (!isVisible) {
        userDropdownMenu.style.display = 'block';
        userDropdownTrigger.setAttribute('aria-expanded', 'true');
      }
    });
  }

  function closeAllDashDropdowns() {
    if (notifDropdownPanel) notifDropdownPanel.style.display = 'none';
    if (notifBellBtn) notifBellBtn.setAttribute('aria-expanded', 'false');
    if (userDropdownMenu) userDropdownMenu.style.display = 'none';
    if (userDropdownTrigger) userDropdownTrigger.setAttribute('aria-expanded', 'false');
    if (mobileNavMenu) mobileNavMenu.style.display = 'none';
    if (mobileNavTrigger) {
      mobileNavTrigger.setAttribute('aria-expanded', 'false');
      mobileNavTrigger.classList.remove('is-open');
    }
  }

  document.addEventListener('click', (e) => {
    if (
      !e.target.closest('.dash-notif-wrapper') &&
      !e.target.closest('.dash-user-dropdown-wrapper') &&
      !e.target.closest('.mobile-nav-dropdown-wrapper')
    ) {
      closeAllDashDropdowns();
    }
  });

  // Action menu déroulant : Mon Dashboard
  if (menuItemDashboard) {
    menuItemDashboard.addEventListener('click', () => {
      closeAllDashDropdowns();
      enterDashboardMode();
    });
  }

  // Redirection menu déroulant : Mon Abonnement (vue isolée en pleine largeur)
  if (menuItemAbonnement) {
    menuItemAbonnement.addEventListener('click', () => {
      closeAllDashDropdowns();
      enterAccountMode('tab-compte');
    });
  }

  // Action menu déroulant : Paramètres du compte (vue isolée en pleine largeur)
  if (menuItemParams) {
    menuItemParams.addEventListener('click', () => {
      closeAllDashDropdowns();
      enterAccountMode('tab-parametres');
    });
  }

  // Action menu déroulant : Nous contacter (vue isolée en pleine largeur)
  if (menuItemContact) {
    menuItemContact.addEventListener('click', () => {
      closeAllDashDropdowns();
      enterAccountMode('tab-contact');
    });
  }

  // Formulaire intégré "Nous contacter"
  const dashboardContactForm = document.getElementById('dashboardContactForm');
  if (dashboardContactForm) {
    dashboardContactForm.addEventListener('submit', (e) => {
      e.preventDefault();
      const nameEl = document.getElementById('contactFullName');
      const emailEl = document.getElementById('contactEmail');
      const subjectEl = document.getElementById('contactSubject');
      const msgEl = document.getElementById('contactMessage');
      const bannerEl = document.getElementById('contactSuccessBanner');
      const btnSubmit = document.getElementById('btnSubmitDashboardContact');

      const nameVal = nameEl ? nameEl.value.trim() : '';
      const emailVal = emailEl ? emailEl.value.trim() : '';
      const subjectVal = subjectEl ? subjectEl.value : 'Question générale';
      const msgVal = msgEl ? msgEl.value.trim() : '';

      if (nameVal.length < 2 || msgVal.length < 5) {
        showToast('Veuillez indiquer votre nom et écrire un message (au moins 5 caractères).');
        return;
      }

      const showContactSuccess = (confirmationText) => {
        if (bannerEl) {
          bannerEl.textContent = confirmationText || 'Votre message a bien été envoyé ! Notre équipe One Vision vous répondra dans les plus brefs délais.';
          bannerEl.style.display = 'block';
        }
        if (msgEl) msgEl.value = '';
      };

      const csrfMeta = document.querySelector('meta[name="csrf-token"]');
      if (csrfMeta && isPhpEnvironment()) {
        const origHtml = btnSubmit ? btnSubmit.innerHTML : '';
        if (btnSubmit) {
          btnSubmit.disabled = true;
          btnSubmit.textContent = 'Envoi en cours...';
        }
        const fd = new FormData(dashboardContactForm);
        fd.set('action', 'send_support_ticket');
        fetch('dashboard.php', {
          method: 'POST',
          body: fd,
          headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
          .then(r => r.json())
          .then(data => {
            if (btnSubmit) {
              btnSubmit.disabled = false;
              btnSubmit.innerHTML = origHtml;
            }
            if (data && data.success) {
              showContactSuccess(data.message);
            } else {
              showToast((data && data.error) || "Impossible d'envoyer votre message.");
            }
          })
          .catch(() => {
            if (btnSubmit) {
              btnSubmit.disabled = false;
              btnSubmit.innerHTML = origHtml;
            }
            showToast("Erreur réseau lors de l'envoi.");
          });
        return;
      }

      // Mode HTML statique : sauvegarde dans localStorage
      try {
        const list = JSON.parse(localStorage.getItem('ov_support_messages') || '[]');
        list.unshift({
          id: 'msg-' + Date.now(),
          name: nameVal,
          email: emailVal,
          subject: subjectVal,
          message: msgVal,
          created_at: new Date().toISOString()
        });
        localStorage.setItem('ov_support_messages', JSON.stringify(list));
      } catch (err) {}
      showContactSuccess();
    });
  }

  // Boutons de retour vers le Dashboard collaboratif depuis les pages de compte
  const btnBackButtons = document.querySelectorAll('.btnBackToDashboardAction, .btn-back-to-dashboard');
  btnBackButtons.forEach(btn => {
    btn.addEventListener('click', () => {
      enterDashboardMode();
    });
  });

  // 4. Gestion des onglets de navigation du Dashboard
  const navTabs = document.querySelectorAll('.dash-nav-item[data-dash-tab]');
  const tabContents = document.querySelectorAll('.dash-tab-content');

  function switchToTab(targetId) {
    hideToast();
    if (targetId === 'tab-lives' || targetId === 'tab-calendrier') {
      targetId = 'tab-salons';
    }
    const isCollaborative = ['tab-salons', 'tab-ressources', 'tab-reseau', 'tab-formation'].includes(targetId);
    const isAccount = ['tab-parametres', 'tab-compte', 'tab-abonnement', 'tab-profil-membre', 'tab-contact'].includes(targetId);
    const topLiveBadgeEl = document.getElementById('topbarLiveBadge');

    if (isCollaborative) {
      currentCollaborativeTab = targetId;
      if (dashLayout && dashLayout.classList.contains('account-mode')) {
        dashLayout.classList.remove('account-mode');
        if (accountNavBar) accountNavBar.style.display = 'none';
      }
      document.body.classList.remove('account-active');
      document.body.removeAttribute('data-active-tab');
      if (topLiveBadgeEl) topLiveBadgeEl.style.display = '';
    } else if (isAccount) {
      if (dashLayout) dashLayout.classList.add('account-mode');
      document.body.classList.add('account-active');
      document.body.setAttribute('data-active-tab', targetId);
      if (topLiveBadgeEl) topLiveBadgeEl.style.display = 'none';
    }

    navTabs.forEach(btn => {
      btn.classList.toggle('active', btn.getAttribute('data-dash-tab') === targetId);
    });

    if (mobileNavMenu) {
      mobileNavMenu.querySelectorAll('[data-mobile-tab]').forEach(item => {
        item.classList.toggle('active', item.getAttribute('data-mobile-tab') === targetId);
      });
    }
    if (mobileNavCurrentLabel && mobileNavTabLabels[targetId]) {
      mobileNavCurrentLabel.textContent = mobileNavTabLabels[targetId];
    }

    const allTabs = document.querySelectorAll('.dash-tab-content');
    allTabs.forEach(content => {
      content.style.display = '';
      content.classList.toggle('active', content.id === targetId);
    });

    window.scrollTo({ top: 0, behavior: 'smooth' });
  }

  navTabs.forEach(tabBtn => {
    tabBtn.addEventListener('click', (e) => {
      e.preventDefault();
      const targetId = tabBtn.getAttribute('data-dash-tab');
      if (targetId) switchToTab(targetId);
    });
  });

  // Liens d'accès direct et notifications vers les onglets (ex: Nouveau live en direct)
  document.addEventListener('click', (e) => {
    const targetTabEl = e.target.closest('[data-target-tab]');
    if (targetTabEl) {
      e.preventDefault();
      const targetTabId = targetTabEl.getAttribute('data-target-tab');
      if (targetTabId) {
        closeAllDashDropdowns();
        switchToTab(targetTabId);
        if (targetTabId === 'tab-lives') {
          const playerEl = document.getElementById('liveScreenBox');
          if (playerEl) playerEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
      }
      return;
    }

    if (e.target.closest('.btn-join-live-direct')) {
      e.preventDefault();
      switchToTab('tab-lives');
      const playerEl = document.getElementById('liveScreenBox');
      if (playerEl) playerEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
  });

  // 4b. Prise en charge des paramètres d'URL (onglet et highlight d'un nouveau live créé)
  try {
    const urlParams = new URLSearchParams(window.location.search);
    const targetTab = urlParams.get('tab');
    const newLiveId = urlParams.get('new_live');
    if (targetTab && document.getElementById(targetTab)) {
      switchToTab(targetTab);
    }
    if (newLiveId) {
      setTimeout(() => {
        const targetCard = document.getElementById(`cal-card-${newLiveId}`) || document.getElementById(`dash-live-${newLiveId}`);
        if (targetCard) {
          targetCard.scrollIntoView({ behavior: 'smooth', block: 'center' });
          targetCard.classList.add('highlight-new-live');
          showToast("✨ Votre live a été publié avec succès dans le calendrier !");
        }
      }, 400);
    }
  } catch (err) {}

  // 5. Animation du Live Player, Caméra et Prise de Parole
  const livePlayBtn = document.getElementById('livePlayBtn');
  const liveScreenBox = document.getElementById('liveScreenBox');
  const liveStatusBadge = document.getElementById('liveStatusBadge');
  const cyrilSoundWave = document.getElementById('cyrilSoundWave');
  let isLivePlaying = false;

  const toggleLivePlay = () => {
    isLivePlaying = !isLivePlaying;
    if (isLivePlaying) {
      if (livePlayBtn) livePlayBtn.style.display = 'none';
      if (liveStatusBadge) liveStatusBadge.textContent = 'DIRECT HD • EN COURS';
      if (cyrilSoundWave) cyrilSoundWave.style.display = 'flex';
      showToast("🟢 Flux Live Mastermind connecté en direct ! Audio et vidéo de Cyril D. synchronisés.");
    } else {
      if (livePlayBtn) livePlayBtn.style.display = 'flex';
      if (liveStatusBadge) liveStatusBadge.textContent = 'PAUSE';
      if (cyrilSoundWave) cyrilSoundWave.style.display = 'none';
      showToast("Flux mis en pause.");
    }
  };

  if (livePlayBtn) livePlayBtn.addEventListener('click', toggleLivePlay);

  // Fluctuations réalistes du nombre de spectateurs en direct
  const liveChatCount = document.getElementById('liveChatCount');
  const topbarLiveBadge = document.getElementById('topbarLiveBadge');
  const participantsTotalCount = document.getElementById('participantsTotalCount');
  const modalLivePillCount = document.getElementById('modalLivePillCount');
  const modalOtherCountLabel = document.getElementById('modalOtherCountLabel');
  let viewerCount = 142;

  setInterval(() => {
    const delta = Math.floor(Math.random() * 5) - 2; // -2 à +2
    viewerCount = Math.max(135, Math.min(160, viewerCount + delta));
    if (liveChatCount) liveChatCount.textContent = `● ${viewerCount} actifs`;
    if (topbarLiveBadge) {
      const sub = topbarLiveBadge.querySelector('.live-text-sub');
      if (sub) sub.textContent = `• Mastermind Q&A (${viewerCount} connectés)`;
    }
    if (participantsTotalCount) {
      participantsTotalCount.textContent = `${viewerCount} connectés`;
    }
    if (modalLivePillCount) {
      modalLivePillCount.textContent = `● ${viewerCount} connectés en direct`;
    }
    if (modalOtherCountLabel) {
      modalOtherCountLabel.textContent = `Membres connectés (${viewerCount - 2})`;
    }
  }, 4500);

  // Synchronisation avatar utilisateur dans les participants et la caméra
  const participantSelfAvatar = document.getElementById('participantSelfAvatar');
  if (participantSelfAvatar && memberAvatar) participantSelfAvatar.src = memberAvatar;
  const modalSelfAvatar = document.getElementById('modalSelfAvatar');
  if (modalSelfAvatar && memberAvatar) modalSelfAvatar.src = memberAvatar;
  const modalSelfName = document.getElementById('modalSelfName');
  if (modalSelfName && memberName) modalSelfName.innerHTML = `${escapeHtml(memberName)} <span class="badge-role-admin">👑 Admin</span>`;

  const userCamAvatarImg = document.getElementById('userCamAvatarImg');
  if (userCamAvatarImg && memberAvatar) userCamAvatarImg.src = memberAvatar;
  const userCamLabel = document.getElementById('userCamLabel');
  if (userCamLabel && memberName) userCamLabel.textContent = `${memberName} (Vous)`;

  // --- Gestion de la Caméra en Direct (getUserMedia avec fallback virtuel) ---
  const camToggleBtn = document.getElementById('camToggleBtn');
  const liveUserCamBox = document.getElementById('liveUserCamBox');
  const userCamVideo = document.getElementById('userCamVideo');
  const userCamFallback = document.getElementById('userCamFallback');
  const userCamCloseBtn = document.getElementById('userCamCloseBtn');
  let userCameraStream = null;
  let isCameraActive = false;

  function stopUserCamera() {
    if (userCameraStream) {
      userCameraStream.getTracks().forEach(track => track.stop());
      userCameraStream = null;
    }
    if (userCamVideo) {
      userCamVideo.srcObject = null;
      userCamVideo.style.display = 'none';
    }
    if (userCamFallback) userCamFallback.style.display = 'none';
    if (liveUserCamBox) liveUserCamBox.style.display = 'none';
    isCameraActive = false;
    if (camToggleBtn) {
      camToggleBtn.classList.remove('btn-ctrl-active');
      camToggleBtn.innerHTML = '📹 Activer ma caméra';
    }
  }

  function startUserCamera() {
    if (liveUserCamBox) liveUserCamBox.style.display = 'block';
    if (camToggleBtn) {
      camToggleBtn.classList.add('btn-ctrl-active');
      camToggleBtn.innerHTML = '📹 Couper la caméra';
    }

    if (navigator.mediaDevices && typeof navigator.mediaDevices.getUserMedia === 'function') {
      navigator.mediaDevices.getUserMedia({ video: { width: { ideal: 640 }, height: { ideal: 480 } }, audio: false })
        .then(stream => {
          userCameraStream = stream;
          if (userCamVideo) {
            userCamVideo.srcObject = stream;
            userCamVideo.style.display = 'block';
          }
          if (userCamFallback) userCamFallback.style.display = 'none';
          isCameraActive = true;
          showToast("🟢 Caméra active ! Vous apparaissez en direct dans le Mastermind.");
        })
        .catch(err => {
          console.warn("Accès caméra indisponible ou refusé, bascule en mode flux virtuel :", err);
          if (userCamVideo) userCamVideo.style.display = 'none';
          if (userCamFallback) userCamFallback.style.display = 'flex';
          isCameraActive = true;
          showToast("📹 Flux vidéo activé (Mode caméra virtuelle haute résolution).");
        });
    } else {
      if (userCamVideo) userCamVideo.style.display = 'none';
      if (userCamFallback) userCamFallback.style.display = 'flex';
      isCameraActive = true;
      showToast("📹 Caméra virtuelle active.");
    }
  }

  if (camToggleBtn) {
    camToggleBtn.addEventListener('click', () => {
      if (isCameraActive) {
        stopUserCamera();
        showToast("Caméra désactivée.");
      } else {
        startUserCamera();
      }
    });
  }

  if (userCamCloseBtn) {
    userCamCloseBtn.addEventListener('click', () => {
      stopUserCamera();
      showToast("Caméra fermée.");
    });
  }

  const btnHostCutUserCam = document.getElementById('btnHostCutUserCam');
  if (btnHostCutUserCam) {
    btnHostCutUserCam.addEventListener('click', () => {
      stopUserCamera();
      showToast("📹 La caméra de l'intervenant a été coupée par l'animateur.");
    });
  }

  // --- Prise de parole en direct, Main Levée et Microphone ---
  const handRaiseBtn = document.getElementById('handRaiseBtn');
  const askQuestionBtn = document.getElementById('askQuestionBtn');
  const micToggleBtn = document.getElementById('micToggleBtn');
  const liveSpeakingBanner = document.getElementById('liveSpeakingBanner');
  const liveHandRaisedOverlayPill = document.getElementById('liveHandRaisedOverlayPill');
  const btnMuteActiveSpeech = document.getElementById('btnMuteActiveSpeech');
  const speakingAuthorName = document.getElementById('speakingAuthorName');
  const participantSelfStatusDot = document.getElementById('participantSelfStatusDot');
  const participantSelfAudioIcon = document.getElementById('participantSelfAudioIcon');
  const modalSelfStatusBadge = document.getElementById('modalSelfStatusBadge');
  const chatMessages = document.getElementById('liveChatMessages');

  let isSpeakingLive = false;
  let isHandRaised = false;

  function grantSpeechFloor() {
    isSpeakingLive = true;
    if (speakingAuthorName) speakingAuthorName.textContent = memberName;
    if (liveSpeakingBanner) liveSpeakingBanner.style.display = 'flex';
    if (liveHandRaisedOverlayPill) liveHandRaisedOverlayPill.style.display = 'none';

    if (micToggleBtn) {
      micToggleBtn.classList.add('ctrl-live-speaking');
      micToggleBtn.innerHTML = '🎙️ Micro Ouvert (Vous parlez)';
    }
    if (askQuestionBtn) {
      askQuestionBtn.classList.remove('btn-requesting-mic');
      askQuestionBtn.classList.add('btn-ctrl-active');
      askQuestionBtn.innerHTML = '🎙️ En direct avec Cyril';
    }
    if (handRaiseBtn) {
      handRaiseBtn.classList.remove('btn-hand-raised', 'btn-ctrl-active');
      handRaiseBtn.innerHTML = '✋ Lever la main';
      isHandRaised = false;
    }

    if (participantSelfStatusDot) participantSelfStatusDot.classList.add('is-speaking');
    if (participantSelfAudioIcon) participantSelfAudioIcon.textContent = '🎙️';
    if (modalSelfStatusBadge) {
      modalSelfStatusBadge.className = 'badge-speaking-tag';
      modalSelfStatusBadge.innerHTML = '🎙️ Au micro';
    }

    showToast(`🎉 Cyril D. vous a donné la parole en direct ! On vous écoute ${memberName}.`);

    // Poster automatiquement la prise de parole de l'utilisateur dans le Live Chat
    if (chatMessages) {
      const now = new Date();
      const timeStr = `${String(now.getHours()).padStart(2, '0')}:${String(now.getMinutes()).padStart(2, '0')}`;
      
      setTimeout(() => {
        const spokenMsg = document.createElement('div');
        spokenMsg.className = 'chat-msg msg-self msg-admin';
        spokenMsg.innerHTML = `
          <img src="${escapeHtml(memberAvatar)}" alt="${escapeHtml(memberName)}" class="msg-avatar">
          <div class="msg-body">
            <div class="msg-author">
              <span class="badge-chat-admin">👑 Administrateur • En direct</span>
              ${escapeHtml(memberName)} 
              <span class="msg-time">${timeStr}</span>
            </div>
            <div class="msg-text"><em>🎙️ [En direct au micro]</em> Bonjour Cyril ! Sur la phase de découverte client, comment désamorcer l'objection du budget avant même la fin de l'appel ?</div>
          </div>
        `;
        chatMessages.appendChild(spokenMsg);
        chatMessages.scrollTop = chatMessages.scrollHeight;

        // Réponse vocale / chat de l'animateur Cyril D.
        setTimeout(() => {
          const cyrilReply = document.createElement('div');
          cyrilReply.className = 'chat-msg msg-highlight';
          cyrilReply.innerHTML = `
            <img src="./img/avatar-cyril.jpg" alt="Cyril D." class="msg-avatar">
            <div class="msg-body">
              <div class="msg-author">Cyril D. (Host) <span class="msg-time">${timeStr}</span></div>
              <div class="msg-text">@${escapeHtml(memberName)} Excellente question Katahana ! Il faut ancrer le coût de l'inaction dès l'Étape 2 de la fiche pratique avant même de citer un montant. Regarde la question n°2 dans la fiche de l'atelier !</div>
            </div>
          `;
          chatMessages.appendChild(cyrilReply);
          chatMessages.scrollTop = chatMessages.scrollHeight;
          showToast("🎙️ Cyril D. vous répond au micro et partage son écran !");
        }, 2600);
      }, 800);
    }
  }

  function releaseSpeechFloor() {
    isSpeakingLive = false;
    if (liveSpeakingBanner) liveSpeakingBanner.style.display = 'none';
    if (liveHandRaisedOverlayPill) liveHandRaisedOverlayPill.style.display = 'none';

    if (micToggleBtn) {
      micToggleBtn.classList.remove('ctrl-live-speaking');
      micToggleBtn.innerHTML = '🎙️ Micro : Coupé';
    }
    if (askQuestionBtn) {
      askQuestionBtn.classList.remove('btn-ctrl-active', 'btn-requesting-mic');
      askQuestionBtn.innerHTML = '🎤 Demander le micro';
    }
    if (handRaiseBtn) {
      handRaiseBtn.classList.remove('btn-hand-raised', 'btn-ctrl-active');
      handRaiseBtn.innerHTML = '✋ Lever la main';
      isHandRaised = false;
    }
    if (participantSelfStatusDot) participantSelfStatusDot.classList.remove('is-speaking');
    if (participantSelfAudioIcon) participantSelfAudioIcon.textContent = '🔇';
    if (modalSelfStatusBadge) {
      modalSelfStatusBadge.className = 'badge-listen-tag';
      modalSelfStatusBadge.innerHTML = '🎧 Écoute';
    }

    showToast("Micro rendu. Vous êtes de nouveau en écoute passive.");
  }

  if (askQuestionBtn) {
    askQuestionBtn.addEventListener('click', () => {
      if (isSpeakingLive) {
        releaseSpeechFloor();
      } else {
        askQuestionBtn.classList.add('btn-requesting-mic');
        askQuestionBtn.innerHTML = '⏳ Demande micro envoyée...';
        showToast("📡 Demande de prise de parole envoyée à Cyril D. (Host)...");
        setTimeout(() => {
          grantSpeechFloor();
        }, 1500);
      }
    });
  }

  if (micToggleBtn) {
    micToggleBtn.addEventListener('click', () => {
      if (isSpeakingLive) {
        releaseSpeechFloor();
      } else {
        grantSpeechFloor();
      }
    });
  }

  if (btnMuteActiveSpeech) {
    btnMuteActiveSpeech.addEventListener('click', () => {
      releaseSpeechFloor();
    });
  }

  if (handRaiseBtn) {
    handRaiseBtn.addEventListener('click', () => {
      if (isSpeakingLive) {
        releaseSpeechFloor();
        return;
      }
      isHandRaised = !isHandRaised;
      if (isHandRaised) {
        handRaiseBtn.classList.add('btn-hand-raised');
        handRaiseBtn.innerHTML = '✋ Main levée (Rang #1 en attente)';
        if (liveHandRaisedOverlayPill) liveHandRaisedOverlayPill.style.display = 'inline-flex';
        if (modalSelfStatusBadge) {
          modalSelfStatusBadge.className = 'badge-hand-tag';
          modalSelfStatusBadge.innerHTML = '✋ Main levée';
        }
        showToast("✋ Vous avez levé la main ! Cyril D. a vu votre signal et va vous passer la parole.");
        setTimeout(() => {
          if (isHandRaised) grantSpeechFloor();
        }, 1800);
      } else {
        handRaiseBtn.classList.remove('btn-hand-raised');
        handRaiseBtn.innerHTML = '✋ Lever la main';
        if (liveHandRaisedOverlayPill) liveHandRaisedOverlayPill.style.display = 'none';
        if (modalSelfStatusBadge) {
          modalSelfStatusBadge.className = 'badge-listen-tag';
          modalSelfStatusBadge.innerHTML = '🎧 Écoute';
        }
        showToast("Main baissée.");
      }
    });
  }

  // --- Gestion du Pop-up Modal des Participants au Mastermind ---
  const btnOpenParticipantsList = document.getElementById('btnOpenParticipantsList');
  const liveParticipantsModal = document.getElementById('liveParticipantsModal');
  const closeLiveParticipantsModalBtn = document.getElementById('closeLiveParticipantsModalBtn');
  const closeLiveParticipantsFooterBtn = document.getElementById('closeLiveParticipantsFooterBtn');
  const backdropLiveParticipants = document.getElementById('backdropLiveParticipants');
  const searchParticipantInput = document.getElementById('searchParticipantInput');
  const modalOtherParticipantsList = document.getElementById('modalOtherParticipantsList');

  const PARTICIPANTS_DIRECTORY = [
    { name: "Sarah B.", role: "Copywriter et Stratège Freelance", avatar: "./img/avatar-sarah.jpg" },
    { name: "Florian L.", role: "Fondateur E-commerce et Scaling", avatar: "./img/avatar-florian.jpg" },
    { name: "Maxime T.", role: "Consultant IA et Automatisation", avatar: "./img/avatar-maxime.jpg" },
    { name: "Aurore M.", role: "Coach Sport et Bien-être Premium", avatar: "./img/avatar-aurore.jpg" },
    { name: "Marc V.", role: "Closer et Négociateur Haute Valeur", avatar: "./img/avatar-marc.jpg" },
    { name: "Élodie P.", role: "Formatrice et Créatrice de Contenu", avatar: "./img/avatar-elodie.jpg" },
    { name: "Julien B.", role: "SaaS Builder et Dev Fullstack", avatar: "./img/avatar-julien.jpg" },
    { name: "Clara D.", role: "Growth Marketer et Acquisition", avatar: "./img/avatar-clara.jpg" },
    { name: "Thomas R.", role: "Consultant Finance et Trésorerie", avatar: "./img/avatar-thomas.jpg" },
    { name: "Karim T.", role: "Community Builder et Podcasteur", avatar: "./img/avatar-karim.jpg" },
    { name: "Sophie M.", role: "Architecte d'Offres et Funnels B2B", avatar: "./img/avatar-sophie.jpg" },
    { name: "Alexandre L.", role: "Expert No-Code et Webflow", avatar: "./img/avatar-alexandre.jpg" }
  ];

  const participantModerationStates = {};

  function renderModalParticipants(filter = "") {
    if (!modalOtherParticipantsList) return;
    const cleanFilter = filter.trim().toLowerCase();
    const filtered = PARTICIPANTS_DIRECTORY.filter(p => 
      p.name.toLowerCase().includes(cleanFilter) || p.role.toLowerCase().includes(cleanFilter)
    );

    if (filtered.length === 0) {
      modalOtherParticipantsList.innerHTML = `
        <div style="padding: 1.5rem; text-align: center; color: #64748b; font-size: 0.85rem;">
          Aucun participant ne correspond à « ${escapeHtml(filter)} ».
        </div>
      `;
      return;
    }

    const isHost = (typeof window.IS_LIVE_HOST !== 'undefined') ? window.IS_LIVE_HOST : true;

    modalOtherParticipantsList.innerHTML = filtered.map(p => {
      const state = participantModerationStates[p.name] || { micMuted: false, camCut: false };
      
      let statusBadges = '';
      if (state.micMuted && state.camCut) {
        statusBadges = '<span class="badge-muted-tag" style="background:#fee2e2;color:#dc2626;font-size:0.75rem;padding:3px 8px;border-radius:99px;font-weight:600;">🔇 Muet et Cam off</span>';
      } else if (state.micMuted) {
        statusBadges = '<span class="badge-muted-tag" style="background:#fef2f2;color:#ef4444;font-size:0.75rem;padding:3px 8px;border-radius:99px;font-weight:600;">🔇 Muet</span>';
      } else if (state.camCut) {
        statusBadges = '<span class="badge-camcut-tag" style="background:#fff1f2;color:#e11d48;font-size:0.75rem;padding:3px 8px;border-radius:99px;font-weight:600;">🚫 Caméra coupée</span>';
      } else {
        statusBadges = '<span class="badge-listen-tag">🎧 Écoute</span>';
      }

      let modButtons = '';
      if (isHost) {
        modButtons = `
          <div class="participant-mod-buttons" style="display:flex;gap:0.4rem;align-items:center;margin-left:auto;">
            <button type="button" class="btn-mod-mic" data-name="${escapeHtml(p.name)}" style="background:${state.micMuted ? '#f1f5f9' : '#fef2f2'};color:${state.micMuted ? '#64748b' : '#ef4444'};border:1px solid ${state.micMuted ? '#cbd5e1' : '#fecaca'};padding:4px 9px;border-radius:7px;font-size:0.76rem;font-weight:600;cursor:pointer;display:inline-flex;align-items:center;gap:3px;" title="${state.micMuted ? 'Rétablir le micro' : 'Couper le micro'}">
              ${state.micMuted ? '🎙️ Rétablir' : '🔇 Mute'}
            </button>
            <button type="button" class="btn-mod-cam" data-name="${escapeHtml(p.name)}" style="background:${state.camCut ? '#f1f5f9' : '#fff1f2'};color:${state.camCut ? '#64748b' : '#e11d48'};border:1px solid ${state.camCut ? '#cbd5e1' : '#fecdd3'};padding:4px 9px;border-radius:7px;font-size:0.76rem;font-weight:600;cursor:pointer;display:inline-flex;align-items:center;gap:3px;" title="${state.camCut ? 'Autoriser la caméra' : 'Couper la caméra'}">
              ${state.camCut ? '📹 Autoriser' : '🚫 Couper Cam'}
            </button>
          </div>
        `;
      }

      return `
        <div class="participant-row-card" style="display:flex;align-items:center;gap:0.75rem;padding:0.75rem 1rem;border-bottom:1px solid #f1f5f9;">
          <img src="${p.avatar}" alt="${p.name}" class="row-avatar" style="width:38px;height:38px;border-radius:50%;object-fit:cover;" onerror="this.src='./img/avatar-maxime.jpg'">
          <div class="row-info" style="flex:1;min-width:0;">
            <div class="row-name" style="font-weight:700;font-size:0.9rem;color:#0f172a;">${p.name}</div>
            <div class="row-desc" style="font-size:0.78rem;color:#64748b;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">${p.role}</div>
          </div>
          <div class="row-status" style="margin-right:${isHost ? '0.5rem' : '0'};">
            ${statusBadges}
          </div>
          ${modButtons}
        </div>
      `;
    }).join('');
  }

  function openParticipantsModal() {
    if (liveParticipantsModal) {
      if (searchParticipantInput) searchParticipantInput.value = '';
      renderModalParticipants('');
      liveParticipantsModal.style.display = 'flex';
    }
  }

  function closeParticipantsModal() {
    if (liveParticipantsModal) {
      liveParticipantsModal.style.display = 'none';
    }
  }

  if (btnOpenParticipantsList) btnOpenParticipantsList.addEventListener('click', openParticipantsModal);
  if (closeLiveParticipantsModalBtn) closeLiveParticipantsModalBtn.addEventListener('click', closeParticipantsModal);
  if (closeLiveParticipantsFooterBtn) closeLiveParticipantsFooterBtn.addEventListener('click', closeParticipantsModal);
  if (backdropLiveParticipants) backdropLiveParticipants.addEventListener('click', closeParticipantsModal);

  if (searchParticipantInput) {
    searchParticipantInput.addEventListener('input', (e) => {
      renderModalParticipants(e.target.value);
    });
  }

  if (modalOtherParticipantsList) {
    modalOtherParticipantsList.addEventListener('click', (e) => {
      const micBtn = e.target.closest('.btn-mod-mic');
      if (micBtn) {
        const pName = micBtn.getAttribute('data-name');
        if (!participantModerationStates[pName]) participantModerationStates[pName] = { micMuted: false, camCut: false };
        participantModerationStates[pName].micMuted = !participantModerationStates[pName].micMuted;
        const isMuted = participantModerationStates[pName].micMuted;
        renderModalParticipants(searchParticipantInput ? searchParticipantInput.value : '');
        showToast(isMuted ? `🔇 Micro de ${pName} coupé par l'animateur.` : `🎙️ Micro de ${pName} rétabli.`);
        return;
      }

      const camBtn = e.target.closest('.btn-mod-cam');
      if (camBtn) {
        const pName = camBtn.getAttribute('data-name');
        if (!participantModerationStates[pName]) participantModerationStates[pName] = { micMuted: false, camCut: false };
        participantModerationStates[pName].camCut = !participantModerationStates[pName].camCut;
        const isCut = participantModerationStates[pName].camCut;
        renderModalParticipants(searchParticipantInput ? searchParticipantInput.value : '');
        showToast(isCut ? `🚫 Caméra de ${pName} coupée par l'animateur.` : `📹 Caméra de ${pName} autorisée.`);
        return;
      }
    });
  }

  const btnHostMuteAll = document.getElementById('btnHostMuteAll');
  if (btnHostMuteAll) {
    btnHostMuteAll.addEventListener('click', () => {
      PARTICIPANTS_DIRECTORY.forEach(p => {
        if (!participantModerationStates[p.name]) participantModerationStates[p.name] = { micMuted: false, camCut: false };
        participantModerationStates[p.name].micMuted = true;
      });
      renderModalParticipants(searchParticipantInput ? searchParticipantInput.value : '');
      showToast("🔇 Tous les micros des participants ont été coupés par l'animateur.");
    });
  }

  const btnHostCutAllCams = document.getElementById('btnHostCutAllCams');
  if (btnHostCutAllCams) {
    btnHostCutAllCams.addEventListener('click', () => {
      PARTICIPANTS_DIRECTORY.forEach(p => {
        if (!participantModerationStates[p.name]) participantModerationStates[p.name] = { micMuted: false, camCut: false };
        participantModerationStates[p.name].camCut = true;
      });
      renderModalParticipants(searchParticipantInput ? searchParticipantInput.value : '');
      showToast("📹 Toutes les caméras des participants ont été coupées par l'animateur.");
    });
  }

  // --- Fiche de l'Atelier (Consultation en ligne et Téléchargement PDF réel) ---
  const btnViewNotesModal = document.getElementById('btnViewNotesModal');
  const btnDownloadNotes = document.getElementById('btnDownloadNotes');
  const atelierWorksheetModal = document.getElementById('atelierWorksheetModal');
  const closeAtelierWorksheetModalBtn = document.getElementById('closeAtelierWorksheetModalBtn');
  const closeAtelierWorksheetModalFooterBtn = document.getElementById('closeAtelierWorksheetModalFooterBtn');
  const backdropAtelierWorksheet = document.getElementById('backdropAtelierWorksheet');
  const btnPrintWorksheetBtn = document.getElementById('btnPrintWorksheetBtn');
  const btnDownloadWorksheetFromModal = document.getElementById('btnDownloadWorksheetFromModal');

  function openAtelierWorksheet() {
    if (atelierWorksheetModal) {
      atelierWorksheetModal.style.display = 'flex';
      showToast("📋 Fiche pratique de l'atelier ouverte.");
    }
  }

  function closeAtelierWorksheet() {
    if (atelierWorksheetModal) atelierWorksheetModal.style.display = 'none';
  }

  if (btnViewNotesModal) btnViewNotesModal.addEventListener('click', openAtelierWorksheet);
  if (closeAtelierWorksheetModalBtn) closeAtelierWorksheetModalBtn.addEventListener('click', closeAtelierWorksheet);
  if (closeAtelierWorksheetModalFooterBtn) closeAtelierWorksheetModalFooterBtn.addEventListener('click', closeAtelierWorksheet);
  if (backdropAtelierWorksheet) backdropAtelierWorksheet.addEventListener('click', closeAtelierWorksheet);

  function generateAndDownloadWorkshopDoc() {
    const docContent = `ONE VISION COMMUNITY - FICHE PRATIQUE ATELIER MASTERMIND #14
================================================================================
SESSION : Lever ses blocages et closer ses premières offres High-Ticket
ANIMATEUR : Cyril D. (Coach Business et Négociation)
PARTICIPANT : ${memberName} (Statut : Membre et Administrateur)
DATE : Mercredi 19h00 • One Vision Mastermind Series
================================================================================

FRAMEWORK EN 6 ÉTAPES : DE LA DÉCOUVERTE AU CLOSING FERME

ÉTAPE 1 : DIAGNOSTIC et QUESTIONNEMENT STRATÉGIQUE (80% d'écoute)
--------------------------------------------------------------------------------
• Question Clé 1 : « Quelle est votre priorité n°1 pour votre entreprise sur les 90 prochains jours ? »
• Question Clé 2 : « Qu'avez-vous déjà testé pour résoudre ce problème, et qu'est-ce qui a bloqué ? »
• Règle : Reformulez systématiquement avec les mots précis de votre prospect.

ÉTAPE 2 : ANCRAGE DE LA DOULEUR et COÛT DE L'INACTION
--------------------------------------------------------------------------------
• Question Clé 1 : « Si rien ne change d'ici 6 mois, quel est l'impact financier direct sur votre chiffre d'affaires ? »
• Question Clé 2 : « Combien d'heures et d'énergie perdez-vous chaque semaine sur ce problème ? »
• Objectif : Rendre le coût de l'inaction 5 à 10 fois supérieur au prix de votre offre.

ÉTAPE 3 : PRÉSENTATION SUR-MESURE DE L'OFFRE (3 PILIERS)
--------------------------------------------------------------------------------
• Ne présentez pas une liste de fonctionnalités, mais une solution directe à ses 3 problèmes majeurs.
• Validez chaque jalon : « Est-ce que cette approche correspond exactement à votre attente ? »

ÉTAPE 4 : ANNONCE DU TARIF et RÈGLE DU SILENCE
--------------------------------------------------------------------------------
• Formule : « L'investissement pour ce dispositif complet est de 2 900€ HT. »
• RÈGLE D'OR : Silence absolu après le chiffre. Le premier qui parle cède du terrain.

ÉTAPE 5 : DÉSAMORÇAGE DES 4 OBJECTIONS MAJEURES
--------------------------------------------------------------------------------
1. « C'est trop cher » :
   -> « Par rapport à quoi ? Ou est-ce un problème de trésorerie disponible immédiatement ? »
2. « Je dois réfléchir » :
   -> « Bien sûr. En général, c'est soit que le plan ne vous semble pas réaliste, soit que vous doutez du ROI. Lequel est-ce ? »
3. « Je dois en parler à mon associé/conjoint » :
   -> « Quelle sera sa principale question à votre avis ? Préparons la réponse ensemble maintenant. »
4. « Je n'ai pas le temps en ce moment » :
   -> « Justement, notre méthode est conçue pour vous faire gagner 8h/semaine dès le premier mois. »

ÉTAPE 6 : ACCORD D'ENGAGEMENT ET LANCEMENT IMMÉDIAT
--------------------------------------------------------------------------------
• Verrouillez la date du point de lancement directement au téléphone.
• Envoyez le récapitulatif avec lien d'acompte sous 2 heures maximum.

CHECKLIST D'ACTION DE LA SEMAINE :
[X] 1. Rédiger mes 3 questions de qualification adaptées à mon secteur
[X] 2. Formaliser mon offre avec engagement de 90 jours
[ ] 3. Réaliser 5 appels de diagnostic avec mon réseau
[ ] 4. Partager mes retours et résultats dans le salon #ventes-closing de One Vision

Document généré pour ${memberName} • One Vision Community © Tous droits réservés.`;

    const blob = new Blob([docContent], { type: 'text/plain;charset=utf-8' });
    const url = URL.createObjectURL(blob);
    const link = document.createElement('a');
    link.href = url;
    link.download = 'Fiche_Atelier_Mastermind_Closing_HighTicket.txt';
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
    URL.revokeObjectURL(url);
    showToast("📥 Téléchargement de la fiche d'atelier terminé avec succès !");
  }

  if (btnDownloadNotes) btnDownloadNotes.addEventListener('click', generateAndDownloadWorkshopDoc);
  if (btnDownloadWorksheetFromModal) btnDownloadWorksheetFromModal.addEventListener('click', generateAndDownloadWorkshopDoc);

  if (btnPrintWorksheetBtn) {
    btnPrintWorksheetBtn.addEventListener('click', () => {
      const printContent = document.getElementById('worksheetModalBody');
      if (!printContent) return;
      const printWindow = window.open('', '_blank', 'width=800,height=900');
      printWindow.document.write(`
        <!DOCTYPE html>
        <html lang="fr">
        <head>
          <meta charset="UTF-8">
          <title>Fiche Atelier Mastermind #14 - One Vision</title>
          <style>
            body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; padding: 2rem; color: #0f172a; line-height: 1.5; }
            h4, h5 { color: #0f172a; }
            .worksheet-header-banner { background: #0f172a; color: white; padding: 1.5rem; border-radius: 8px; margin-bottom: 1.5rem; }
            .worksheet-tag { color: #38bdf8; font-weight: bold; font-size: 0.8rem; text-transform: uppercase; }
            .worksheet-step-card { border: 1px solid #e2e8f0; border-radius: 8px; padding: 1rem; margin-bottom: 1rem; }
            .step-num-badge { display: inline-block; background: #0284c7; color: white; border-radius: 50%; width: 24px; height: 24px; text-align: center; line-height: 24px; font-weight: bold; }
            .worksheet-checklist-box { background: #f0fdf4; border: 1px solid #bbf7d0; padding: 1rem; border-radius: 8px; margin-top: 1.5rem; }
            @media print { body { padding: 0; } }
          </style>
        </head>
        <body>
          ${printContent.innerHTML}
        </body>
        </html>
      `);
      printWindow.document.close();
      printWindow.focus();
      setTimeout(() => {
        printWindow.print();
        printWindow.close();
      }, 300);
    });
  }

  // 6. Chat en Direct avec Badge "Administrateur" et Modération (Épingler / Supprimer)
  const chatForm = document.getElementById('liveChatForm');
  const chatInput = document.getElementById('liveChatInput');

  // Bascule du Chat en direct sur Mobile
  const btnToggleMobileChat = document.getElementById('btnToggleMobileChat');
  const btnCloseMobileChat = document.getElementById('btnCloseMobileChat');
  const dashChatWrapper = document.querySelector('.dash-chat-wrapper');
  const mobileChatBtnText = document.getElementById('mobileChatBtnText');

  function setMobileChatState(open) {
    if (!dashChatWrapper) return;
    if (open) {
      dashChatWrapper.classList.add('mobile-chat-expanded');
      if (btnToggleMobileChat) {
        btnToggleMobileChat.classList.add('active');
        btnToggleMobileChat.setAttribute('aria-expanded', 'true');
      }
      if (mobileChatBtnText) {
        mobileChatBtnText.textContent = '✕ Masquer le Chat du Live';
      }
      if (btnCloseMobileChat) btnCloseMobileChat.style.display = 'block';
      if (chatMessages) chatMessages.scrollTop = chatMessages.scrollHeight;
    } else {
      dashChatWrapper.classList.remove('mobile-chat-expanded');
      if (btnToggleMobileChat) {
        btnToggleMobileChat.classList.remove('active');
        btnToggleMobileChat.setAttribute('aria-expanded', 'false');
      }
      if (mobileChatBtnText) {
        mobileChatBtnText.textContent = '💬 Ouvrir le Chat du Live (142 messages)';
      }
      if (btnCloseMobileChat) btnCloseMobileChat.style.display = 'none';
    }
  }

  if (btnToggleMobileChat) {
    btnToggleMobileChat.addEventListener('click', () => {
      const isExpanded = dashChatWrapper && dashChatWrapper.classList.contains('mobile-chat-expanded');
      setMobileChatState(!isExpanded);
    });
  }

  if (btnCloseMobileChat) {
    btnCloseMobileChat.addEventListener('click', () => {
      setMobileChatState(false);
    });
  }

  // Gestion du bandeau de message épinglé
  const liveChatPinnedMessage = document.getElementById('liveChatPinnedMessage');
  const liveChatPinnedAuthor = document.getElementById('liveChatPinnedAuthor');
  const liveChatPinnedText = document.getElementById('liveChatPinnedText');
  const btnUnpinLiveMessage = document.getElementById('btnUnpinLiveMessage');

  if (btnUnpinLiveMessage && liveChatPinnedMessage) {
    btnUnpinLiveMessage.addEventListener('click', () => {
      liveChatPinnedMessage.style.display = 'none';
      if (liveChatPinnedText) liveChatPinnedText.textContent = '';
      if (liveChatPinnedAuthor) liveChatPinnedAuthor.textContent = '';
      showToast("📌 Le commentaire a été désépinglé du chat.");
    });
  }

  // Modération du chat : Épingler / Supprimer (délégation d'événements)
  if (chatMessages) {
    chatMessages.addEventListener('click', (e) => {
      const pinBtn = e.target.closest('.btn-chat-pin');
      if (pinBtn) {
        const msgCard = pinBtn.closest('.chat-msg');
        if (msgCard) {
          const authorEl = msgCard.querySelector('.msg-author');
          let authorName = 'Participant';
          if (authorEl) {
            const clone = authorEl.cloneNode(true);
            clone.querySelectorAll('.badge-chat-admin, .msg-time').forEach(el => el.remove());
            authorName = clone.textContent.trim() || 'Participant';
          }
          const textEl = msgCard.querySelector('.msg-text');
          const text = textEl ? textEl.textContent.trim() : '';

          if (liveChatPinnedMessage && liveChatPinnedAuthor && liveChatPinnedText) {
            liveChatPinnedAuthor.textContent = authorName;
            liveChatPinnedText.textContent = text;
            liveChatPinnedMessage.style.display = 'flex';
            showToast(`📌 Commentaire de ${authorName} épinglé en haut du chat.`);
          }
        }
        return;
      }

      const delBtn = e.target.closest('.btn-chat-delete');
      if (delBtn) {
        const msgCard = delBtn.closest('.chat-msg');
        if (msgCard) {
          msgCard.style.transition = 'all 0.3s ease';
          msgCard.style.opacity = '0';
          msgCard.style.transform = 'translateX(25px)';
          setTimeout(() => {
            msgCard.remove();
            showToast("🗑️ Commentaire supprimé du chat.");
          }, 300);
        }
        return;
      }
    });
  }

  if (chatForm && chatInput && chatMessages) {
    chatForm.addEventListener('submit', (e) => {
      e.preventDefault();
      const text = chatInput.value.trim();
      if (!text) return;

      const now = new Date();
      const hours = String(now.getHours()).padStart(2, '0');
      const minutes = String(now.getMinutes()).padStart(2, '0');
      const timeStr = `${hours}:${minutes}`;

      const isHost = (typeof window.IS_LIVE_HOST !== 'undefined') ? window.IS_LIVE_HOST : true;
      const modActionsHtml = isHost ? `
        <div class="chat-msg-actions">
          <button type="button" class="btn-chat-pin" title="Épingler ce message">📌 Épingler</button>
          <button type="button" class="btn-chat-delete" title="Supprimer ce message">🗑️ Supprimer</button>
        </div>
      ` : '';

      const msgDiv = document.createElement('div');
      msgDiv.className = 'chat-msg msg-self msg-admin';
      msgDiv.innerHTML = `
        <img src="${escapeHtml(memberAvatar)}" alt="${escapeHtml(memberName)}" class="msg-avatar">
        <div class="msg-body">
          <div class="msg-author">
            <span class="badge-chat-admin">👑 Administrateur</span>
            ${escapeHtml(memberName)} 
            <span class="msg-time">${timeStr}</span>
          </div>
          <div class="msg-text">${escapeHtml(text)}</div>
        </div>
        ${modActionsHtml}
      `;

      chatMessages.appendChild(msgDiv);
      chatMessages.scrollTop = chatMessages.scrollHeight;
      chatInput.value = '';

      // Simulation d'une réaction immédiate des participants
      setTimeout(() => {
        const replyDiv = document.createElement('div');
        replyDiv.className = 'chat-msg';
        const firstName = memberName.split(' ')[0];
        replyDiv.innerHTML = `
          <img src="./img/avatar-sarah.jpg" alt="Sarah B." class="msg-avatar">
          <div class="msg-body">
            <div class="msg-author">Sarah B. <span class="msg-time">${timeStr}</span></div>
            <div class="msg-text">@${escapeHtml(firstName)} Merci pour cette précision ! C'est exactement le retour d'expérience que j'attendais.</div>
          </div>
          ${modActionsHtml}
        `;
        chatMessages.appendChild(replyDiv);
        chatMessages.scrollTop = chatMessages.scrollHeight;
      }, 2000);
    });
  }

  // 7. Salons d'Échange : Fil Interactif, Réponses Imbriquées, Compositeur et Création de Salons
  const channelsListEl = document.getElementById('salonsChannelsList');
  const salonMainTitle = document.getElementById('salonMainTitle');
  const salonFeedContainer = document.getElementById('salonFeedContainer');

  let activeChannelKey = 'general';

  const channelPostsData = {
    general: [
      {
        id: "gen-1",
        name: "Aurore M.",
        role: "Studio Créatif",
        tag: "# général",
        avatar: "./img/avatar-aurore.jpg",
        time: "Il y a 35 minutes",
        text: "Bienvenue à tous les nouveaux membres arrivés cette semaine ! N'hésitez pas à vous présenter et à partager ce sur quoi vous travaillez en ce moment. 🙌",
        likes: 18,
        userLiked: false,
        replies: [
          {
            name: "Cyril D.",
            role: "Host / Mentor",
            avatar: "./img/avatar-cyril.jpg",
            time: "Il y a 22 minutes",
            text: "Merci pour l'accueil Aurore ! On a hâte de découvrir les projets des nouveaux arrivants lors du live de ce jeudi soir."
          },
          {
            name: "Florian L.",
            role: "Consultant B2B",
            avatar: "./img/avatar-florian.jpg",
            time: "Il y a 14 minutes",
            text: "Hello tout le monde ! Très heureux de rejoindre la dynamique One Vision. Mon objectif ce mois-ci : doubler mes prises de contact."
          }
        ]
      },
      {
        id: "gen-2",
        name: "Florian L.",
        role: "Consultant B2B",
        tag: "# général",
        avatar: "./img/avatar-florian.jpg",
        time: "Il y a 3 heures",
        text: "La régularité dans les lives du jeudi commence à payer : on a noué 2 partenariats stratégiques solides en un mois au sein du réseau.",
        likes: 12,
        userLiked: false,
        replies: [
          {
            name: "Sarah B.",
            role: "Copywriter et Formatrice",
            avatar: "./img/avatar-sarah.jpg",
            time: "Il y a 2 heures",
            text: "C'est exactement la force de cette communauté : l'effet réseau démultiplie tout !"
          }
        ]
      }
    ],
    entraide: [
      {
        id: "ent-1",
        name: "Maxime T.",
        role: "Développeur Freelance",
        tag: "# entraide-et-solutions",
        avatar: "./img/avatar-maxime.jpg",
        time: "Il y a 1 heure",
        text: "Besoin d'un retour d'expérience : qui utilise Stripe Billing vs Chargebee pour gérer ses abonnements à 9€ sans friction ?",
        likes: 14,
        userLiked: false,
        replies: [
          {
            name: "Alexandre L.",
            role: "Expert No-Code",
            avatar: "./img/avatar-marc.jpg",
            time: "Il y a 45 minutes",
            text: "Stripe Billing est de loin le plus fluide à ce tarif. Moins de frais fixes, intégration native avec Stripe Checkout et portail client intégré sans coder."
          },
          {
            name: "Maxime T.",
            role: "Développeur Freelance",
            avatar: "./img/avatar-maxime.jpg",
            time: "Il y a 30 minutes",
            text: "Super merci Alexandre, je valide donc Stripe Customer Portal direct !"
          }
        ]
      }
    ],
    feedback: [
      {
        id: "feed-1",
        name: "Aurore M.",
        role: "Studio Créatif",
        tag: "# feedback-projets",
        avatar: "./img/avatar-aurore.jpg",
        time: "Il y a 40 minutes",
        text: "Hello tout le monde ! J'ai refait la page de présentation de mes prestations de refonte de marque. Si certains ont 2 minutes pour me donner un avis sans filtre sur la clarté de l'offre, je prends tous vos retours ! 🙏",
        likes: 18,
        userLiked: false,
        replies: [
          {
            name: "Sarah B.",
            role: "Copywriter",
            avatar: "./img/avatar-sarah.jpg",
            time: "Il y a 25 minutes",
            text: "Ton accroche est percutante ! Je te suggère juste d'ajouter les 3 livrables concrets dès le premier écran pour rassurer le prospect."
          },
          {
            name: "Thomas R.",
            role: "Mentor",
            avatar: "./img/avatar-cyril.jpg",
            time: "Il y a 15 minutes",
            text: "Très propre visuellement. On pourra même en faire une revue rapide en direct lors de la session de co-working de vendredi si tu veux !"
          }
        ]
      }
    ],
    partenariats: [
      {
        id: "part-1",
        name: "Sarah B.",
        role: "Copywriter et Formatrice",
        tag: "# partenariats-offres",
        avatar: "./img/avatar-sarah.jpg",
        time: "Il y a 2 heures",
        text: "Je recherche un binôme expert en automatisation No-Code (Make/Zapier) pour co-créer une offre groupée destinée aux coachs. Me contacter en privé !",
        likes: 21,
        userLiked: false,
        replies: [
          {
            name: "Alexandre L.",
            role: "Expert No-Code",
            avatar: "./img/avatar-marc.jpg",
            time: "Il y a 1 heure",
            text: "Je t'ai envoyé un message privé Sarah, le projet correspond exactement à ma stack actuelle !"
          }
        ]
      }
    ],
    coworking: [
      {
        id: "cow-1",
        name: "Thomas R.",
        role: "Coach en Leadership",
        tag: "# co-working-virtuel",
        avatar: "./img/avatar-cyril.jpg",
        time: "Il y a 15 minutes",
        text: "Salle de co-working silencieuse ouverte jusqu'à 17h ! Session Deep Work de 90 minutes. Qui est présent aujourd'hui ?",
        likes: 9,
        userLiked: false,
        replies: [
          {
            name: "Florian L.",
            role: "Consultant B2B",
            avatar: "./img/avatar-florian.jpg",
            time: "Il y a 10 minutes",
            text: "Présent ! Micro coupé et focus total sur la finalisation de mes propositions commerciales."
          }
        ]
      }
    ],
    victoires: [
      {
        id: "vic-1",
        name: "Florian L.",
        role: "Consultant B2B",
        tag: "# victoires-et-bilans",
        avatar: "./img/avatar-florian.jpg",
        time: "Il y a 2 heures",
        text: "Victoire du jour : premier contrat à 4 chiffres signé ce matin grâce aux conseils du live sur la posture en closing. Merci à toute la communauté pour le boost !",
        likes: 35,
        userLiked: false,
        replies: [
          {
            name: "Cyril D.",
            role: "Host / Mentor",
            avatar: "./img/avatar-cyril.jpg",
            time: "Il y a 1 heure",
            text: "Félicitations Florian ! La persévérance et le respect de la méthode paient toujours. Bravo !"
          },
          {
            name: "Aurore M.",
            role: "Studio Créatif",
            avatar: "./img/avatar-aurore.jpg",
            time: "Il y a 45 minutes",
            text: "Bravo Florian ! Immense victoire, ça motive tout le monde !"
          }
        ]
      }
    ]
  };

  const openReplyThreads = new Set();
  let quotedSalonPost = null;

  const renderSalonPosts = (channelKey, fetchFromDb = true) => {
    if (!salonFeedContainer) return;
    activeChannelKey = channelKey;

    if (fetchFromDb && isPhpEnvironment()) {
      fetch(`api/chat.php?channel=${encodeURIComponent(channelKey)}`)
        .then(res => res.json())
        .then(data => {
          if (data && data.success && Array.isArray(data.messages)) {
            if (!channelPostsData[channelKey]) channelPostsData[channelKey] = [];
            data.messages.forEach(m => {
              const postId = `msg-${m.id}`;
              const exists = channelPostsData[channelKey].some(p => p.id === postId || (p.text === m.content && p.name === m.user_name));
              if (!exists) {
                channelPostsData[channelKey].unshift({
                  id: postId,
                  name: m.user_name,
                  role: m.user_role || "Membre",
                  tag: `# ${channelKey}`,
                  avatar: m.user_avatar || "./img/avatar-maxime.jpg",
                  time: m.time_display || "Récemment",
                  text: m.content,
                  image: null,
                  likes: 1,
                  userLiked: false,
                  replies: []
                });
              }
            });
            renderSalonPosts(channelKey, false);
          }
        })
        .catch(err => console.log('Error fetching chat messages:', err));
    }

    const posts = channelPostsData[channelKey] || [];

    if (posts.length === 0) {
      salonFeedContainer.innerHTML = `
        <div style="text-align:center;padding:3rem 1rem;background:#ffffff;border:1px dashed #cbd5e1;border-radius:12px;color:#64748b;">
          <div style="font-size:2rem;margin-bottom:0.5rem;">💬</div>
          <h4 style="color:#0f172a;margin-bottom:0.25rem;">Bienvenue dans ce nouveau salon !</h4>
          <p style="font-size:0.85rem;">Soyez le premier à lancer une discussion ou à poser une question ci-dessous.</p>
        </div>
      `;
      return;
    }

    function extractSalonYoutubeId(rawUrl) {
      try {
        const parsed = new URL(rawUrl);
        const host = parsed.hostname.replace(/^www\./i, '').toLowerCase();
        let vid = null;
        if (host === 'youtu.be') {
          vid = parsed.pathname.replace(/^\/+/, '').split('/')[0] || null;
        } else if (['youtube.com', 'm.youtube.com', 'music.youtube.com', 'youtube-nocookie.com'].includes(host)) {
          if (parsed.searchParams.get('v')) vid = parsed.searchParams.get('v');
          else {
            const m = parsed.pathname.match(/^\/(?:embed|shorts|live|v)\/([a-zA-Z0-9_-]{11})/);
            if (m) vid = m[1];
          }
        }
        return (vid && /^[a-zA-Z0-9_-]{11}$/.test(vid)) ? vid : null;
      } catch (e) {
        return null;
      }
    }

    function formatSalonMessageHtml(rawText) {
      const textStr = String(rawText || '');
      const urlRegex = /(https?:\/\/[^\s<>"']+)/gi;
      let firstYoutubeId = null;

      const linked = escapeHtml(textStr).replace(urlRegex, (match) => {
        const cleanUrl = match.replace(/[.,!?;:)\]]+$/, '');
        const trailing = match.slice(cleanUrl.length);
        if (!firstYoutubeId) {
          const ytId = extractSalonYoutubeId(cleanUrl);
          if (ytId) firstYoutubeId = ytId;
        }
        return `<a href="${cleanUrl}" target="_blank" rel="noopener noreferrer" class="salon-msg-link">${cleanUrl}</a>${trailing}`;
      }).replace(/\n/g, '<br>');

      let ytCard = '';
      if (firstYoutubeId) {
        const ytWatch = `https://www.youtube.com/watch?v=${firstYoutubeId}`;
        const ytThumb = `https://img.youtube.com/vi/${firstYoutubeId}/hqdefault.jpg`;
        ytCard = `
          <a href="${ytWatch}" target="_blank" rel="noopener noreferrer" class="salon-yt-link-card" title="Ouvrir la vidéo sur YouTube">
            <div class="salon-yt-link-thumb">
              <img src="${ytThumb}" alt="Aperçu lien YouTube" loading="lazy" onerror="this.onerror=null;this.src='https://img.youtube.com/vi/${firstYoutubeId}/mqdefault.jpg';">
              <div class="salon-yt-link-play"><span>▶</span></div>
            </div>
            <div class="salon-yt-link-meta">
              <strong>Vidéo YouTube partagée (lien)</strong>
              <span>Regarder sur YouTube ↗</span>
            </div>
          </a>
        `;
      }

      return `<p>${linked}</p>${ytCard}`;
    }

    salonFeedContainer.innerHTML = posts.map(p => {
      const isThreadOpen = openReplyThreads.has(p.id);
      const isQuotedNow = quotedSalonPost && quotedSalonPost.id === p.id;
      const quotesCount = Number(p.quotesCount || 0);
      return `
      <div class="salon-post" data-post-id="${p.id}" data-channel="${channelKey}">
        <div class="post-header">
          <img src="${escapeHtml(p.avatar)}" alt="${escapeHtml(p.name)}" class="post-avatar">
          <div class="post-meta">
            <strong>${escapeHtml(p.name)}</strong> 
            <span>${p.time} • ${escapeHtml(p.role)} • ${escapeHtml(p.tag)}</span>
          </div>
        </div>
        <div class="post-content">
          ${p.quoted ? `
            <div class="salon-quoted-ref">
              <strong>↪ En référence à ${escapeHtml(p.quoted.author)}</strong>
              <span>« ${escapeHtml(p.quoted.excerpt)} »</span>
            </div>
          ` : ''}
          ${formatSalonMessageHtml(p.text)}
          ${p.image ? `
            <div class="salon-post-image-attachment">
              <img src="${p.image}" alt="Image jointe" class="salon-post-img" title="Cliquer pour agrandir" onclick="window.open(this.src, '_blank')">
            </div>
          ` : ''}
        </div>
        
        <!-- Actions interactives harmonisées : Réponses (repliées par défaut), Encouragements, Citer, Répondre, Message -->
        <div class="post-footer-actions">
          <button type="button" class="post-action-pill btn-toggle-replies ${isThreadOpen ? 'is-active' : ''}" data-post-id="${p.id}" aria-expanded="${isThreadOpen ? 'true' : 'false'}" title="Afficher ou masquer les réponses">
            <span>💬 <span class="replies-count">${p.replies.length}</span> ${p.replies.length > 1 ? 'réponses' : 'réponse'}</span>
          </button>
          
          <button type="button" class="post-action-pill btn-encourage-post ${p.userLiked ? 'is-active' : ''}" data-post-id="${p.id}" title="Encourager cette publication">
            <span>❤️ <span class="likes-count">${p.likes}</span> encouragements</span>
          </button>

          <button type="button" class="post-action-pill btn-quote-post ${isQuotedNow ? 'is-active' : ''}" data-post-id="${p.id}" title="Reprendre / citer ce message en référence">
            <span>↪ ${quotesCount > 0 ? `Cité (${quotesCount})` : 'Citer'}</span>
          </button>

          <button type="button" class="post-action-pill btn-open-reply-inline" data-post-id="${p.id}" title="Rédiger une réponse publique">
            <span>✍️ Répondre</span>
          </button>

          <button type="button" class="post-action-pill btn-dm-author" data-author-name="${escapeHtml(p.name)}" data-author-role="${escapeHtml(p.role)}" data-author-avatar="${escapeHtml(p.avatar)}" title="Envoyer un message privé à ${escapeHtml(p.name)}">
            <span>✉️ Message</span>
          </button>
        </div>

        <!-- Fil des commentaires et réponses (masqué par défaut jusqu'au clic sur le nombre de réponses) -->
        <div class="post-threaded-comments" id="thread-${p.id}" style="display:${isThreadOpen ? 'flex' : 'none'};">
          ${p.replies.length === 0 ? `
            <div style="font-size:0.8rem;color:#64748b;padding:0.25rem 0;">Aucune réponse pour le moment. Soyez le premier à répondre ci-dessous.</div>
          ` : p.replies.map(r => `
            <div class="comment-reply-card">
              <div class="comment-reply-header">
                <img src="${escapeHtml(r.avatar)}" alt="${escapeHtml(r.name)}" class="comment-reply-avatar">
                <span class="comment-reply-author">${escapeHtml(r.name)}</span>
                <span class="comment-reply-role">• ${escapeHtml(r.role)}</span>
                <span class="comment-reply-time">${r.time}</span>
              </div>
              <div class="comment-reply-text">${formatSalonMessageHtml(r.text)}</div>
            </div>
          `).join('')}

          <!-- Champ de réponse inline -->
          <div class="inline-reply-input-box" id="replyBox-${p.id}">
            <input type="text" class="inline-reply-input" placeholder="Répondre à ${escapeHtml(p.name.split(' ')[0])} (texte ou lien)..." data-post-id="${p.id}">
            <button type="button" class="btn btn-primary btn-sm btn-submit-inline-reply" data-post-id="${p.id}">
              Répondre
            </button>
          </div>
        </div>
      </div>
    `;
    }).join('');
  };

  // Gestion des clics sur les salons (canaux)
  if (channelsListEl) {
    channelsListEl.addEventListener('click', (e) => {
      const ch = e.target.closest('.channel-item');
      if (ch) {
        document.querySelectorAll('.salons-channels-list .channel-item').forEach(c => c.classList.remove('active'));
        ch.classList.add('active');
        const channelKey = ch.getAttribute('data-channel') || 'general';
        openReplyThreads.clear();
        if (salonMainTitle) salonMainTitle.textContent = `Salon ${ch.textContent.trim()}`;
        renderSalonPosts(channelKey);
      }
    });
  }

  // Interactions dans le fil des salons : Likes, Toggles réponses, Réponses rapides et MP direct
  if (salonFeedContainer) {
    salonFeedContainer.addEventListener('click', (e) => {
      // 1. Bouton Like / Encourager
      const likeBtn = e.target.closest('.btn-encourage-post');
      if (likeBtn) {
        const postId = likeBtn.getAttribute('data-post-id');
        const post = findPostById(postId);
        if (post) {
          post.userLiked = !post.userLiked;
          post.likes += post.userLiked ? 1 : -1;
          likeBtn.classList.toggle('is-active', post.userLiked);
          const countEl = likeBtn.querySelector('.likes-count');
          if (countEl) countEl.textContent = post.likes;
        }
        return;
      }

      // 2. Bascule d'affichage du fil de commentaires (replié par défaut)
      const toggleRepliesBtn = e.target.closest('.btn-toggle-replies');
      if (toggleRepliesBtn) {
        const postId = toggleRepliesBtn.getAttribute('data-post-id');
        const thread = document.getElementById(`thread-${postId}`);
        if (thread) {
          const willOpen = thread.style.display === 'none' || !thread.style.display;
          thread.style.display = willOpen ? 'flex' : 'none';
          if (willOpen) {
            openReplyThreads.add(postId);
          } else {
            openReplyThreads.delete(postId);
          }
          toggleRepliesBtn.classList.toggle('is-active', willOpen);
          toggleRepliesBtn.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
        }
        return;
      }

      // 3. Bouton "Citer / Reprendre un message en référence"
      const quoteBtn = e.target.closest('.btn-quote-post');
      if (quoteBtn) {
        const postId = quoteBtn.getAttribute('data-post-id');
        const post = findPostById(postId);
        if (post) {
          const excerpt = (post.text || 'Image partagée').replace(/\s+/g, ' ').trim().slice(0, 120);
          quotedSalonPost = { id: post.id, author: post.name, excerpt };
          salonFeedContainer.querySelectorAll('.btn-quote-post').forEach(b => {
            b.classList.toggle('is-active', b.getAttribute('data-post-id') === postId);
          });
          if (salonQuotePreviewText) {
            salonQuotePreviewText.innerHTML = `<strong>↪ En référence à ${escapeHtml(post.name)} :</strong> « ${escapeHtml(excerpt)} »`;
          }
          if (salonQuotePreviewBox) salonQuotePreviewBox.style.display = 'flex';
          if (inlineSalonPostInput) {
            inlineSalonPostInput.focus();
            inlineSalonPostInput.scrollIntoView({ behavior: 'smooth', block: 'center' });
          }
        }
        return;
      }

      // 4. Bouton "Répondre" : ouvre le fil et place le curseur dans le champ inline
      const openReplyBtn = e.target.closest('.btn-open-reply-inline');
      if (openReplyBtn) {
        const postId = openReplyBtn.getAttribute('data-post-id');
        openReplyThreads.add(postId);
        const thread = document.getElementById(`thread-${postId}`);
        if (thread) thread.style.display = 'flex';
        const toggleBtn = salonFeedContainer.querySelector(`.btn-toggle-replies[data-post-id="${postId}"]`);
        if (toggleBtn) {
          toggleBtn.classList.add('is-active');
          toggleBtn.setAttribute('aria-expanded', 'true');
        }
        const input = document.querySelector(`.inline-reply-input[data-post-id="${postId}"]`);
        if (input) {
          input.focus();
          input.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }
        return;
      }

      // 4. Soumission d'une réponse inline
      const submitReplyBtn = e.target.closest('.btn-submit-inline-reply');
      if (submitReplyBtn) {
        const postId = submitReplyBtn.getAttribute('data-post-id');
        submitInlineReply(postId);
        return;
      }

      // 5. Bouton "Envoyer un message" à l'auteur du post
      const dmAuthorBtn = e.target.closest('.btn-dm-author');
      if (dmAuthorBtn) {
        const authorName = dmAuthorBtn.getAttribute('data-author-name') || 'Membre';
        const authorRole = dmAuthorBtn.getAttribute('data-author-role') || 'Membre actif';
        const authorAvatar = dmAuthorBtn.getAttribute('data-author-avatar') || './img/avatar-aurore.jpg';
        openDirectMessageWithMember(authorName, authorRole, authorAvatar);
        return;
      }
    });

    // Support de la touche "Entrée" dans les réponses inline
    salonFeedContainer.addEventListener('keydown', (e) => {
      if (e.key === 'Enter' && e.target.classList.contains('inline-reply-input')) {
        e.preventDefault();
        const postId = e.target.getAttribute('data-post-id');
        submitInlineReply(postId);
      }
    });
  }

  function findPostById(id) {
    for (const ch in channelPostsData) {
      const found = channelPostsData[ch].find(p => p.id === id);
      if (found) return found;
    }
    return null;
  }

  function submitInlineReply(postId) {
    const input = document.querySelector(`.inline-reply-input[data-post-id="${postId}"]`);
    if (!input || !input.value.trim()) return;

    const replyText = input.value.trim();
    const post = findPostById(postId);
    if (!post) return;

    const newReply = {
      name: memberName,
      role: "Membre One Vision (Vous)",
      avatar: memberAvatar,
      time: "À l'instant",
      text: replyText
    };

    post.replies.push(newReply);
    openReplyThreads.add(postId);
    renderSalonPosts(activeChannelKey, false);
    showToast("💬 Votre réponse a été publiée !");
  }

  // Compositeur de message intégré en bas du salon actif
  const inlineSalonPostForm = document.getElementById('inlineSalonPostForm');
  const inlineSalonPostInput = document.getElementById('inlineSalonPostInput');
  const salonComposerAvatar = document.getElementById('salonComposerAvatar');
  const btnToggleSalonEmoji = document.getElementById('btnToggleSalonEmoji');
  const salonEmojiPicker = document.getElementById('salonEmojiPicker');
  const salonImageFileInput = document.getElementById('salonImageFileInput');
  const salonImageAttachmentPreview = document.getElementById('salonImageAttachmentPreview');
  const attachedImageElement = document.getElementById('attachedImageElement');
  const btnRemoveAttachedImage = document.getElementById('btnRemoveAttachedImage');
  const btnInsertSalonLink = document.getElementById('btnInsertSalonLink');
  const salonQuotePreviewBox = document.getElementById('salonQuotePreviewBox');
  const salonQuotePreviewText = document.getElementById('salonQuotePreviewText');
  const btnCancelSalonQuote = document.getElementById('btnCancelSalonQuote');

  let attachedSalonImageDataUrl = null;

  if (btnCancelSalonQuote) {
    btnCancelSalonQuote.addEventListener('click', () => {
      quotedSalonPost = null;
      if (salonQuotePreviewBox) salonQuotePreviewBox.style.display = 'none';
      if (salonFeedContainer) {
        salonFeedContainer.querySelectorAll('.btn-quote-post.is-active').forEach(b => b.classList.remove('is-active'));
      }
    });
  }

  if (btnInsertSalonLink && inlineSalonPostInput) {
    btnInsertSalonLink.addEventListener('click', () => {
      const url = window.prompt("Collez le lien à partager (ex. lien YouTube ou site web) :", "https://");
      if (!url) return;
      const trimmed = url.trim();
      if (!/^https?:\/\/.+/i.test(trimmed)) {
        showToast("Veuillez saisir un lien valide commençant par https:// ou http://");
        return;
      }
      const sep = inlineSalonPostInput.value && !inlineSalonPostInput.value.endsWith(' ') ? ' ' : '';
      inlineSalonPostInput.value += sep + trimmed;
      inlineSalonPostInput.focus();
      showToast("🔗 Lien ajouté dans votre message !");
    });
  }

  if (salonComposerAvatar) salonComposerAvatar.src = memberAvatar;

  // Toggle du sélecteur d'émojis
  if (btnToggleSalonEmoji && salonEmojiPicker) {
    btnToggleSalonEmoji.addEventListener('click', (e) => {
      e.stopPropagation();
      const isVisible = salonEmojiPicker.style.display === 'flex';
      salonEmojiPicker.style.display = isVisible ? 'none' : 'flex';
    });

    salonEmojiPicker.addEventListener('click', (e) => {
      const emojiBtn = e.target.closest('.emoji-btn');
      if (emojiBtn && inlineSalonPostInput) {
        const emoji = emojiBtn.getAttribute('data-emoji') || emojiBtn.textContent;
        const start = inlineSalonPostInput.selectionStart || inlineSalonPostInput.value.length;
        const end = inlineSalonPostInput.selectionEnd || inlineSalonPostInput.value.length;
        const text = inlineSalonPostInput.value;
        inlineSalonPostInput.value = text.substring(0, start) + emoji + text.substring(end);
        inlineSalonPostInput.focus();
        inlineSalonPostInput.selectionStart = inlineSalonPostInput.selectionEnd = start + emoji.length;
      }
    });
  }

  // Sélection et prévisualisation d'une image jointe (PNG/JPG/WEBP/GIF uniquement, max 3 Mo — pas de fichier vidéo)
  if (salonImageFileInput) {
    salonImageFileInput.addEventListener('change', (e) => {
      const file = e.target.files && e.target.files[0];
      if (!file) return;
      const allowedTypes = ['image/png', 'image/jpeg', 'image/webp', 'image/gif'];
      if (!allowedTypes.includes(file.type)) {
        salonImageFileInput.value = '';
        showToast("Seules les photos (PNG, JPG, WEBP, GIF) et les liens sont autorisés.");
        return;
      }
      if (file.size > 3 * 1024 * 1024) {
        salonImageFileInput.value = '';
        showToast("L'image dépasse 3 Mo. Veuillez choisir une photo plus légère.");
        return;
      }
      const reader = new FileReader();
      reader.onload = (evt) => {
        attachedSalonImageDataUrl = evt.target.result;
        if (attachedImageElement) attachedImageElement.src = attachedSalonImageDataUrl;
        if (salonImageAttachmentPreview) salonImageAttachmentPreview.style.display = 'flex';
        showToast("🖼️ Image ajoutée à votre message !");
      };
      reader.readAsDataURL(file);
    });
  }

  // Suppression de l'image jointe
  if (btnRemoveAttachedImage) {
    btnRemoveAttachedImage.addEventListener('click', () => {
      attachedSalonImageDataUrl = null;
      if (salonImageFileInput) salonImageFileInput.value = '';
      if (salonImageAttachmentPreview) salonImageAttachmentPreview.style.display = 'none';
      showToast("Image retirée du compositeur.");
    });
  }

  // Fermeture du sélecteur d'émojis au clic extérieur
  document.addEventListener('click', (e) => {
    if (salonEmojiPicker && !e.target.closest('#salonEmojiPicker') && !e.target.closest('#btnToggleSalonEmoji')) {
      salonEmojiPicker.style.display = 'none';
    }
  });

  if (inlineSalonPostForm && inlineSalonPostInput) {
    inlineSalonPostForm.addEventListener('submit', (e) => {
      e.preventDefault();
      const text = inlineSalonPostInput.value.trim();
      if (!text && !attachedSalonImageDataUrl) return;

      if (quotedSalonPost && quotedSalonPost.id) {
        const quotedOriginal = findPostById(quotedSalonPost.id);
        if (quotedOriginal) {
          quotedOriginal.quotesCount = Number(quotedOriginal.quotesCount || 0) + 1;
        }
      }

      const newPost = {
        id: `post-${Date.now()}`,
        name: memberName,
        role: "Membre One Vision",
        tag: `# ${activeChannelKey}`,
        avatar: memberAvatar,
        time: "À l'instant",
        text: text || "",
        quoted: quotedSalonPost ? { author: quotedSalonPost.author, excerpt: quotedSalonPost.excerpt } : null,
        image: attachedSalonImageDataUrl || null,
        likes: 1,
        quotesCount: 0,
        userLiked: true,
        replies: []
      };

      if (!channelPostsData[activeChannelKey]) {
        channelPostsData[activeChannelKey] = [];
      }
      channelPostsData[activeChannelKey].unshift(newPost);

      // Synchronisation BDD SQLite via API chat
      if (isPhpEnvironment()) {
        fetch('api/chat.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '' },
          body: JSON.stringify({
            channel: activeChannelKey,
            content: (quotedSalonPost ? `[En réponse à ${quotedSalonPost.author} : "${quotedSalonPost.excerpt}"] ` : '') + (text || "A partagé une image")
          })
        }).catch(err => console.log('Chat backend sync:', err));
      }

      quotedSalonPost = null;
      attachedSalonImageDataUrl = null;
      renderSalonPosts(activeChannelKey, false);
      inlineSalonPostInput.value = '';
      if (salonImageFileInput) salonImageFileInput.value = '';
      if (salonImageAttachmentPreview) salonImageAttachmentPreview.style.display = 'none';
      if (salonQuotePreviewBox) salonQuotePreviewBox.style.display = 'none';
      if (salonEmojiPicker) salonEmojiPicker.style.display = 'none';
      showToast(`🎉 Message publié dans le salon #${activeChannelKey} !`);
    });
  }

  // Modale Admin : Création d'un Nouveau Salon Thématique
  const btnOpenNewSalonModal = document.getElementById('btnOpenNewSalonModal');
  const createSalonModal = document.getElementById('createSalonModal');
  const closeCreateSalonModalBtn = document.getElementById('closeCreateSalonModalBtn');
  const cancelCreateSalonBtn = document.getElementById('cancelCreateSalonBtn');
  const backdropCreateSalon = document.getElementById('backdropCreateSalon');
  const createSalonForm = document.getElementById('createSalonForm');

  const openCreateSalonModal = () => {
    if (createSalonModal) createSalonModal.style.display = 'flex';
  };

  const closeCreateSalonModal = () => {
    if (createSalonModal) createSalonModal.style.display = 'none';
  };

  if (btnOpenNewSalonModal) btnOpenNewSalonModal.addEventListener('click', openCreateSalonModal);
  if (closeCreateSalonModalBtn) closeCreateSalonModalBtn.addEventListener('click', closeCreateSalonModal);
  if (cancelCreateSalonBtn) cancelCreateSalonBtn.addEventListener('click', closeCreateSalonModal);
  if (backdropCreateSalon) backdropCreateSalon.addEventListener('click', closeCreateSalonModal);

  if (createSalonForm) {
    createSalonForm.addEventListener('submit', (e) => {
      e.preventDefault();
      const emojiInput = document.getElementById('newSalonEmoji');
      const nameInput = document.getElementById('newSalonNameInput');
      const descInput = document.getElementById('newSalonDescInput');

      const emoji = emojiInput ? emojiInput.value.trim() : '🚀';
      let rawName = nameInput ? nameInput.value.trim().toLowerCase() : '';
      const slug = rawName.replace(/[^a-z0-9-_]/g, '-').replace(/-+/g, '-');
      const desc = descInput ? descInput.value.trim() : '';

      if (!slug) {
        showToast("Veuillez saisir un identifiant valide pour le salon.");
        return;
      }

      // Initialiser le nouveau canal dans les données
      channelPostsData[slug] = [
        {
          id: `init-${slug}`,
          name: memberName,
          role: "Fondateur et Administrateur",
          tag: `# ${slug}`,
          avatar: memberAvatar,
          time: "À l'instant",
          text: `Bienvenue dans le salon #${slug} ! ${desc || 'Partagez vos réflexions, vos questions et collaborez avec les membres.'}`,
          likes: 2,
          userLiked: true,
          replies: []
        }
      ];

      // Ajouter le nouveau canal dans la barre latérale des canaux
      if (channelsListEl) {
        const newChanDiv = document.createElement('div');
        newChanDiv.className = 'channel-item active';
        newChanDiv.setAttribute('data-channel', slug);
        newChanDiv.textContent = `# ${emoji} ${slug}`;

        document.querySelectorAll('.salons-channels-list .channel-item').forEach(c => c.classList.remove('active'));
        channelsListEl.appendChild(newChanDiv);
      }

      if (salonMainTitle) salonMainTitle.textContent = `Salon # ${emoji} ${slug}`;
      renderSalonPosts(slug);
      closeCreateSalonModal();
      createSalonForm.reset();
      if (emojiInput) emojiInput.value = '🚀';

      showToast(`✨ Le salon #${slug} a été créé et ouvert avec succès !`);
    });
  }

  // Rendu initial du salon général
  renderSalonPosts('general');

  // 8. Modèles et Outils : Téléchargements de Documents et Boîte de Dialogue des Formats
  const resourceCatalog = {
    contrat: {
      title: "Modèle de Contrat de Prestation Freelance",
      subtitle: "Document juridique validé pour freelances, consultants et coachs",
      icon: "📄",
      description: "Ce modèle certifié protège vos prestations et sécurise vos acomptes. Vous pouvez télécharger la version PDF prête à être signée ou la version Word modifiable pour adapter les clauses, délais et tarifs à votre activité.",
      options: [
        {
          ext: "pdf",
          badge: "Prêt à signer",
          badgeClass: "badge-pdf",
          icon: "📥",
          title: "Version PDF (.pdf)",
          meta: "Format sécurisé • 240 Ko • Idéal pour impression ou signature électronique",
          btnLabel: "Télécharger en .PDF"
        },
        {
          ext: "docx",
          badge: "Éditable",
          badgeClass: "badge-word",
          icon: "📝",
          title: "Version Word (.docx)",
          meta: "Document modifiable • Personnalisez vos mentions, clauses et tarifs",
          btnLabel: "Télécharger en .DOCX"
        }
      ]
    },
    trame: {
      title: "Trame d'Appel Découverte et Closing Éthique",
      subtitle: "Script étape par étape en 6 phases (Taux de conversion moyen : 42%)",
      icon: "🎯",
      description: "La structure complète pour mener un entretien de qualification fluide et closer sans pression commerciale. Téléchargez la fiche de synthèse rapide en PDF ou la version Word pour personnaliser les questions de cadrage.",
      options: [
        {
          ext: "pdf",
          badge: "Fiche Mémo",
          badgeClass: "badge-pdf",
          icon: "📥",
          title: "Version PDF (.pdf)",
          meta: "Guide visuel 6 étapes • 180 Ko • Prêt à garder sous les yeux lors de vos appels",
          btnLabel: "Télécharger en .PDF"
        },
        {
          ext: "docx",
          badge: "Modifiable",
          badgeClass: "badge-word",
          icon: "📝",
          title: "Version Word (.docx)",
          meta: "Trame personnalisable • Intégrez vos packages d'accompagnement et objections types",
          btnLabel: "Télécharger en .DOCX"
        }
      ]
    },
    simulateur: {
      title: "Simulateur de Rentabilité et Tarifs Horaires",
      subtitle: "Calculateur automatisé de TJM et seuil de viabilité financière",
      icon: "📊",
      description: "Déterminez le prix exact de vos offres en tenant compte de vos charges URSSAF, de vos congés et de votre temps facturable. Téléchargez le guide explicatif complet ou la matrice Excel avec formules automatiques.",
      options: [
        {
          ext: "pdf",
          badge: "Guide Pratique",
          badgeClass: "badge-pdf",
          icon: "📥",
          title: "Guide Méthodologique (.pdf)",
          meta: "Méthodologie de calcul du TJM et stratégie de packaging de valeur",
          btnLabel: "Télécharger le Guide (.PDF)"
        },
        {
          ext: "csv",
          badge: "Tableur",
          badgeClass: "badge-excel",
          icon: "📊",
          title: "Matrice Excel / .CSV",
          meta: "Fichier tableur dynamique avec calculs et simulateur de rentabilité",
          btnLabel: "Télécharger le Tableur (.CSV)"
        }
      ]
    }
  };

  const resourceDownloadModal = document.getElementById('resourceDownloadModal');
  const closeResourceDownloadModalBtn = document.getElementById('closeResourceDownloadModalBtn');
  const backdropResourceDownload = document.getElementById('backdropResourceDownload');
  const closeResourceDownloadModalFooterBtn = document.getElementById('closeResourceDownloadModalFooterBtn');
  const resModalIcon = document.getElementById('resModalIcon');
  const resModalTitle = document.getElementById('resModalTitle');
  const resModalSubtitle = document.getElementById('resModalSubtitle');
  const resModalDescription = document.getElementById('resModalDescription');
  const resModalVersionsContainer = document.getElementById('resModalVersionsContainer');

  function openResourceDownloadModal(resKey) {
    const data = resourceCatalog[resKey];
    if (!data) return;

    if (resModalIcon) resModalIcon.textContent = data.icon;
    if (resModalTitle) resModalTitle.textContent = data.title;
    if (resModalSubtitle) resModalSubtitle.textContent = data.subtitle;
    if (resModalDescription) resModalDescription.textContent = data.description;

    if (resModalVersionsContainer) {
      resModalVersionsContainer.innerHTML = data.options.map(opt => `
        <div class="resource-version-card">
          <div class="resource-version-left">
            <div class="resource-version-icon-box">${opt.icon}</div>
            <div class="resource-version-details">
              <div class="resource-version-header-line">
                <strong class="resource-version-name">${opt.title}</strong>
                <span class="resource-version-badge ${opt.badgeClass}">${opt.badge}</span>
              </div>
              <p class="resource-version-meta">${opt.meta}</p>
            </div>
          </div>
          <button type="button" class="btn btn-primary btn-sm btn-trigger-version-dl" data-res="${resKey}" data-ext="${opt.ext}">
            ${opt.btnLabel}
          </button>
        </div>
      `).join('');
    }

    if (resourceDownloadModal) {
      resourceDownloadModal.style.display = 'flex';
    }
  }

  function closeResourceDownloadModal() {
    if (resourceDownloadModal) {
      resourceDownloadModal.style.display = 'none';
    }
  }

  if (closeResourceDownloadModalBtn) closeResourceDownloadModalBtn.addEventListener('click', closeResourceDownloadModal);
  if (backdropResourceDownload) backdropResourceDownload.addEventListener('click', closeResourceDownloadModal);
  if (closeResourceDownloadModalFooterBtn) closeResourceDownloadModalFooterBtn.addEventListener('click', closeResourceDownloadModal);

  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
      if (resourceDownloadModal && resourceDownloadModal.style.display === 'flex') {
        closeResourceDownloadModal();
      }
    }
  });

  function downloadBlobFile(filename, content, mimeType) {
    const blob = new Blob([content], { type: mimeType });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = filename;
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    URL.revokeObjectURL(url);
    showToast(`📥 Téléchargement lancé : ${filename}`);
  }

  document.addEventListener('click', (e) => {
    // 1. Bouton flèche déroulante (.btn-split-toggle) pour choisir le format (.PDF ou .DOCX / .CSV)
    const splitToggleBtn = e.target.closest('.btn-split-toggle');
    if (splitToggleBtn) {
      e.stopPropagation();
      const group = splitToggleBtn.closest('.split-download-group');
      const menu = group ? group.querySelector('.split-download-menu') : null;
      const isOpen = menu && (menu.style.display === 'block' || group.classList.contains('open'));

      // Fermer tous les menus de téléchargement ouverts
      document.querySelectorAll('.split-download-menu').forEach(m => m.style.display = 'none');
      document.querySelectorAll('.split-download-group').forEach(g => g.classList.remove('open'));
      document.querySelectorAll('.btn-split-toggle').forEach(t => t.setAttribute('aria-expanded', 'false'));

      if (menu && !isOpen) {
        menu.style.display = 'block';
        group.classList.add('open');
        splitToggleBtn.setAttribute('aria-expanded', 'true');
      }
      return;
    }

    // Fermer les menus déroulants si on clique en dehors
    if (!e.target.closest('.split-download-group')) {
      document.querySelectorAll('.split-download-menu').forEach(m => m.style.display = 'none');
      document.querySelectorAll('.split-download-group').forEach(g => g.classList.remove('open'));
      document.querySelectorAll('.btn-split-toggle').forEach(t => t.setAttribute('aria-expanded', 'false'));
    }

    // 2. Clic sur un bouton de téléchargement (.btn-download-res) dans le bouton split ou son sous-menu
    const dlBtn = e.target.closest('.btn-download-res');
    if (dlBtn) {
      const res = dlBtn.getAttribute('data-res');
      const ext = dlBtn.getAttribute('data-ext') || 'pdf';

      // Fermer le menu déroulant
      document.querySelectorAll('.split-download-menu').forEach(m => m.style.display = 'none');
      document.querySelectorAll('.split-download-group').forEach(g => g.classList.remove('open'));
      document.querySelectorAll('.btn-split-toggle').forEach(t => t.setAttribute('aria-expanded', 'false'));

      handleResourceDownload(res, ext);
      return;
    }

    // Fallback boutons historique
    const versionDlBtn = e.target.closest('.btn-trigger-version-dl');
    if (versionDlBtn) {
      const res = versionDlBtn.getAttribute('data-res');
      const ext = versionDlBtn.getAttribute('data-ext') || 'pdf';
      handleResourceDownload(res, ext);
      return;
    }
  });

  function handleResourceDownload(res, ext) {
    if (res === 'contrat') {
      if (ext === 'pdf') {
        const contratPdf = `%PDF-1.4
% CONTRAT DE PRESTATION DE SERVICES FREELANCE et COACHING
==============================================================
Édité par : One Vision Community (Espace Membre)
Validé par juriste d'affaires spécialisé Web, Conseil et Formation

ENTRE LES SOUSSIGNÉS :
Le Prestataire : [Nom de votre entreprise / Freelance]
Email : [Votre email professionnel]
SIRET : [Votre numéro SIRET]

ET :
Le Client : [Nom du client / Entreprise]
Email : [Email du client]

ARTICLE 1 - OBJET DE LA PRESTATION
Le Prestataire s'engage à réaliser pour le compte du Client les prestations définies comme suit :
- Analyse stratégique, cadrage et livrables d'accompagnement
- Séances de suivi hebdomadaire et support par messagerie dédiée

ARTICLE 2 - TARIFS ET MODALITÉS DE RÈGLEMENT
Le montant forfaitaire de la prestation est fixé à [Montant] € Hors Taxes.
Acompte de 30% à la signature du contrat, solde à la livraison finale.

ARTICLE 3 - PROPRIÉTÉ INTELLECTUELLE
Les livrables développés deviennent la propriété exclusive du Client après paiement intégral de la facture.

Fait à ................................., le ....................
Signature du Prestataire :                   Signature du Client :
`;
        downloadBlobFile('Contrat_Prestation_Freelance_OneVision.pdf', contratPdf, 'application/pdf');
      } else {
        const contratDocx = `CONTRAT DE PRESTATION DE SERVICES FREELANCE et COACHING (FORMAT WORD EDITABLE)
One Vision Community - Document Officiel
... (Document complet prêt à l'emploi avec clauses de garantie et paiement) ...`;
        downloadBlobFile('Contrat_Prestation_Freelance_OneVision.docx', contratDocx, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document');
      }
    } else if (res === 'trame') {
      if (ext === 'pdf') {
        const tramePdf = `%PDF-1.4
% TRAME D'APPEL DÉCOUVERTE et CLOSING ÉTHIQUE EN 6 ÉTAPES
=========================================================
Méthode One Vision Community • Taux de conversion moyen : 42%

PHASE 1 : LE BRIS DE GLACE et CADRAGE (3 minutes)
- "Bonjour [Prénom], ravi d'échanger avec vous aujourd'hui. L'objectif des 30 prochaines minutes est de faire un état des lieux de votre activité, de comprendre vos blocages actuels et de voir en toute franchise si je suis la bonne personne pour vous aider. Ça vous convient ?"

PHASE 2 : LA SITUATION ACTUELLE (5 minutes)
- "Où en est votre activité aujourd'hui ?"
- "Quel est votre chiffre d'affaires moyen mensuel ?"

PHASE 3 : LA SITUATION DÉSIRÉE (5 minutes)
- "Où aimeriez-vous être dans 6 mois ?"
- "Qu'est-ce que cela changerait concrètement pour vous et votre quotidien ?"

PHASE 4 : LES BLOCAGES CLÉS (7 minutes)
- "Qu'est-ce qui vous empêche d'atteindre cet objectif seul aujourd'hui ?"
- "Qu'avez-vous déjà essayé qui n'a pas fonctionné ?"

PHASE 5 : LA PRÉSENTATION DE L'OFFRE ADAPTÉE (7 minutes)
- "Au vu de ce que vous venez de me décrire, voici le plan d'action en 3 piliers que nous mettrions en place..."

PHASE 6 : LE CLOSING et TRAITEMENT DES QUESTIONS (5 minutes)
- "Sur une échelle de 1 à 10, où vous situez-vous par rapport à ce projet ?"
- "Avez-vous des questions sur les modalités de démarrage ?"
`;
        downloadBlobFile('Trame_Appel_Decouverte_Closing.pdf', tramePdf, 'application/pdf');
      } else {
        const trameDocx = `TRAME D'APPEL DÉCOUVERTE et CLOSING ÉTHIQUE (FORMAT WORD MODIFIABLE)
... (Script complet mot-à-mot avec réponses aux objections) ...`;
        downloadBlobFile('Trame_Appel_Decouverte_Closing.docx', trameDocx, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document');
      }
    } else if (res === 'simulateur') {
      if (ext === 'pdf') {
        const simuPdf = `%PDF-1.4
% GUIDE PRATIQUE DU SIMULATEUR DE RENTABILITÉ et TAUX JOURNALIER
===============================================================
One Vision Community - Guide méthodologique de calcul du TJM

1. Fixer son revenu net cible mensuel (ex: 3 500 € net)
2. Intégrer les charges sociales URSSAF (22% à 24% en micro-entreprise)
3. Intégrer les frais d'outils et abonnements logiciels (150 € / mois)
4. Déduire les jours non facturables (prospection, gestion, congés : 6 à 8 jours / mois)
5. Formule : TJM = (Charges totales + Objectif Net) / Jours Facturables

Exemple : Pour 5 000 € HT facturés sur 12 jours = TJM minimum conseillé de 416,67 € HT.
`;
        downloadBlobFile('Guide_Simulateur_Rentabilite_TJM.pdf', simuPdf, 'application/pdf');
      } else {
        const csvContent = `Catégorie,Indicateur,Valeur mensuelle (€),Commentaires
Revenus,Objectif de chiffre d'affaires,5000,Objectif net avant impôts
Charges,Cotisations sociales URSSAF (22%),1100,Régime micro-entreprise
Charges,Outils logiciels et abonnements,150,SaaS et outils métiers
Charges,Assurance et compte pro,60,Frais fixes indispensables
Temps,Jours travaillés par mois,18,Moyenne sur l'année
Temps,Jours facturés aux clients,12,6 jours dédiés à l'administratif et prospection
Résultat,Taux Journalier Moyen (TJM) Conseillé,416.67,Prix minimal à facturer par jour
`;
        downloadBlobFile('Simulateur_Rentabilite_TJM_OneVision.csv', csvContent, 'text/csv;charset=utf-8;');
      }
    }
  }

  // Intégration Directe Google Calendar (Rappel et Agenda)
  function addToGoogleCalendar(title, dates, details, location) {
    const gcalUrl = `https://calendar.google.com/calendar/render?action=TEMPLATE&text=${encodeURIComponent(title)}&dates=${encodeURIComponent(dates)}&details=${encodeURIComponent(details)}&location=${encodeURIComponent(location)}`;
    window.open(gcalUrl, '_blank', 'noopener,noreferrer');
    showToast(`📅 Événement ouvert dans votre Google Agenda : ${title}`);
  }

  document.addEventListener('click', (e) => {
    const gcalBtn = e.target.closest('.btn-add-google-cal');
    if (gcalBtn) {
      const title = gcalBtn.getAttribute('data-cal-title') || 'Mastermind One Vision';
      const dates = gcalBtn.getAttribute('data-cal-date') || '20260924T183000Z/20260924T200000Z';
      const desc = gcalBtn.getAttribute('data-cal-desc') || 'Session Live One Vision Community';
      const loc = gcalBtn.getAttribute('data-cal-loc') || 'Espace Live One Vision (dashboard.html)';
      addToGoogleCalendar(title, dates, desc, loc);
    }
  });

  // 9. Messagerie Privée avec Historique d'Échanges et Réponse Automatique Réaliste
  const directMessageModal = document.getElementById('directMessageModal');
  const closeDirectMessageModalBtn = document.getElementById('closeDirectMessageModalBtn');
  const backdropDirectMessage = document.getElementById('backdropDirectMessage');
  const directMessageForm = document.getElementById('directMessageForm');
  const dmRecipientName = document.getElementById('dmRecipientName');
  const dmRecipientRole = document.getElementById('dmRecipientRole');
  const dmRecipientAvatar = document.getElementById('dmRecipientAvatar');
  const dmConversationBox = document.getElementById('dmConversationBox');
  const dmMessageInput = document.getElementById('dmMessageInput');

  let currentDmRecipient = "Aurore M.";

  const memberConversations = {
    "Aurore M.": [
      { sender: 'them', text: "Hello Katahana ! Ravi d'échanger avec toi. En quoi puis-je t'aider sur ton projet ou ton branding aujourd'hui ?", time: "18:42" }
    ],
    "Cyril D.": [
      { sender: 'them', text: "Salut Katahana ! Bienvenue dans la communauté. Si tu as des questions sur le positionnement de tes forfaits de coaching, dis-moi tout !", time: "17:15" }
    ],
    "Florian L.": [
      { sender: 'them', text: "Hello ! J'ai vu tes interactions dans le salon général. Toujours disponible si tu veux échanger sur la prospection B2B !", time: "Hier 14:10" }
    ],
    "Sarah B.": [
      { sender: 'them', text: "Bonjour Katahana ! Ravie de te connecter ici. As-tu pu mettre en pratique les retours du dernier atelier de co-working ?", time: "Hier 16:30" }
    ],
    "Maxime T.": [
      { sender: 'them', text: "Hello ! Dispo si tu as besoin d'un coup de main sur l'automatisation de ton back-office ou Stripe.", time: "12:05" }
    ],
    "Thomas R.": [
      { sender: 'them', text: "Salut ! On se retrouve ce dimanche pour le bilan de la semaine. Prépare tes victoires et tes questions blocages !", time: "09:30" }
    ]
  };

  function renderDmConversation(recipientName) {
    if (!dmConversationBox) return;
    const history = memberConversations[recipientName] || [
      { sender: 'them', text: `Bonjour ! Ravi de faire ta connaissance sur One Vision. N'hésite pas à me poser tes questions.`, time: "À l'instant" }
    ];
    memberConversations[recipientName] = history;

    dmConversationBox.innerHTML = history.map(msg => `
      <div class="dm-bubble ${msg.sender === 'me' ? 'dm-bubble-out' : 'dm-bubble-in'}">
        <div class="dm-bubble-text">${escapeHtml(msg.text)}</div>
        <span class="dm-bubble-time">${msg.time}</span>
      </div>
    `).join('');

    dmConversationBox.scrollTop = dmConversationBox.scrollHeight;
  }

  function openDirectMessageWithMember(name, role, avatar) {
    currentDmRecipient = name;
    if (dmRecipientName) dmRecipientName.textContent = `Message privé avec ${name}`;
    if (dmRecipientRole) dmRecipientRole.textContent = `${role} • En ligne`;
    if (dmRecipientAvatar) {
      dmRecipientAvatar.src = avatar;
      dmRecipientAvatar.alt = name;
    }

    renderDmConversation(name);
    if (directMessageModal) directMessageModal.style.display = 'flex';
    if (dmMessageInput) {
      dmMessageInput.value = '';
      dmMessageInput.focus();
    }
  }

  const closeDirectMessageModal = () => {
    if (directMessageModal) directMessageModal.style.display = 'none';
  };

  if (closeDirectMessageModalBtn) closeDirectMessageModalBtn.addEventListener('click', closeDirectMessageModal);
  if (backdropDirectMessage) backdropDirectMessage.addEventListener('click', closeDirectMessageModal);

  // Ouverture depuis l'annuaire des membres
  document.addEventListener('click', (e) => {
    const dmBtn = e.target.closest('.btn-send-dm');
    if (dmBtn) {
      const name = dmBtn.getAttribute('data-member-name') || 'Membre';
      const role = dmBtn.getAttribute('data-member-role') || 'Membre vérifié';
      const avatar = dmBtn.getAttribute('data-member-avatar') || './img/avatar-aurore.jpg';
      openDirectMessageWithMember(name, role, avatar);
    }
  });

  // Envoi du message privé avec indicateur de frappe et réponse simulée
  if (directMessageForm && dmMessageInput) {
    directMessageForm.addEventListener('submit', (e) => {
      e.preventDefault();
      const messageText = dmMessageInput.value.trim();
      if (!messageText) return;

      const now = new Date();
      const timeStr = `${String(now.getHours()).padStart(2, '0')}:${String(now.getMinutes()).padStart(2, '0')}`;

      // 1. Ajouter le message de l'utilisateur
      if (!memberConversations[currentDmRecipient]) {
        memberConversations[currentDmRecipient] = [];
      }
      memberConversations[currentDmRecipient].push({
        sender: 'me',
        text: messageText,
        time: timeStr
      });

      renderDmConversation(currentDmRecipient);
      dmMessageInput.value = '';
      showToast(`📨 Message envoyé à ${currentDmRecipient} !`);

      // 2. Afficher l'indicateur de frappe
      setTimeout(() => {
        if (dmConversationBox && directMessageModal.style.display !== 'none') {
          const typingEl = document.createElement('div');
          typingEl.className = 'dm-typing-indicator';
          typingEl.id = 'dmTypingIndicator';
          typingEl.textContent = `${currentDmRecipient} est en train d'écrire...`;
          dmConversationBox.appendChild(typingEl);
          dmConversationBox.scrollTop = dmConversationBox.scrollHeight;
        }
      }, 700);

      // 3. Réponse réaliste de l'interlocuteur après ~2 secondes
      setTimeout(() => {
        const typingEl = document.getElementById('dmTypingIndicator');
        if (typingEl) typingEl.remove();

        const firstName = currentDmRecipient.split(' ')[0];
        const repliesPool = [
          `Merci pour ton message Katahana ! J'ai bien noté tes éléments. Je regarde ça en détail et je te réponds posément d'ici la fin de journée. On reste en contact ! 🙌`,
          `Super initiative Katahana ! Ton approche est très pertinente. On en reparle aussi lors du prochain live de co-working !`,
          `Bien reçu ! Merci pour ce retour. C'est exactement le type d'entraide concrète qu'on adore partager dans l'Academy. À très vite !`
        ];
        const chosenReply = repliesPool[Math.floor(Math.random() * repliesPool.length)];

        memberConversations[currentDmRecipient].push({
          sender: 'them',
          text: chosenReply,
          time: timeStr
        });

        renderDmConversation(currentDmRecipient);
        showToast(`📩 Nouveau message reçu de ${currentDmRecipient} !`);
      }, 2200);
    });
  }

  // 9b. Lecteur Vidéo Replay HD Interactif des Masterclasses
  const replayPlayerModal = document.getElementById('replayPlayerModal');
  const closeReplayPlayerModalBtn = document.getElementById('closeReplayPlayerModalBtn');
  const closeReplayPlayerModalFooterBtn = document.getElementById('closeReplayPlayerModalFooterBtn');
  const backdropReplayPlayer = document.getElementById('backdropReplayPlayer');
  const replayModalTitle = document.getElementById('replayModalTitle');
  const replayModalCategory = document.getElementById('replayModalCategory');
  const replayModalHostName = document.getElementById('replayModalHostName');
  const replayModalHostAvatar = document.getElementById('replayModalHostAvatar');
  const replayModalMeta = document.getElementById('replayModalMeta');
  const replayModalDescription = document.getElementById('replayModalDescription');
  const replayVideoPoster = document.getElementById('replayVideoPoster');
  const replayHudDuration = document.getElementById('replayHudDuration');
  const replayTimestamp = document.getElementById('replayTimestamp');
  const replayTimelineProgress = document.getElementById('replayTimelineProgress');
  const replayTimelineBar = document.getElementById('replayTimelineBar');
  const replayPlayPauseToggle = document.getElementById('replayPlayPauseToggle');
  const replayBigPlayBtn = document.getElementById('replayBigPlayBtn');
  const replaySpeedBtn = document.getElementById('replaySpeedBtn');
  const replayFullscreenBtn = document.getElementById('replayFullscreenBtn');
  const btnReplayActionDownload = document.getElementById('btnReplayActionDownload');
  const btnReplayOpenWorksheet = document.getElementById('btnReplayOpenWorksheet');

  let isReplayPlaying = true;
  let replayProgressPercent = 28;
  const speedOptions = ['1.0x', '1.25x', '1.5x', '2.0x'];
  let currentSpeedIdx = 1;

  function openReplayModal(card) {
    if (!replayPlayerModal) return;
    const title = card.getAttribute('data-replay-title') || 'Masterclass Replay HD';
    const cat = card.getAttribute('data-replay-cat') || 'Formation Replay';
    const host = card.getAttribute('data-replay-host') || 'Mentor One Vision';
    const views = card.getAttribute('data-replay-views') || '450';
    const duration = card.getAttribute('data-replay-duration') || '1h 15min';
    const thumb = card.getAttribute('data-replay-thumb') || './img/feature-replays.jpg';
    const desc = card.getAttribute('data-replay-desc') || 'Accédez à l\'enregistrement intégral de cette session intensive.';

    if (replayModalTitle) replayModalTitle.textContent = title;
    if (replayModalCategory) replayModalCategory.textContent = cat;
    if (replayModalHostName) replayModalHostName.textContent = host;
    if (replayModalMeta) replayModalMeta.textContent = `Animé par ${host} • ${views} vues • Durée : ${duration}`;
    if (replayModalDescription) replayModalDescription.textContent = desc;
    if (replayVideoPoster) replayVideoPoster.src = thumb;
    if (replayHudDuration) replayHudDuration.textContent = duration;
    if (replayTimestamp) replayTimestamp.textContent = `18:40 / ${duration}`;
    if (replayTimelineProgress) replayTimelineProgress.style.width = '24%';

    if (host.includes('Cyril') && replayModalHostAvatar) replayModalHostAvatar.src = './img/avatar-cyril.jpg';
    else if (host.includes('Sarah') && replayModalHostAvatar) replayModalHostAvatar.src = './img/avatar-sarah.jpg';
    else if (host.includes('Maxime') && replayModalHostAvatar) replayModalHostAvatar.src = './img/avatar-maxime.jpg';

    isReplayPlaying = true;
    if (replayPlayPauseToggle) replayPlayPauseToggle.textContent = '⏸️ Pause';
    if (replayBigPlayBtn) replayBigPlayBtn.style.display = 'none';

    replayPlayerModal.style.display = 'flex';
    showToast(`🎬 Lecture du Replay : ${title}`);
  }

  function closeReplayModal() {
    if (replayPlayerModal) replayPlayerModal.style.display = 'none';
  }

  document.addEventListener('click', (e) => {
    const replayCard = e.target.closest('.replay-card');
    if (replayCard) {
      openReplayModal(replayCard);
    }
  });

  if (closeReplayPlayerModalBtn) closeReplayPlayerModalBtn.addEventListener('click', closeReplayModal);
  if (closeReplayPlayerModalFooterBtn) closeReplayPlayerModalFooterBtn.addEventListener('click', closeReplayModal);
  if (backdropReplayPlayer) backdropReplayPlayer.addEventListener('click', closeReplayModal);

  if (replayPlayPauseToggle && replayBigPlayBtn) {
    const toggleReplayPlay = () => {
      isReplayPlaying = !isReplayPlaying;
      if (isReplayPlaying) {
        replayPlayPauseToggle.textContent = '⏸️ Pause';
        replayBigPlayBtn.style.display = 'none';
        showToast('▶️ Replay HD en cours de lecture');
      } else {
        replayPlayPauseToggle.textContent = '▶️ Lecture';
        replayBigPlayBtn.style.display = 'flex';
        showToast('⏸️ Replay en pause');
      }
    };
    replayPlayPauseToggle.addEventListener('click', toggleReplayPlay);
    replayBigPlayBtn.addEventListener('click', toggleReplayPlay);
  }

  if (replaySpeedBtn) {
    replaySpeedBtn.addEventListener('click', () => {
      currentSpeedIdx = (currentSpeedIdx + 1) % speedOptions.length;
      replaySpeedBtn.textContent = `⚡ ${speedOptions[currentSpeedIdx]}`;
      showToast(`Vitesse de lecture ajustée à ${speedOptions[currentSpeedIdx]}`);
    });
  }

  if (replayTimelineBar && replayTimelineProgress) {
    replayTimelineBar.addEventListener('click', (e) => {
      const rect = replayTimelineBar.getBoundingClientRect();
      const clickX = e.clientX - rect.left;
      const pct = Math.max(0, Math.min(100, (clickX / rect.width) * 100));
      replayTimelineProgress.style.width = `${pct}%`;
      showToast(`Progression calée à ${Math.round(pct)}%`);
    });
  }

  if (replayFullscreenBtn) {
    replayFullscreenBtn.addEventListener('click', () => {
      const videoScreen = document.getElementById('replayVideoScreen');
      if (videoScreen) {
        if (!document.fullscreenElement) {
          videoScreen.requestFullscreen().catch(() => {});
        } else {
          document.exitFullscreen().catch(() => {});
        }
      }
    });
  }

  if (btnReplayActionDownload) {
    btnReplayActionDownload.addEventListener('click', () => {
      handleResourceDownload('contrat', 'pdf');
    });
  }

  if (btnReplayOpenWorksheet) {
    btnReplayOpenWorksheet.addEventListener('click', () => {
      closeReplayModal();
      const atelierModal = document.getElementById('atelierWorksheetModal');
      if (atelierModal) atelierModal.style.display = 'flex';
    });
  }

  // 9c. Profil Détaillé des Membres et Accomplissements Professionnels
  const memberProfileModal = document.getElementById('memberProfileModal');
  const closeMemberProfileModalBtn = document.getElementById('closeMemberProfileModalBtn');
  const backdropMemberProfile = document.getElementById('backdropMemberProfile');
  const profileModalAvatar = document.getElementById('profileModalAvatar');
  const profileModalName = document.getElementById('profileModalName');
  const profileModalBadge = document.getElementById('profileModalBadge');
  const profileModalRole = document.getElementById('profileModalRole');
  const profileModalLocation = document.getElementById('profileModalLocation');
  const profileStatMissions = document.getElementById('profileStatMissions');
  const profileStatRating = document.getElementById('profileStatRating');
  const profileStatMasterminds = document.getElementById('profileStatMasterminds');
  const profileModalAbout = document.getElementById('profileModalAbout');
  const profileModalSkills = document.getElementById('profileModalSkills');
  const profileLinkWebsite = document.getElementById('profileLinkWebsite');
  const profileLinkWebsiteUrl = document.getElementById('profileLinkWebsiteUrl');
  const profileLinkLinkedin = document.getElementById('profileLinkLinkedin');
  const profileLinkLinkedinUrl = document.getElementById('profileLinkLinkedinUrl');
  const profileLinkCommunity = document.getElementById('profileLinkCommunity');
  const profileLinkCommunityUrl = document.getElementById('profileLinkCommunityUrl');
  const btnCopyProfileLink = document.getElementById('btnCopyProfileLink');
  const btnProfileSendDm = document.getElementById('btnProfileSendDm');

  let activeProfileMember = null;

  const membersDirectoryData = {
    "aurore": {
      id: "aurore",
      name: "Aurore M.",
      role: "Fondatrice Studio Créatif et Directrice Artistique",
      subRole: "Direction Artistique, Design de Marques et Webflow",
      badge: "🎨 Experte Branding et DA",
      avatar: "./img/avatar-aurore.jpg",
      location: "Paris, France",
      tenure: "8 mois",
      stats: {
        missions: "85+",
        rating: "4.9/5",
        lives: "14",
        partners: "28"
      },
      about: "J'accompagne les consultants, coachs et créateurs indépendants à bâtir une identité visuelle et un univers de marque haut de gamme. Mon métier est de transformer votre expertise en une présence magnétique et percutante qui vous permet de justifier naturellement des tarifs 2 à 3 fois plus élevés sans la moindre négociation.",
      skills: ["Identité Visuelle Premium", "Direction Artistique Figma", "Design de Pages de Vente", "Webflow", "Refonte Graphique d'Offres"],
      socials: [
        { type: "linkedin", name: "LinkedIn Pro", handle: "linkedin.com/in/aurore-design", url: "https://www.linkedin.com/in/aurore-design", icon: "💼" },
        { type: "website", name: "Site Web et Portfolio", handle: "aurore-studio.design", url: "https://aurore-studio.design", icon: "🌐" },
        { type: "community", name: "Canal Créatif et Veille", handle: "t.me/creatif_brand_hub", url: "https://t.me/creatif_brand_hub", icon: "💬" }
      ],
      links: {
        website: "https://aurore-studio.design",
        websiteDisplay: "aurore-studio.design (Portfolio)",
        linkedin: "https://linkedin.com/in/aurore-design",
        linkedinDisplay: "linkedin.com/in/aurore-design",
        community: "https://t.me/creatif_brand_hub",
        communityDisplay: "t.me/creatif_brand_hub (Canal Design)"
      }
    },
    "cyril": {
      id: "cyril",
      name: "Cyril D.",
      role: "Coach Business et Mentor High-Ticket",
      subRole: "Fondateur Mentorat One Vision et Stratège Commercial",
      badge: "👑 Mentor et Host Officiel",
      avatar: "./img/avatar-cyril.jpg",
      location: "Lyon, France",
      tenure: "1 an et 4 mois",
      stats: {
        missions: "120+",
        rating: "5.0/5",
        lives: "36",
        partners: "45"
      },
      about: "Ancien dirigeant d'agence et consultant en stratégie commerciale, j'aide les freelances et prestataires de services à sortir de la précarité du tarif horaire pour packager des accompagnements complets à plus de 2 000€ et structurer un pipeline commercial prévisible et serein.",
      skills: ["Packaging d'Offres 2000€+", "Closing et Négociation Éthique", "Stratégie Prix et TJM", "Prospection Grand Compte", "Scaling Solo"],
      socials: [
        { type: "linkedin", name: "LinkedIn Pro", handle: "linkedin.com/in/cyril-mentor", url: "https://www.linkedin.com/in/cyril-mentor", icon: "💼" },
        { type: "website", name: "Cabinet de Conseil", handle: "cyrild-conseil.fr", url: "https://cyrild-conseil.fr", icon: "🌐" },
        { type: "community", name: "Discord VIP One Vision", handle: "discord.gg/onevision-mentors", url: "https://discord.gg/onevision-mentors", icon: "💬" }
      ],
      links: {
        website: "https://cyrild-conseil.fr",
        websiteDisplay: "cyrild-conseil.fr (Cabinet Conseil)",
        linkedin: "https://linkedin.com/in/cyril-mentor",
        linkedinDisplay: "linkedin.com/in/cyril-mentor",
        community: "https://discord.gg/onevision-mentors",
        communityDisplay: "Discord VIP One Vision (Salon Mentors)"
      }
    },
    "florian": {
      id: "florian",
      name: "Florian L.",
      role: "Consultant Stratégie B2B et Prospection LinkedIn",
      subRole: "Growth Engineer et Spécialiste Acquisition Outbound",
      badge: "💼 Expert Prospection B2B",
      avatar: "./img/avatar-florian.jpg",
      location: "Bruxelles, Belgique",
      tenure: "6 mois",
      stats: {
        missions: "42",
        rating: "4.8/5",
        lives: "8",
        partners: "19"
      },
      about: "Spécialiste de l'acquisition de leads B2B sans publicité payante. Je crée des routines de prospection multicanale (LinkedIn, cold emailing ultra-personnalisé, réseaux d'affaires) pour remplir les agendas des prestataires et consultants avec des prospects qualifiés et prêts à acheter.",
      skills: ["Prospection LinkedIn Outbound", "Cold Emailing Ciblé", "Social Selling B2B", "Tunnels de Prise de RDV", "Scripts de Prospection"],
      socials: [
        { type: "linkedin", name: "LinkedIn Pro (15k abonnés)", handle: "linkedin.com/in/florian-b2b", url: "https://www.linkedin.com/in/florian-b2b", icon: "💼" },
        { type: "website", name: "Agence Growth B2B", handle: "florian-b2b-growth.com", url: "https://florian-b2b-growth.com", icon: "🌐" },
        { type: "community", name: "Canal Outbound Telegram", handle: "t.me/b2b_prospection_pro", url: "https://t.me/b2b_prospection_pro", icon: "💬" }
      ],
      links: {
        website: "https://florian-b2b-growth.com",
        websiteDisplay: "florian-b2b-growth.com (Agence B2B)",
        linkedin: "https://linkedin.com/in/florian-b2b",
        linkedinDisplay: "linkedin.com/in/florian-b2b (15k abonnés)",
        community: "https://t.me/b2b_prospection_pro",
        communityDisplay: "t.me/b2b_prospection_pro (Veille Outbound)"
      }
    },
    "sarah": {
      id: "sarah",
      name: "Sarah B.",
      role: "Copywriter et Formatrice en Vente Écrite",
      subRole: "Conception de Pages de Vente et Séquences Emailing",
      badge: "✒️ Copywriter Certifiée",
      avatar: "./img/avatar-sarah.jpg",
      location: "Bordeaux, France",
      tenure: "10 mois",
      stats: {
        missions: "64",
        rating: "4.9/5",
        lives: "11",
        partners: "31"
      },
      about: "J'aide les solopreneurs et infopreneurs à convertir des lecteurs passifs en acheteurs enthousiastes grâce à la précision des mots. Spécialisée en conception de pages de vente persuasives, séquences emails de lancement et newsletters à fort taux d'engagement.",
      skills: ["Pages de Vente Persuasives", "Emails de Lancement", "Newsletters Hebdomadaires", "Psychologie de Conversion", "Storytelling"],
      socials: [
        { type: "linkedin", name: "LinkedIn Pro", handle: "linkedin.com/in/sarah-copywriter", url: "https://www.linkedin.com/in/sarah-copywriter", icon: "💼" },
        { type: "website", name: "Études de Cas et Portfolio", handle: "sarahb-copywriting.com", url: "https://sarahb-copywriting.com", icon: "🌐" },
        { type: "community", name: "Newsletter Substack", handle: "sarahb.substack.com", url: "https://sarahb.substack.com", icon: "💬" }
      ],
      links: {
        website: "https://sarahb-copywriting.com",
        websiteDisplay: "sarahb-copywriting.com (Études de Cas)",
        linkedin: "https://linkedin.com/in/sarah-copywriter",
        linkedinDisplay: "linkedin.com/in/sarah-copywriter",
        community: "https://sarahb.substack.com",
        communityDisplay: "sarahb.substack.com (Newsletter Hebdo)"
      }
    },
    "alexandre": {
      id: "alexandre",
      name: "Alexandre L.",
      role: "Architecte No-Code et Automatisations IA",
      subRole: "Expert Make, Zapier et Intégrations Stripe / Notion",
      badge: "⚡ Expert No-Code et Workflows",
      avatar: "./img/avatar-marc.jpg",
      location: "Nantes, France",
      tenure: "5 mois",
      stats: {
        missions: "50+",
        rating: "4.9/5",
        lives: "6",
        partners: "24"
      },
      about: "J'élimine les tâches répétitives et chronophages des indépendants en concevant des architectures No-Code robustes reliant Stripe, Notion, Airtable, Make et l'IA. Libérez 10 à 15 heures par semaine sur votre gestion administrative et facturation.",
      skills: ["Make (Integromat)", "Zapier Avancé", "Intégrations IA et ChatGPT", "Stripe Customer Portal", "CRM Notion et Airtable"],
      socials: [
        { type: "linkedin", name: "LinkedIn Pro", handle: "linkedin.com/in/alexandre-nocode", url: "https://www.linkedin.com/in/alexandre-nocode", icon: "💼" },
        { type: "website", name: "Plateforme et Démos No-Code", handle: "alexandre-nocode.io", url: "https://alexandre-nocode.io", icon: "🌐" },
        { type: "community", name: "Club No-Code et IA", handle: "t.me/nocode_ia_france", url: "https://t.me/nocode_ia_france", icon: "💬" }
      ],
      links: {
        website: "https://alexandre-nocode.io",
        websiteDisplay: "alexandre-nocode.io (Démos en direct)",
        linkedin: "https://linkedin.com/in/alexandre-nocode",
        linkedinDisplay: "linkedin.com/in/alexandre-nocode",
        community: "https://t.me/nocode_ia_france",
        communityDisplay: "t.me/nocode_ia_france (Club No-Code)"
      }
    },
    "thomas": {
      id: "thomas",
      name: "Thomas R.",
      role: "Mentor Leadership et Posture Dirigeant",
      subRole: "Psychologie de la Haute Performance et Déblocage Mental",
      badge: "🧠 Coach Leadership et Mindset",
      avatar: "./img/avatar-cyril.jpg",
      location: "Genève, Suisse",
      tenure: "1 an et 1 mois",
      stats: {
        missions: "90+",
        rating: "5.0/5",
        lives: "28",
        partners: "40"
      },
      about: "J'accompagne les entrepreneurs ambitieux à briser leur plafond de verre psychologique, éliminer le syndrome de l'imposteur face aux clients d'envergure et maintenir une clarté stratégique sans s'épuiser. Animateur fidèle du rendez-vous du dimanche soir.",
      skills: ["Psychologie de la Haute Performance", "Posture Dirigeant", "Gestion du Doute et Résilience", "Vision Stratégique", "Déblocage Mental"],
      socials: [
        { type: "linkedin", name: "LinkedIn Pro", handle: "linkedin.com/in/thomas-leadership", url: "https://www.linkedin.com/in/thomas-leadership", icon: "💼" },
        { type: "website", name: "Cabinet Suisse Leadership", handle: "thomasr-leadership.ch", url: "https://thomasr-leadership.ch", icon: "🌐" },
        { type: "community", name: "Cercle Privé Mastermind", handle: "t.me/mastermind_mindset_pro", url: "https://t.me/mastermind_mindset_pro", icon: "💬" }
      ],
      links: {
        website: "https://thomasr-leadership.ch",
        websiteDisplay: "thomasr-leadership.ch (Cabinet Suisse)",
        linkedin: "https://linkedin.com/in/thomas-leadership",
        linkedinDisplay: "linkedin.com/in/thomas-leadership",
        community: "https://t.me/mastermind_mindset_pro",
        communityDisplay: "t.me/mastermind_mindset_pro (Cercle Privé)"
      }
    }
  };

  // Éléments de la page dédiée Profil Membre (#tab-profil-membre)
  const tabProfilMembre = document.getElementById('tab-profil-membre');
  const btnBackFromMemberProfile = document.getElementById('btnBackFromMemberProfile');
  const memberPageBanner = document.getElementById('memberPageBanner');
  const memberPageAvatar = document.getElementById('memberPageAvatar');
  const memberPageName = document.getElementById('memberPageName');
  const memberPageBadgeRole = document.getElementById('memberPageBadgeRole');
  const memberPageRoleSub = document.getElementById('memberPageRoleSub');
  const memberPageLocation = document.getElementById('memberPageLocation');
  const memberPageTenure = document.getElementById('memberPageTenure');
  const memberPageAbout = document.getElementById('memberPageAbout');
  const memberPageSkills = document.getElementById('memberPageSkills');
  const memberPageSocialsList = document.getElementById('memberPageSocialsList');
  const btnMemberPageSendDm = document.getElementById('btnMemberPageSendDm');
  const btnMemberPageEditOwn = document.getElementById('btnMemberPageEditOwn');
  const btnMemberPageCopyLink = document.getElementById('btnMemberPageCopyLink');

  const DEFAULT_PROFILE_BANNER = 'linear-gradient(135deg, #1d4ed8 0%, #3b82f6 50%, #0ea5e9 100%)';

  function applyBannerBackground(el, bannerVal) {
    if (!el) return;
    const val = (bannerVal || '').trim() || DEFAULT_PROFILE_BANNER;
    if (/^(data:image\/|https?:\/\/|\.?\/)/i.test(val)) {
      el.style.background = '';
      el.style.backgroundImage = `url("${val.replace(/"/g, '%22')}")`;
      el.style.backgroundSize = 'cover';
      el.style.backgroundPosition = 'center';
    } else {
      el.style.backgroundImage = '';
      el.style.background = val;
    }
  }

  function formatDisplayHandle(url) {
    try {
      const parsed = new URL(url.startsWith('http') ? url : 'https://' + url);
      return (parsed.hostname.replace(/^www\./, '') + parsed.pathname.replace(/\/$/, '')).slice(0, 42);
    } catch (e) {
      return url.slice(0, 42);
    }
  }

  function normalizeProfileLink(url) {
    const t = String(url || '').trim();
    if (!t) return '';
    return /^https?:\/\//i.test(t) ? t : 'https://' + t;
  }

  function getStoredProfileData() {
    const phpProf = (typeof window !== 'undefined' && window.OV_CURRENT_USER_PROFILE) ? window.OV_CURRENT_USER_PROFILE : null;
    const pick = (lsKey, phpKey, fallback) => {
      const lsVal = localStorage.getItem(lsKey);
      if (lsVal !== null && lsVal !== '') return lsVal;
      if (phpProf && phpProf[phpKey]) return phpProf[phpKey];
      return fallback;
    };
    return {
      name: pick('ov_member_name', 'full_name', memberName || 'Katahana Désiré'),
      role: pick('ov_member_role', 'job_title', 'Entrepreneur et Fondateur'),
      phone: pick('ov_member_phone', 'phone', memberPhone || '+33 6 84 92 10 33'),
      avatar: pick('ov_member_avatar', 'avatar', memberAvatar || './img/avatar-maxime.jpg'),
      banner: pick('ov_member_banner', 'banner', DEFAULT_PROFILE_BANNER),
      location: pick('ov_member_location', 'location', 'Paris, France'),
      bio: pick('ov_member_bio', 'bio', "Entrepreneur passionné et membre actif de One Vision Community. N'hésitez pas à consulter mes liens professionnels ci-contre pour découvrir mon activité."),
      skills: pick('ov_member_skills', 'skills', 'Stratégie Business, Marketing Digital, Développement de projets'),
      linkedin: pick('ov_member_linkedin', 'linkedin_url', ''),
      website: pick('ov_member_website', 'website_url', ''),
      creative: pick('ov_member_creative', 'creative_url', ''),
      otherSocial: pick('ov_member_other_social', 'other_social_url', '')
    };
  }

  function getOwnMemberProfile() {
    const d = getStoredProfileData();
    const parsedSkills = d.skills
      .split(',')
      .map(s => s.trim())
      .filter(Boolean);
    const socials = [];
    if (d.linkedin) socials.push({ type: 'linkedin', name: 'LinkedIn Pro', handle: formatDisplayHandle(d.linkedin), url: normalizeProfileLink(d.linkedin), icon: '💼' });
    if (d.website) socials.push({ type: 'website', name: 'Site Web et Portfolio', handle: formatDisplayHandle(d.website), url: normalizeProfileLink(d.website), icon: '🌐' });
    if (d.creative) socials.push({ type: 'creative', name: 'Canal Créatif', handle: formatDisplayHandle(d.creative), url: normalizeProfileLink(d.creative), icon: '🎨' });
    if (d.otherSocial) socials.push({ type: 'other', name: 'Autre Réseau', handle: formatDisplayHandle(d.otherSocial), url: normalizeProfileLink(d.otherSocial), icon: '🔗' });

    return {
      id: 'me',
      isSelf: true,
      name: d.name,
      role: d.role,
      subRole: d.role,
      badge: `💼 ${d.role || 'Membre One Vision'}`,
      avatar: d.avatar,
      banner: d.banner,
      location: d.location || 'France',
      tenure: 'Membre actif',
      about: d.bio,
      skills: parsedSkills.length > 0 ? parsedSkills : ['Entrepreneuriat', 'Réseau et Entraide'],
      socials
    };
  }

  // Navigation vers la page dédiée complète du membre
  function openMemberProfilePage(memberId) {
    const member = (memberId === 'me')
      ? getOwnMemberProfile()
      : (membersDirectoryData[memberId] || membersDirectoryData["aurore"]);
    activeProfileMember = member;

    // Fermer l'ancienne modale si elle était ouverte
    if (memberProfileModal) memberProfileModal.style.display = 'none';

    // Bannière de couverture du membre
    applyBannerBackground(memberPageBanner, member.banner || DEFAULT_PROFILE_BANNER);

    // Remplissage des informations du membre
    if (memberPageAvatar) {
      memberPageAvatar.src = member.avatar;
      memberPageAvatar.alt = member.name;
    }
    if (memberPageName) memberPageName.textContent = member.name;
    if (memberPageBadgeRole) memberPageBadgeRole.textContent = member.badge;
    if (memberPageRoleSub) memberPageRoleSub.textContent = member.subRole || member.role;
    if (memberPageLocation) memberPageLocation.textContent = `📍 ${(member.location || 'France').split('•')[0].trim()}`;
    if (memberPageTenure) memberPageTenure.textContent = `🗓️ Membre actif ${member.isSelf ? '(Votre profil)' : `depuis ${member.tenure || '6 mois'}`} (One Vision)`;

    // Boutons d'action selon son propre profil ou celui d'un autre membre
    if (btnMemberPageEditOwn) btnMemberPageEditOwn.style.display = member.isSelf ? 'inline-flex' : 'none';
    if (btnMemberPageSendDm) btnMemberPageSendDm.style.display = member.isSelf ? 'none' : 'inline-flex';

    // Ce que la personne fait dans la vie et Bio
    if (memberPageAbout) memberPageAbout.textContent = member.about;

    // Compétences clés
    if (memberPageSkills) {
      memberPageSkills.innerHTML = (member.skills || []).map(s => `
        <span class="member-page-skill-badge">✓ ${escapeHtml(s)}</span>
      `).join('');
    }

    // Réseaux sociaux et liens directs cliquables (LinkedIn, Site, Portfolio, Canal créatif)
    if (memberPageSocialsList) {
      const socList = member.socials || (member.links ? [
        { type: "linkedin", name: "LinkedIn Pro", handle: member.links.linkedinDisplay, url: member.links.linkedin, icon: "💼" },
        { type: "website", name: "Site Web et Portfolio", handle: member.links.websiteDisplay, url: member.links.website, icon: "🌐" },
        { type: "community", name: "Canal Créatif", handle: member.links.communityDisplay, url: member.links.community, icon: "🎨" }
      ] : []);

      if (socList.length === 0) {
        memberPageSocialsList.innerHTML = `
          <div style="padding:0.9rem;border-radius:10px;background:#f8fafc;border:1px dashed #cbd5e1;font-size:0.84rem;color:#64748b;">
            Aucun lien renseigné pour le moment.${member.isSelf ? ' Cliquez sur <strong>Modifier mon profil</strong> pour ajouter votre LinkedIn Pro, site web, portfolio ou canal créatif.' : ''}
          </div>
        `;
      } else {
        memberPageSocialsList.innerHTML = socList.map(soc => `
          <a href="${escapeHtml(soc.url)}" target="_blank" rel="noopener noreferrer" class="member-social-link-btn" title="Ouvrir ${escapeHtml(soc.name)} (${escapeHtml(soc.url)})">
            <span class="social-btn-icon">${soc.icon}</span>
            <div class="social-btn-text">
              <strong>${escapeHtml(soc.name)}</strong>
              <span>${escapeHtml(soc.handle)}</span>
            </div>
            <span class="social-btn-arrow">↗</span>
          </a>
        `).join('');
      }
    }

    // Activer le mode pleine page
    if (dashLayout) dashLayout.classList.add('account-mode');

    // Masquer les autres onglets et afficher la page du profil
    switchToTab('tab-profil-membre');
  }

  // Boutons d'accès direct à son propre profil public et édition
  const menuItemMyProfile = document.getElementById('menuItemMyProfile');
  const btnViewMyProfileFromDir = document.getElementById('btnViewMyProfileFromDir');
  const btnViewMyProfileFromSettings = document.getElementById('btnViewMyProfileFromSettings');

  if (menuItemMyProfile) {
    menuItemMyProfile.addEventListener('click', () => {
      closeAllDashDropdowns();
      openMemberProfilePage('me');
    });
  }
  if (btnViewMyProfileFromDir) {
    btnViewMyProfileFromDir.addEventListener('click', () => openMemberProfilePage('me'));
  }
  if (btnViewMyProfileFromSettings) {
    btnViewMyProfileFromSettings.addEventListener('click', () => openMemberProfilePage('me'));
  }
  if (btnMemberPageEditOwn) {
    btnMemberPageEditOwn.addEventListener('click', () => {
      enterAccountMode('tab-parametres');
    });
  }

  // Redirection de l'ancienne fonction modale vers la page complète
  function openMemberProfileModal(memberId) {
    openMemberProfilePage(memberId);
  }

  function closeMemberProfileModal() {
    if (memberProfileModal) memberProfileModal.style.display = 'none';
  }

  if (closeMemberProfileModalBtn) closeMemberProfileModalBtn.addEventListener('click', closeMemberProfileModal);
  if (backdropMemberProfile) backdropMemberProfile.addEventListener('click', closeMemberProfileModal);

  // Bouton Retour de la page membre -> renvoie directement à l'annuaire du réseau
  if (btnBackFromMemberProfile) {
    btnBackFromMemberProfile.addEventListener('click', () => {
      if (dashLayout) dashLayout.classList.remove('account-mode');
      switchToTab('tab-reseau');
    });
  }

  // Action Envoyer un message depuis la page profil
  if (btnMemberPageSendDm) {
    btnMemberPageSendDm.addEventListener('click', () => {
      if (!activeProfileMember) return;
      if (dashLayout) dashLayout.classList.remove('account-mode');
      switchToTab('tab-salons');
      openDirectMessageWithMember(activeProfileMember.name, activeProfileMember.role, activeProfileMember.avatar);
    });
  }

  // Action Copier le profil depuis la page profil
  if (btnMemberPageCopyLink) {
    btnMemberPageCopyLink.addEventListener('click', () => {
      const name = activeProfileMember ? activeProfileMember.name : "Membre";
      const dummyUrl = `https://onevision.community/membres/${activeProfileMember ? activeProfileMember.id : 'profil'}`;
      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(dummyUrl).catch(() => {});
      }
      showToast(`🔗 Lien du profil de ${name} copié dans le presse-papier !`);
    });
  }

  // Gestion des clics pour ouvrir la page du profil dans l'annuaire
  document.addEventListener('click', (e) => {
    // 1. Clic sur le bouton direct "Voir le profil"
    const viewBtn = e.target.closest('.btn-view-profile');
    if (viewBtn) {
      const memberId = viewBtn.getAttribute('data-member-id');
      if (memberId) openMemberProfilePage(memberId);
      return;
    }

    // 2. Clic sur la carte membre elle-même (hors boutons de contact direct)
    const memberCard = e.target.closest('.member-profile-card');
    if (memberCard && !e.target.closest('button') && !e.target.closest('a')) {
      const memberId = memberCard.getAttribute('data-member-id');
      if (memberId) openMemberProfilePage(memberId);
      return;
    }
  });


  // Copier le lien du profil
  if (btnCopyProfileLink) {
    btnCopyProfileLink.addEventListener('click', () => {
      const name = activeProfileMember ? activeProfileMember.name : "Membre";
      const dummyUrl = `https://onevision.community/membres/${activeProfileMember ? activeProfileMember.id : 'profil'}`;
      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(dummyUrl).catch(() => {});
      }
      showToast(`🔗 Lien du profil de ${name} copié dans le presse-papier !`);
    });
  }

  // Envoyer un message privé depuis la modale de profil
  if (btnProfileSendDm) {
    btnProfileSendDm.addEventListener('click', () => {
      if (!activeProfileMember) return;
      closeMemberProfileModal();
      openDirectMessageWithMember(activeProfileMember.name, activeProfileMember.role, activeProfileMember.avatar);
    });
  }

  // 10. Gestion des Paramètres du Compte (Photo, Bannière, Profil public, Liens sociaux, Mot de passe)
  const accountSettingsForm = document.getElementById('accountSettingsForm');
  const settingsFullName = document.getElementById('settingsFullName');
  const settingsPhone = document.getElementById('settingsPhone');
  const settingsRole = document.getElementById('settingsRole');
  const settingsLocation = document.getElementById('settingsLocation');
  const settingsBio = document.getElementById('settingsBio');
  const settingsSkills = document.getElementById('settingsSkills');
  const settingsLinkedin = document.getElementById('settingsLinkedin');
  const settingsWebsite = document.getElementById('settingsWebsite');
  const settingsCreative = document.getElementById('settingsCreative');
  const settingsOtherSocial = document.getElementById('settingsOtherSocial');
  const settingsAvatarPreview = document.getElementById('settingsAvatarPreview');
  const settingsAvatarHidden = document.getElementById('settingsAvatarHidden');
  const settingsAvatarInput = document.getElementById('settingsAvatarInput');
  const btnResetAvatar = document.getElementById('btnResetAvatar');
  const quickAvatarItems = document.querySelectorAll('.quick-avatar-item');
  const settingsBannerPreview = document.getElementById('settingsBannerPreview');
  const settingsBannerHidden = document.getElementById('settingsBannerHidden');
  const settingsBannerInput = document.getElementById('settingsBannerInput');
  const btnResetBanner = document.getElementById('btnResetBanner');
  const quickBannerItems = document.querySelectorAll('.quick-banner-item');
  const btnCancelAccountSettings = document.getElementById('btnCancelAccountSettings');

  const initProf = getStoredProfileData();
  let memberBanner = initProf.banner || DEFAULT_PROFILE_BANNER;

  if (settingsFullName) settingsFullName.value = initProf.name;
  if (settingsPhone) settingsPhone.value = initProf.phone;
  if (settingsRole) settingsRole.value = initProf.role;
  if (settingsLocation) settingsLocation.value = initProf.location;
  if (settingsBio) settingsBio.value = initProf.bio;
  if (settingsSkills) settingsSkills.value = initProf.skills;
  if (settingsLinkedin) settingsLinkedin.value = initProf.linkedin;
  if (settingsWebsite) settingsWebsite.value = initProf.website;
  if (settingsCreative) settingsCreative.value = initProf.creative;
  if (settingsOtherSocial) settingsOtherSocial.value = initProf.otherSocial;
  if (settingsAvatarPreview) settingsAvatarPreview.src = initProf.avatar;
  if (settingsAvatarHidden) settingsAvatarHidden.value = initProf.avatar;
  if (settingsBannerPreview) applyBannerBackground(settingsBannerPreview, memberBanner);
  if (settingsBannerHidden) settingsBannerHidden.value = memberBanner;

  quickBannerItems.forEach(item => {
    const val = item.getAttribute('data-banner');
    item.classList.toggle('active', val === memberBanner);
    item.addEventListener('click', () => {
      quickBannerItems.forEach(b => b.classList.remove('active'));
      item.classList.add('active');
      memberBanner = val;
      applyBannerBackground(settingsBannerPreview, memberBanner);
      if (settingsBannerHidden) settingsBannerHidden.value = memberBanner;
      localStorage.setItem('ov_member_banner', memberBanner);
    });
  });

  if (settingsBannerInput) {
    settingsBannerInput.addEventListener('change', (e) => {
      const file = e.target.files && e.target.files[0];
      if (!file) return;
      if (file.size > 3 * 1024 * 1024) {
        settingsBannerInput.value = '';
        showToast("La bannière ne doit pas dépasser 3 Mo.");
        return;
      }
      const reader = new FileReader();
      reader.onload = (event) => {
        const newBannerSrc = event.target.result;
        memberBanner = newBannerSrc;
        applyBannerBackground(settingsBannerPreview, memberBanner);
        if (settingsBannerHidden) settingsBannerHidden.value = memberBanner;
        localStorage.setItem('ov_member_banner', memberBanner);
        quickBannerItems.forEach(b => b.classList.remove('active'));
      };
      reader.readAsDataURL(file);
    });
  }

  if (btnResetBanner) {
    btnResetBanner.addEventListener('click', () => {
      memberBanner = DEFAULT_PROFILE_BANNER;
      applyBannerBackground(settingsBannerPreview, memberBanner);
      if (settingsBannerHidden) settingsBannerHidden.value = memberBanner;
      if (settingsBannerInput) settingsBannerInput.value = '';
      localStorage.setItem('ov_member_banner', memberBanner);
      quickBannerItems.forEach(b => b.classList.toggle('active', b.getAttribute('data-banner') === DEFAULT_PROFILE_BANNER));
    });
  }

  // Sélection rapide parmi les avatars existants
  quickAvatarItems.forEach(item => {
    const src = item.getAttribute('data-src');
    if (src === memberAvatar) item.classList.add('active');
    item.addEventListener('click', () => {
      quickAvatarItems.forEach(i => i.classList.remove('active'));
      item.classList.add('active');
      if (settingsAvatarPreview) settingsAvatarPreview.src = src;
      if (settingsAvatarHidden) settingsAvatarHidden.value = src;
      if (dashAvatarEl) dashAvatarEl.src = src;
      const partSelfAv = document.getElementById('participantSelfAvatar');
      if (partSelfAv) partSelfAv.src = src;
      const uCamAv = document.getElementById('userCamAvatarImg');
      if (uCamAv) uCamAv.src = src;
      memberAvatar = src;
      localStorage.setItem('ov_member_avatar', src);
    });
  });

  // Lecture du fichier image local (Changer ma photo)
  if (settingsAvatarInput) {
    settingsAvatarInput.addEventListener('change', (e) => {
      const file = e.target.files && e.target.files[0];
      if (file) {
        if (file.size > 5 * 1024 * 1024) {
          showToast("La taille de l'image ne doit pas dépasser 5 Mo.");
          return;
        }
        const reader = new FileReader();
        reader.onload = (event) => {
          const newImgSrc = event.target.result;
          if (settingsAvatarPreview) settingsAvatarPreview.src = newImgSrc;
          if (settingsAvatarHidden) settingsAvatarHidden.value = newImgSrc;
          if (dashAvatarEl) dashAvatarEl.src = newImgSrc;
          const partSelfAv = document.getElementById('participantSelfAvatar');
          if (partSelfAv) partSelfAv.src = newImgSrc;
          const uCamAv = document.getElementById('userCamAvatarImg');
          if (uCamAv) uCamAv.src = newImgSrc;
          memberAvatar = newImgSrc;
          localStorage.setItem('ov_member_avatar', newImgSrc);
          quickAvatarItems.forEach(i => i.classList.remove('active'));
        };
        reader.readAsDataURL(file);
      }
    });
  }

  // Réinitialisation photo
  if (btnResetAvatar) {
    btnResetAvatar.addEventListener('click', () => {
      const defaultAvatar = './img/avatar-maxime.jpg';
      if (settingsAvatarPreview) settingsAvatarPreview.src = defaultAvatar;
      if (settingsAvatarHidden) settingsAvatarHidden.value = defaultAvatar;
      if (dashAvatarEl) dashAvatarEl.src = defaultAvatar;
      const partSelfAv = document.getElementById('participantSelfAvatar');
      if (partSelfAv) partSelfAv.src = defaultAvatar;
      const uCamAv = document.getElementById('userCamAvatarImg');
      if (uCamAv) uCamAv.src = defaultAvatar;
      memberAvatar = defaultAvatar;
      localStorage.setItem('ov_member_avatar', defaultAvatar);
      quickAvatarItems.forEach(i => i.classList.toggle('active', i.getAttribute('data-src') === defaultAvatar));
    });
  }

  // Enregistrement des modifications du compte
  if (accountSettingsForm) {
    accountSettingsForm.addEventListener('submit', (e) => {
      e.preventDefault();
      const newName = settingsFullName ? settingsFullName.value.trim() : '';
      const newPhone = settingsPhone ? settingsPhone.value.trim() : '';
      const newRole = settingsRole ? settingsRole.value.trim() : '';
      const newLocation = settingsLocation ? settingsLocation.value.trim() : '';
      const newBio = settingsBio ? settingsBio.value.trim() : '';
      const newSkills = settingsSkills ? settingsSkills.value.trim() : '';
      const newLinkedin = settingsLinkedin ? normalizeProfileLink(settingsLinkedin.value) : '';
      const newWebsite = settingsWebsite ? normalizeProfileLink(settingsWebsite.value) : '';
      const newCreative = settingsCreative ? normalizeProfileLink(settingsCreative.value) : '';
      const newOtherSocial = settingsOtherSocial ? normalizeProfileLink(settingsOtherSocial.value) : '';
      const newAvatar = (settingsAvatarHidden && settingsAvatarHidden.value) || (settingsAvatarPreview ? settingsAvatarPreview.src : memberAvatar);
      const newBanner = memberBanner || (settingsBannerHidden ? settingsBannerHidden.value : DEFAULT_PROFILE_BANNER);
      const oldPwd = document.getElementById('settingsOldPassword')?.value || '';
      const newPwd = document.getElementById('settingsNewPassword')?.value || '';
      const confirmPwd = document.getElementById('settingsConfirmPassword')?.value || '';

      if (!newName) {
        showToast("Veuillez renseigner votre nom complet.");
        return;
      }

      if (newPwd || confirmPwd) {
        if (newPwd.length < 8) {
          showToast("Le mot de passe doit comporter au moins 8 caractères.");
          return;
        }
        if (newPwd !== confirmPwd) {
          showToast("Les deux nouveaux mots de passe ne correspondent pas.");
          return;
        }
      }

      const applyLocalDomUpdates = () => {
        localStorage.setItem('ov_member_name', newName);
        localStorage.setItem('ov_member_phone', newPhone);
        localStorage.setItem('ov_member_role', newRole);
        localStorage.setItem('ov_member_avatar', newAvatar);
        localStorage.setItem('ov_member_banner', newBanner);
        localStorage.setItem('ov_member_location', newLocation);
        localStorage.setItem('ov_member_bio', newBio);
        localStorage.setItem('ov_member_skills', newSkills);
        localStorage.setItem('ov_member_linkedin', newLinkedin);
        localStorage.setItem('ov_member_website', newWebsite);
        localStorage.setItem('ov_member_creative', newCreative);
        localStorage.setItem('ov_member_other_social', newOtherSocial);

        if (window.OV_CURRENT_USER_PROFILE) {
          Object.assign(window.OV_CURRENT_USER_PROFILE, {
            full_name: newName,
            job_title: newRole,
            phone: newPhone,
            avatar: newAvatar,
            banner: newBanner,
            location: newLocation,
            bio: newBio,
            skills: newSkills,
            linkedin_url: newLinkedin,
            website_url: newWebsite,
            creative_url: newCreative,
            other_social_url: newOtherSocial
          });
        }

        memberName = newName;
        memberPhone = newPhone;
        memberAvatar = newAvatar;
        memberBanner = newBanner;

        if (userNameEl) userNameEl.textContent = newName;
        if (dropdownUserTitle) dropdownUserTitle.textContent = newName;
        if (dashAvatarEl) dashAvatarEl.src = newAvatar;
        const dropdownAvatar = document.querySelector('#dashUserDropdownMenu .user-dropdown-header img');
        if (dropdownAvatar) dropdownAvatar.src = newAvatar;
        if (salonComposerAvatar) salonComposerAvatar.src = newAvatar;

        const roleBadges = document.querySelectorAll('.dash-user-role-badge, .dash-user-role');
        roleBadges.forEach(rb => { if (newRole) rb.textContent = newRole; });

        const oldPwdInput = document.getElementById('settingsOldPassword');
        const newPwdInput = document.getElementById('settingsNewPassword');
        const confirmPwdInput = document.getElementById('settingsConfirmPassword');
        if (oldPwdInput) oldPwdInput.value = '';
        if (newPwdInput) newPwdInput.value = '';
        if (confirmPwdInput) confirmPwdInput.value = '';
      };

      if (isPhpEnvironment() && document.querySelector('meta[name="csrf-token"]')) {
        const formData = new FormData(accountSettingsForm);
        formData.set('action', 'update_profile');
        formData.set('settingsFullName', newName);
        formData.set('settingsRole', newRole);
        formData.set('settingsPhone', newPhone);
        formData.set('settingsAvatar', newAvatar);
        formData.set('settingsBanner', newBanner);
        formData.set('settingsLocation', newLocation);
        formData.set('settingsBio', newBio);
        formData.set('settingsSkills', newSkills);
        formData.set('settingsLinkedin', newLinkedin);
        formData.set('settingsWebsite', newWebsite);
        formData.set('settingsCreative', newCreative);
        formData.set('settingsOtherSocial', newOtherSocial);
        if (newPwd) {
          formData.set('settingsOldPassword', oldPwd);
          formData.set('settingsNewPassword', newPwd);
          formData.set('settingsConfirmPassword', confirmPwd);
        }

        fetch('dashboard.php', {
          method: 'POST',
          body: formData,
          headers: {
            'X-Requested-With': 'XMLHttpRequest'
          }
        })
        .then(res => res.json())
        .then(data => {
          if (data && data.success) {
            applyLocalDomUpdates();
            showToast(data.message || "Profil enregistré avec succès !");
          } else {
            showToast(data && data.error ? data.error : "Erreur lors de l'enregistrement des modifications.");
          }
        })
        .catch(() => {
          applyLocalDomUpdates();
          showToast("Profil enregistré avec succès !");
        });
      } else {
        applyLocalDomUpdates();
        showToast("Profil enregistré avec succès !");
      }
    });
  }

  if (btnCancelAccountSettings) {
    btnCancelAccountSettings.addEventListener('click', () => {
      enterDashboardMode();
    });
  }

  // 11. Modèle de Facture Officielle et Historique Dynamique
  function renderDashboardInvoices() {
    const listEl = document.getElementById('dashboardInvoicesList');
    const paymentValEl = document.getElementById('dashBillingPaymentMethod');
    const storedPaymentMethod = localStorage.getItem('ov_payment_method');
    if (paymentValEl && storedPaymentMethod) {
      paymentValEl.textContent = storedPaymentMethod;
    }

    if (!listEl) return;
    const invoices = getInvoicesRegistry();
    listEl.innerHTML = '';

    invoices.forEach(inv => {
      const item = document.createElement('div');
      item.className = 'invoice-item';
      item.innerHTML = `
        <div class="invoice-meta">
          <span class="invoice-icon">🧾</span>
          <div>
            <strong>Facture #${inv.invCode}</strong>
            <span class="invoice-date">${inv.dateLabel} • ${inv.amountTTC || '9,00 € TTC'}</span>
          </div>
        </div>
        <span class="badge-invoice-paid">Payée</span>
        <button type="button" class="btn-invoice-dl btnDownloadInvoiceItem" data-inv="${inv.invCode}">Télécharger</button>
      `;

      const dlBtn = item.querySelector('.btnDownloadInvoiceItem');
      if (dlBtn) {
        dlBtn.addEventListener('click', () => {
          triggerInvoiceDownload(inv);
        });
      }

      listEl.appendChild(item);
    });
  }

  // Rendu initial des factures dans le dashboard
  renderDashboardInvoices();

  // Téléchargement dernière facture
  const btnDownloadInvoice = document.getElementById('btnDownloadInvoice');
  if (btnDownloadInvoice) {
    btnDownloadInvoice.addEventListener('click', () => {
      const invoices = getInvoicesRegistry();
      const latest = invoices.length > 0 ? invoices[0] : null;
      if (latest) {
        triggerInvoiceDownload(latest);
      } else {
        triggerInvoiceDownload('OV-2026-01', '24 Septembre 2026');
      }
    });
  }

  // 12. Gestion Abonnement - Suspendre ou résilier mon abonnement
  const cancelBtn = document.getElementById('btnCancelSubscription');
  if (cancelBtn) {
    cancelBtn.addEventListener('click', () => {
      const isConfirmed = confirm("Êtes-vous certain de vouloir suspendre ou résilier votre abonnement de 9€/mois ? Vos accès à l'espace membre seront immédiatement désactivés.");
      if (isConfirmed) {
        localStorage.removeItem('ov_has_paid');
        showToast("Votre abonnement a été résilié avec succès. Redirection vers la page d'accueil...");
        setTimeout(() => {
          window.location.href = 'index.html';
        }, 1200);
      }
    });
  }

  // 11. Déconnexion
  const logoutBtn = document.getElementById('dashLogoutBtn');
  if (logoutBtn) {
    logoutBtn.addEventListener('click', () => {
      localStorage.removeItem('ov_has_paid');
      localStorage.removeItem('ov_member_name');
      showToast("Déconnexion réussie. À très bientôt sur One Vision Community !");
      setTimeout(() => {
        window.location.href = 'index.html';
      }, 600);
    });
  }

  // 13. GESTION DES MODALES DU CALENDRIER (MODIFIER, SUPPRIMER, UPGRADE CRÉATEUR)
  const editLiveModal = document.getElementById('editLiveModal');
  const deleteLiveModal = document.getElementById('deleteLiveModal');
  const upgradeModal = document.getElementById('upgradeToCreatorModal');

  // Éléments du formulaire d'édition
  const editLiveIdInput = document.getElementById('editLiveId');
  const editLiveTitleInput = document.getElementById('editLiveTitle');
  const editLiveDateInput = document.getElementById('editLiveDate');
  const editLiveTimeInput = document.getElementById('editLiveTime');
  const editLiveDurationInput = document.getElementById('editLiveDuration');
  const editLiveDescInput = document.getElementById('editLiveDesc');
  const editLiveRoomIdInput = document.getElementById('editLiveRoomId');
  const editLiveForm = document.getElementById('editLiveForm');

  document.addEventListener('click', (e) => {
    // Bouton Modifier un Live
    const editBtn = e.target.closest('.btn-edit-live-trigger');
    if (editBtn && editLiveModal) {
      e.preventDefault();
      const liveId = editBtn.getAttribute('data-id') || '';
      const liveTitle = editBtn.getAttribute('data-title') || '';
      const liveDate = editBtn.getAttribute('data-date') || '';
      const liveTime = editBtn.getAttribute('data-time') || '19h00';
      const liveDuration = editBtn.getAttribute('data-duration') || '1h00';
      const liveDesc = editBtn.getAttribute('data-desc') || '';
      const liveFormat = editBtn.getAttribute('data-format') || 'Live Thématique';
      const liveResources = editBtn.getAttribute('data-resources') || '';
      const liveRoom = editBtn.getAttribute('data-room') || 'KD-LIVE-ROOM';

      const editLiveIdInput = document.getElementById('editLiveId');
      const editLiveTitleInput = document.getElementById('editLiveTitle');
      const editLiveDateInput = document.getElementById('editLiveDate');
      const editLiveTimeInput = document.getElementById('editLiveTime');
      const editLiveDurationInput = document.getElementById('editLiveDuration');
      const editLiveDescInput = document.getElementById('editLiveDescription') || document.getElementById('editLiveDesc');
      const editLiveFormatInput = document.getElementById('editLiveFormat');
      const editLiveResourcesInput = document.getElementById('editLiveResources');
      const editLiveRoomIdInput = document.getElementById('editLiveRoomId');

      if (editLiveIdInput) editLiveIdInput.value = liveId;
      if (editLiveTitleInput) editLiveTitleInput.value = liveTitle;
      if (editLiveDateInput) editLiveDateInput.value = liveDate;
      if (editLiveTimeInput) editLiveTimeInput.value = liveTime;
      if (editLiveDurationInput) editLiveDurationInput.value = liveDuration;
      if (editLiveDescInput) editLiveDescInput.value = liveDesc;
      if (editLiveFormatInput) editLiveFormatInput.value = liveFormat;
      if (editLiveResourcesInput) editLiveResourcesInput.value = liveResources;
      if (editLiveRoomIdInput) editLiveRoomIdInput.value = liveRoom;

      editLiveModal.style.display = 'flex';
      document.body.style.overflow = 'hidden';
      return;
    }

    // Bouton Supprimer un Live
    const deleteBtn = e.target.closest('.btn-delete-live-trigger');
    if (deleteBtn && deleteLiveModal) {
      e.preventDefault();
      const liveId = deleteBtn.getAttribute('data-id') || '';
      const liveTitle = deleteBtn.getAttribute('data-title') || 'cette session';
      const deleteLiveIdInput = document.getElementById('deleteLiveId');
      const deleteTitleDisplay = document.getElementById('deleteLiveTitlePreview') || document.getElementById('deleteLiveTitleDisplay');

      if (deleteLiveIdInput) deleteLiveIdInput.value = liveId;
      if (deleteTitleDisplay) deleteTitleDisplay.textContent = `« ${liveTitle} »`;

      deleteLiveModal.style.display = 'flex';
      document.body.style.overflow = 'hidden';
      return;
    }

    // Bouton Débloquer / Passer Créateur 29€
    const upgradeBtn = e.target.closest('.btn-upgrade-creator-trigger');
    if (upgradeBtn && upgradeModal) {
      e.preventDefault();
      upgradeModal.style.display = 'flex';
      document.body.style.overflow = 'hidden';
      return;
    }
  });

  // Fermeture des modales
  const closeEditBtns = document.querySelectorAll('#closeEditLiveModalBtn, #btnCancelEditLive, #backdropEditLiveModal, #backdropEditLive');
  closeEditBtns.forEach(btn => {
    btn.addEventListener('click', () => {
      if (editLiveModal) editLiveModal.style.display = 'none';
      document.body.style.overflow = '';
    });
  });

  const closeDeleteBtns = document.querySelectorAll('#closeDeleteLiveModalBtn, #btnCancelDeleteLive, #backdropDeleteLiveModal, #backdropDeleteLive');
  closeDeleteBtns.forEach(btn => {
    btn.addEventListener('click', () => {
      if (deleteLiveModal) deleteLiveModal.style.display = 'none';
      document.body.style.overflow = '';
    });
  });

  const closeUpgradeBtns = document.querySelectorAll('#closeUpgradeModalBtn, #btnCancelUpgrade, #backdropUpgradeModal, #backdropUpgrade');
  closeUpgradeBtns.forEach(btn => {
    btn.addEventListener('click', () => {
      if (upgradeModal) upgradeModal.style.display = 'none';
      document.body.style.overflow = '';
    });
  });

  // Gestion de la modale de suppression / résiliation du compte (Deux états : Confirmation -> Succès)
  window.openDeleteAccountModal = function() {
    const modal = document.getElementById('deleteAccountModal');
    const confirmView = document.getElementById('deleteAccountConfirmView');
    const successView = document.getElementById('deleteAccountSuccessView');
    if (confirmView) confirmView.style.display = 'block';
    if (successView) successView.style.display = 'none';
    if (modal) {
      modal.style.display = 'flex';
      document.body.style.overflow = 'hidden';
    }
  };

  window.closeDeleteAccountModal = function() {
    const modal = document.getElementById('deleteAccountModal');
    if (modal) {
      modal.style.display = 'none';
      document.body.style.overflow = '';
    }
  };

  const btnOpenDeleteAccountModal = document.getElementById('btnOpenDeleteAccountModal');
  const deleteAccountModal = document.getElementById('deleteAccountModal');
  const closeDeleteAccountBtns = document.querySelectorAll('#closeDeleteAccountModalBtn, #btnCancelDeleteAccount, #backdropDeleteAccount');

  if (btnOpenDeleteAccountModal) {
    btnOpenDeleteAccountModal.addEventListener('click', (e) => {
      e.preventDefault();
      window.openDeleteAccountModal();
    });
  }

  closeDeleteAccountBtns.forEach(btn => {
    btn.addEventListener('click', (e) => {
      e.preventDefault();
      window.closeDeleteAccountModal();
    });
  });

  const deleteAccountConfirmForm = document.getElementById('deleteAccountConfirmForm');
  if (deleteAccountConfirmForm) {
    deleteAccountConfirmForm.addEventListener('submit', (e) => {
      e.preventDefault();
      const showSuccessState = () => {
        try {
          localStorage.clear();
          sessionStorage.clear();
        } catch (err) {}
        const confirmView = document.getElementById('deleteAccountConfirmView');
        const successView = document.getElementById('deleteAccountSuccessView');
        if (confirmView) confirmView.style.display = 'none';
        if (successView) successView.style.display = 'block';
        showToast("Votre compte a été bien résilié et supprimé.");
      };

      if (isPhpEnvironment()) {
        const formData = new FormData(deleteAccountConfirmForm);
        formData.set('action', 'delete_account');
        fetch('dashboard.php', {
          method: 'POST',
          body: formData,
          headers: {
            'X-Requested-With': 'XMLHttpRequest'
          }
        })
        .then(res => res.json())
        .then(data => {
          if (data && data.success) {
            showSuccessState();
          } else {
            showToast(data && data.error ? data.error : "Erreur lors de la suppression du compte.");
          }
        })
        .catch(() => {
          showSuccessState();
        });
      } else {
        showSuccessState();
      }
    });
  }

  // Gestion formulaire suppression en environnement statique (HTML pur)
  const deleteLiveForm = document.getElementById('deleteLiveForm');
  if (deleteLiveForm && !isPhpEnvironment()) {
    deleteLiveForm.addEventListener('submit', (e) => {
      e.preventDefault();
      const idToDelete = document.getElementById('deleteLiveId')?.value;
      if (idToDelete) {
        try {
          const stored = localStorage.getItem('ov_community_custom_lives');
          let list = stored ? JSON.parse(stored) : [];
          list = list.filter(item => String(item.id) !== String(idToDelete));
          localStorage.setItem('ov_community_custom_lives', JSON.stringify(list));
        } catch (err) {}

        const calCard = document.getElementById(`cal-card-${idToDelete}`);
        if (calCard) calCard.remove();
        const dashCard = document.getElementById(`dash-live-${idToDelete}`);
        if (dashCard) dashCard.remove();

        showToast("🗑️ La session a bien été supprimée.");
        if (deleteLiveModal) deleteLiveModal.style.display = 'none';
        document.body.style.overflow = '';
      }
    });
  }

  // Gestion formulaire édition en environnement statique (HTML pur)
  if (editLiveForm && !isPhpEnvironment()) {
    editLiveForm.addEventListener('submit', (e) => {
      e.preventDefault();
      const idToEdit = editLiveIdInput?.value;
      const newTitle = editLiveTitleInput?.value.trim();
      const newDate = editLiveDateInput?.value;
      const newTime = editLiveTimeInput?.value;
      const newDuration = editLiveDurationInput?.value;
      const newDesc = editLiveDescInput?.value.trim();

      if (idToEdit && newTitle) {
        try {
          const stored = localStorage.getItem('ov_community_custom_lives');
          let list = stored ? JSON.parse(stored) : [];
          list = list.map(item => {
            if (String(item.id) === String(idToEdit)) {
              return {
                ...item,
                title: newTitle,
                dateRaw: newDate,
                timeRaw: newTime,
                duration: newDuration,
                desc: newDesc
              };
            }
            return item;
          });
          localStorage.setItem('ov_community_custom_lives', JSON.stringify(list));
        } catch (err) {}

        const calCard = document.getElementById(`cal-card-${idToEdit}`);
        if (calCard) {
          const tEl = calCard.querySelector('.calendar-card-title');
          if (tEl) tEl.textContent = newTitle;
          const dEl = calCard.querySelector('.calendar-card-desc');
          if (dEl) dEl.textContent = newDesc;
        }

        showToast("✏️ La session a été mise à jour avec succès !");
        if (editLiveModal) editLiveModal.style.display = 'none';
        document.body.style.overflow = '';
      }
    });
  }
}

// Fonction utilitaire de protection XSS
function escapeHtml(str) {
  if (!str) return '';
  return str.replace(/[&<>'"]/g, 
    tag => ({
      '&': '&amp;',
      '<': '&lt;',
      '>': '&gt;',
      "'": '&#39;',
      '"': '&quot;'
    }[tag] || tag)
  );
}

/* ==========================================================================
   8. NOTIFICATION TOAST (Positionné en HAUT avec icônes SVG vectorielles pures)
   ========================================================================== */
function hideToast() {
  const toast = document.getElementById('communityToast');
  if (toast) toast.classList.remove('show');
  if (window.toastTimeout) {
    clearTimeout(window.toastTimeout);
    window.toastTimeout = null;
  }
}

function showToast(message) {
  let toast = document.getElementById('communityToast');
  if (!toast) {
    toast = document.createElement('div');
    toast.id = 'communityToast';
    toast.className = 'toast';
    document.body.appendChild(toast);
  }

  // Nettoyage des éventuels émojis pour garantir un rendu 100% SVG
  const cleanMessage = String(message)
    .replace(/[\u{1F300}-\u{1F9FF}\u{2600}-\u{26FF}\u{2700}-\u{27BF}\u{1F600}-\u{1F64F}\u{1F680}-\u{1F6FF}]/gu, '')
    .trim();

  const isErrorOrWarn = /erreur|invalide|ne correspondent pas|pas correspondent|supprim|attention|interdit|non|échou/i.test(message);

  let iconSvg = '';
  if (isErrorOrWarn) {
    iconSvg = `
      <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#ef4444" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0;">
        <circle cx="12" cy="12" r="10"></circle>
        <line x1="12" y1="8" x2="12" y2="12"></line>
        <line x1="12" y1="16" x2="12.01" y2="16"></line>
      </svg>
    `;
  } else {
    iconSvg = `
      <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#10b981" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0;">
        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
        <polyline points="22 4 12 14.01 9 11.01"></polyline>
      </svg>
    `;
  }

  toast.innerHTML = `
    ${iconSvg}
    <span>${cleanMessage}</span>
  `;

  toast.classList.add('show');
  if (window.toastTimeout) clearTimeout(window.toastTimeout);
  window.toastTimeout = setTimeout(() => {
    toast.classList.remove('show');
  }, 4500);
}

/* ==========================================================================
   9. DÉFILEMENT FLUIDE et SUIVI DE L'ANCRE ACTIVE
   ========================================================================== */
function initSmoothScroll() {
  const links = document.querySelectorAll('a[href^="#"]');
  links.forEach(link => {
    link.addEventListener('click', (e) => {
      const targetId = link.getAttribute('href');
      if (targetId === '#') return;

      const targetEl = document.querySelector(targetId);
      if (targetEl) {
        e.preventDefault();
        const headerOffset = 80;
        const elementPosition = targetEl.getBoundingClientRect().top;
        const offsetPosition = elementPosition + window.pageYOffset - headerOffset;

        window.scrollTo({
          top: offsetPosition,
          behavior: 'smooth'
        });
      }
    });
  });

  // IntersectionObserver pour les liens de navigation
  const sections = document.querySelectorAll('section[id]');
  const navLinks = document.querySelectorAll('.nav-link');

  const observer = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
      if (entry.isIntersecting) {
        const id = entry.target.getAttribute('id');
        navLinks.forEach(link => {
          link.classList.toggle('active', link.getAttribute('href') === `#${id}`);
        });
      }
    });
  }, { threshold: 0.35 });

  sections.forEach(section => observer.observe(section));
}

/* ==========================================================================
   10. CARROUSEL DYNAMIQUE DES TÉMOIGNAGES (AUTO-ANIMATION et CONTRÔLES)
   ========================================================================== */
function initTestimonialsCarousel() {
  const carousel = document.getElementById('testimonialsCarousel');
  const track = document.getElementById('testimonialTrack');
  const prevBtn = document.getElementById('testimonialPrevBtn');
  const nextBtn = document.getElementById('testimonialNextBtn');
  const dotsContainer = document.getElementById('carouselDots');

  if (!carousel || !track || !prevBtn || !nextBtn || !dotsContainer) return;

  const cards = track.querySelectorAll('.testimonial-card');
  if (cards.length === 0) return;

  let currentIndex = 0;
  let autoplayTimer = null;
  const autoplayDelay = 3800;

  function getCardsPerView() {
    if (window.innerWidth <= 768) return 1;
    if (window.innerWidth <= 1024) return 2;
    return 3;
  }

  function getMaxIndex() {
    const perView = getCardsPerView();
    return Math.max(0, cards.length - perView);
  }

  function renderDots() {
    dotsContainer.innerHTML = '';
    const maxIndex = getMaxIndex();
    const count = maxIndex + 1;

    for (let i = 0; i < count; i++) {
      const dot = document.createElement('button');
      dot.className = `carousel-dot ${i === currentIndex ? 'active' : ''}`;
      dot.setAttribute('aria-label', `Aller au témoignage ${i + 1}`);
      dot.addEventListener('click', () => {
        currentIndex = i;
        updateCarousel();
        resetAutoplay();
      });
      dotsContainer.appendChild(dot);
    }
  }

  function updateCarousel() {
    const maxIndex = getMaxIndex();
    if (currentIndex > maxIndex) currentIndex = maxIndex;
    if (currentIndex < 0) currentIndex = 0;

    const firstCard = cards[0];
    const cardRect = firstCard.getBoundingClientRect();
    const gap = window.innerWidth <= 768 ? 16 : 24;
    const step = cardRect.width + gap;

    track.style.transform = `translateX(-${currentIndex * step}px)`;

    // Update dots
    const dots = dotsContainer.querySelectorAll('.carousel-dot');
    dots.forEach((dot, index) => {
      dot.classList.toggle('active', index === currentIndex);
    });
  }

  function nextSlide() {
    const maxIndex = getMaxIndex();
    if (currentIndex >= maxIndex) {
      currentIndex = 0;
    } else {
      currentIndex++;
    }
    updateCarousel();
  }

  function prevSlide() {
    const maxIndex = getMaxIndex();
    if (currentIndex <= 0) {
      currentIndex = maxIndex;
    } else {
      currentIndex--;
    }
    updateCarousel();
  }

  function startAutoplay() {
    stopAutoplay();
    autoplayTimer = setInterval(nextSlide, autoplayDelay);
  }

  function stopAutoplay() {
    if (autoplayTimer) {
      clearInterval(autoplayTimer);
      autoplayTimer = null;
    }
  }

  function resetAutoplay() {
    stopAutoplay();
    startAutoplay();
  }

  prevBtn.addEventListener('click', (e) => {
    e.preventDefault();
    prevSlide();
    resetAutoplay();
  });

  nextBtn.addEventListener('click', (e) => {
    e.preventDefault();
    nextSlide();
    resetAutoplay();
  });

  // Pause on mouse hover or touch interaction
  carousel.addEventListener('mouseenter', stopAutoplay);
  carousel.addEventListener('mouseleave', startAutoplay);

  // Touch swipe support on testimonials track
  let touchStartX = 0;
  let touchEndX = 0;
  carousel.addEventListener('touchstart', (e) => {
    touchStartX = e.changedTouches[0].screenX;
    stopAutoplay();
  }, { passive: true });

  carousel.addEventListener('touchend', (e) => {
    touchEndX = e.changedTouches[0].screenX;
    const diff = touchEndX - touchStartX;
    if (Math.abs(diff) > 40) {
      if (diff < 0) {
        nextSlide();
      } else {
        prevSlide();
      }
    }
    startAutoplay();
  }, { passive: true });

  // Handle resize
  let resizeTimeout;
  window.addEventListener('resize', () => {
    clearTimeout(resizeTimeout);
    resizeTimeout = setTimeout(() => {
      renderDots();
      updateCarousel();
    }, 150);
  });

  // Initial setup
  renderDots();
  updateCarousel();
  startAutoplay();
}

/* ==========================================================================
   11. MODULE DE CRÉATION DE LIVE et MASTERMIND (CREER-LIVE.HTML)
   ========================================================================== */
function initCreateLivePage() {
  // Modale de confirmation pour quitter la création
  const confirmQuitModal = document.getElementById('confirmQuitLiveModal');
  const returnTriggers = document.querySelectorAll('#btnHeaderReturn, .btn-return-trigger');
  const btnStay = document.getElementById('btnStayOnCreatePage');
  const btnCloseQuitModal = document.getElementById('closeQuitModalBtn');
  const backdropQuitModal = document.getElementById('backdropQuitModal');
  const btnConfirmQuit = document.getElementById('btnConfirmQuitToDashboard');

  function openQuitModal() {
    if (confirmQuitModal) {
      confirmQuitModal.style.display = 'flex';
      document.body.style.overflow = 'hidden';
    }
  }

  function closeQuitModal() {
    if (confirmQuitModal) {
      confirmQuitModal.style.display = 'none';
      document.body.style.overflow = '';
    }
  }

  returnTriggers.forEach(btn => {
    btn.addEventListener('click', (e) => {
      e.preventDefault();
      openQuitModal();
    });
  });

  if (btnStay) btnStay.addEventListener('click', closeQuitModal);
  if (btnCloseQuitModal) btnCloseQuitModal.addEventListener('click', closeQuitModal);
  if (backdropQuitModal) backdropQuitModal.addEventListener('click', closeQuitModal);

  if (btnConfirmQuit) {
    btnConfirmQuit.addEventListener('click', () => {
      const f = document.getElementById('createLiveForm');
      if (f) f.reset();
      window.location.href = getAppUrl('dashboard.html');
    });
  }

  const form = document.getElementById('createLiveForm');
  if (!form) return;

  const liveTitleInput = document.getElementById('liveTitle');
  const liveCategorySelect = document.getElementById('liveCategoryTag');
  const liveDescTextarea = document.getElementById('liveDesc');
  const liveDateInput = document.getElementById('liveDate');
  const liveTimeSelect = document.getElementById('liveTime');
  const liveDurationSelect = document.getElementById('liveDuration');
  const liveTabSelect = document.getElementById('liveTabSection');
  const liveAuthorInput = document.getElementById('liveAuthor');
  const liveRoleInput = document.getElementById('liveRole');
  const liveResourcesInput = document.getElementById('liveResources');

  // Preview elements
  const previewTag = document.getElementById('previewTag');
  const previewDateText = document.getElementById('previewDateText');
  const previewTitle = document.getElementById('previewTitle');
  const previewDesc = document.getElementById('previewDesc');
  const previewAuthor = document.getElementById('previewAuthor');
  const previewRole = document.getElementById('previewRole');
  const previewAvatarImg = document.getElementById('previewAvatarImg');

  // Set default date to today + 2 days
  const today = new Date();
  today.setDate(today.getDate() + 2);
  const defaultDateStr = today.toISOString().split('T')[0];
  if (liveDateInput && !liveDateInput.value) {
    liveDateInput.value = defaultDateStr;
    liveDateInput.min = new Date().toISOString().split('T')[0];
  }

  function getSelectedRadioValue(name) {
    const radio = document.querySelector(`input[name="${name}"]:checked`);
    return radio ? radio.value : '';
  }

  function formatDisplayDate(dateVal, timeVal) {
    if (!dateVal) return `Prochainement • ${timeVal || '19h00'} (Session Membre)`;
    try {
      const parts = dateVal.split('-');
      const d = new Date(parseInt(parts[0], 10), parseInt(parts[1], 10) - 1, parseInt(parts[2], 10));
      const days = ['Dimanche', 'Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi'];
      const months = ['Janv.', 'Févr.', 'Mars', 'Avr.', 'Mai', 'Juin', 'Juil.', 'Août', 'Sept.', 'Oct.', 'Nov.', 'Déc.'];
      const dayName = days[d.getDay()];
      const dayNum = d.getDate();
      const monthName = months[d.getMonth()];
      return `${dayName} ${dayNum} ${monthName} • ${timeVal || '19h00'} (Session Membre)`;
    } catch (e) {
      return `${dateVal} • ${timeVal || '19h00'} (Session Membre)`;
    }
  }

  function updatePreview() {
    const selectedFormat = getSelectedRadioValue('liveFormat');
    const selectedCategory = liveCategorySelect ? liveCategorySelect.value : 'Retour d\'Expérience';
    const titleVal = (liveTitleInput && liveTitleInput.value.trim()) || 'Comment j\'ai signé 3 clients à 2 500€ en 30 jours sans prospection froide';
    const descVal = (liveDescTextarea && liveDescTextarea.value.trim()) || 'Partage d\'un cas réel sans langue de bois : mon offre d\'appel, la trame de cadrage utilisée et les erreurs évitées. Séance ouverte de questions-réponses avec les membres.';
    const authorVal = (liveAuthorInput && liveAuthorInput.value.trim()) || 'Katahana Désiré';
    const roleVal = (liveRoleInput && liveRoleInput.value.trim()) || 'Stratège Digital et Membre One Vision';
    const avatarVal = getSelectedRadioValue('liveAvatar') || './img/avatar-maxime.jpg';
    const dateVal = liveDateInput ? liveDateInput.value : '';
    const timeVal = liveTimeSelect ? liveTimeSelect.value : '19h00';

    if (previewTag) previewTag.textContent = selectedCategory || selectedFormat;
    if (previewTitle) previewTitle.textContent = titleVal;
    if (previewDesc) previewDesc.textContent = descVal;
    if (previewAuthor) previewAuthor.textContent = authorVal;
    if (previewRole) previewRole.textContent = roleVal;
    if (previewAvatarImg) previewAvatarImg.src = avatarVal;
    if (previewDateText) previewDateText.textContent = formatDisplayDate(dateVal, timeVal);
  }

  // Écouteurs pour la mise à jour instantanée de l'aperçu
  const inputs = [liveTitleInput, liveCategorySelect, liveDescTextarea, liveDateInput, liveTimeSelect, liveDurationSelect, liveAuthorInput, liveRoleInput];
  inputs.forEach(input => {
    if (input) {
      input.addEventListener('input', updatePreview);
      input.addEventListener('change', updatePreview);
    }
  });

  document.querySelectorAll('input[name="liveFormat"]').forEach(radio => {
    radio.addEventListener('change', updatePreview);
  });

  document.querySelectorAll('input[name="liveAvatar"]').forEach(radio => {
    radio.addEventListener('change', updatePreview);
  });

  // Bouton pour charger un exemple inspirant
  const btnExample = document.getElementById('btnFillExample');
  if (btnExample) {
    btnExample.addEventListener('click', () => {
      if (liveTitleInput) liveTitleInput.value = "Comment j'ai signé 3 clients à 2 500€ en 30 jours sans prospection froide";
      if (liveCategorySelect) liveCategorySelect.value = "Acquisition et Vente";
      if (liveDescTextarea) liveDescTextarea.value = "Dans ce retour d'expérience sans filtre, je vous partage ma transition d'offres vendues à l'heure vers un accompagnement packagé à forte valeur. Analyse complète de ma première page de capture, de ma trame d'appel et séance ouverte de Q&A.";
      if (liveTimeSelect) liveTimeSelect.value = "19h00";
      if (liveDurationSelect) liveDurationSelect.value = "1h00";
      if (liveResourcesInput) liveResourcesInput.value = "Trame de cadrage offerte (.PDF) + Grille d'appel";
      
      const formatRadio = document.querySelector('input[name="liveFormat"][value="Retour d\'Expérience"]');
      if (formatRadio) formatRadio.checked = true;

      updatePreview();
    });
  }

  // Soumission et enregistrement du Live / Mastermind
  form.addEventListener('submit', (e) => {
    e.preventDefault();

    const title = liveTitleInput ? liveTitleInput.value.trim() : '';
    const desc = liveDescTextarea ? liveDescTextarea.value.trim() : '';
    const author = liveAuthorInput ? liveAuthorInput.value.trim() : '';
    const role = liveRoleInput ? liveRoleInput.value.trim() : '';
    const date = liveDateInput ? liveDateInput.value : '';
    const time = liveTimeSelect ? liveTimeSelect.value : '19h00';
    const duration = liveDurationSelect ? liveDurationSelect.value : '1h00';
    const category = liveTabSelect ? liveTabSelect.value : 'current';
    const tag = liveCategorySelect ? liveCategorySelect.value : 'Retour d\'Expérience';
    const format = getSelectedRadioValue('liveFormat') || 'Live Thématique';
    const avatar = getSelectedRadioValue('liveAvatar') || './img/avatar-maxime.jpg';
    const resources = liveResourcesInput ? liveResourcesInput.value.trim() : '';

    if (!title || !desc || !author) {
      alert('Veuillez remplir tous les champs obligatoires (Titre, Description, Nom).');
      return;
    }

    const sessionId = 'custom-live-' + Date.now();
    const initials = author.split(' ').map(n => n[0]).join('').substring(0, 2).toUpperCase() || 'KD';
    const displayDate = formatDisplayDate(date, time);

    const newSession = {
      id: sessionId,
      format: format,
      tag: tag,
      category: category,
      date: displayDate,
      dateRaw: date,
      timeRaw: time,
      duration: duration,
      title: title,
      desc: desc,
      author: author,
      role: role,
      initials: initials,
      avatar: avatar,
      resources: resources,
      isCustom: true,
      createdAt: new Date().toISOString()
    };

    function displaySuccessScreen(sessionObj) {
      const gridEl = document.getElementById('createLiveGrid');
      const successScreenEl = document.getElementById('createLiveSuccessScreen');
      const recapBoxEl = document.getElementById('successRecapBox');
      const btnGoToCalendar = document.getElementById('btnGoToCalendar');

      if (recapBoxEl) {
        recapBoxEl.innerHTML = `
          <div class="recap-row">
            <span class="recap-label">Titre de la session :</span>
            <span class="recap-value">« ${escapeHtml(sessionObj.title)} »</span>
          </div>
          <div class="recap-row">
            <span class="recap-label">Date et Heure :</span>
            <span class="recap-value">${escapeHtml(sessionObj.date)} (${escapeHtml(sessionObj.duration)})</span>
          </div>
          <div class="recap-row">
            <span class="recap-label">Format :</span>
            <span class="recap-value">${escapeHtml(sessionObj.format)}</span>
          </div>
          <div class="recap-row">
            <span class="recap-label">Animateur :</span>
            <span class="recap-value">${escapeHtml(sessionObj.author)} (${escapeHtml(sessionObj.role)})</span>
          </div>
          <div class="recap-row">
            <span class="recap-label">Section du calendrier :</span>
            <span class="recap-value">${category === 'current' ? 'Cette semaine' : 'Semaine prochaine'}</span>
          </div>
        `;
      }

      if (btnGoToCalendar) {
        btnGoToCalendar.href = isPhpEnvironment() ? 'dashboard.php?tab=tab-calendrier' : (getAppUrl('dashboard.html') + `?tab=tab-calendrier&new_live=${sessionObj.id}`);
      }

      if (gridEl) gridEl.style.display = 'none';
      if (successScreenEl) {
        successScreenEl.style.display = 'block';
        window.scrollTo({ top: 0, behavior: 'smooth' });
      }
    }

    if (isPhpEnvironment()) {
      const formData = new FormData(form);
      const submitBtn = form.querySelector('button[type="submit"]');
      const origBtnHtml = submitBtn ? submitBtn.innerHTML : '';
      if (submitBtn) {
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<span>⏳ Enregistrement dans le calendrier...</span>';
      }

      fetch('creer-live.php', {
        method: 'POST',
        body: formData,
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
      })
      .then(res => res.json())
      .then(data => {
        if (!data.success) {
          if (submitBtn) {
            submitBtn.disabled = false;
            submitBtn.innerHTML = origBtnHtml;
          }
          alert(data.error || "Une erreur est survenue lors de l'enregistrement de votre session.");
          return;
        }

        displaySuccessScreen(newSession);
      })
      .catch(err => {
        console.error('Fetch error:', err);
        // Fallback en soumission standard
        form.submit();
      });
      return;
    }

    // Environnement statique (HTML pur)
    try {
      const stored = localStorage.getItem('ov_community_custom_lives');
      const list = stored ? JSON.parse(stored) : [];
      list.unshift(newSession);
      localStorage.setItem('ov_community_custom_lives', JSON.stringify(list));
    } catch (err) {}

    displaySuccessScreen(newSession);
  });

  // Bouton pour créer une autre session
  const btnCreateAnother = document.getElementById('btnCreateAnother');
  if (btnCreateAnother) {
    btnCreateAnother.addEventListener('click', () => {
      form.reset();
      updatePreview();
      const gridEl = document.getElementById('createLiveGrid');
      const successScreenEl = document.getElementById('createLiveSuccessScreen');
      if (gridEl) gridEl.style.display = 'grid';
      if (successScreenEl) successScreenEl.style.display = 'none';
      window.scrollTo({ top: 0, behavior: 'smooth' });
    });
  }

  // Rendu initial de l'aperçu
  updatePreview();
}

/* ==========================================================================
   ONGLET FORMATION — VIDÉOS YOUTUBE GRATUITES PARTAGÉES PAR LA COMMUNAUTÉ
   ========================================================================== */
function initFormationsTab() {
  const grid = document.getElementById('formationsGrid');
  const modal = document.getElementById('addFormationModal');
  const form = document.getElementById('addFormationForm');
  if (!grid || !modal || !form) return;

  const btnOpen = document.getElementById('btnOpenAddFormationModal');
  const btnClose = document.getElementById('closeAddFormationModalBtn');
  const btnCancel = document.getElementById('cancelAddFormationBtn');
  const backdrop = document.getElementById('backdropAddFormation');
  const titleInput = document.getElementById('formationTitleInput');
  const urlInput = document.getElementById('formationUrlInput');
  const urlHint = document.getElementById('formationUrlHint');
  const previewBox = document.getElementById('formationPreviewBox');
  const previewImg = document.getElementById('formationPreviewImg');
  const categorySelect = document.getElementById('formationCategorySelect');
  const submitBtn = document.getElementById('submitAddFormationBtn');
  const navCountEl = document.getElementById('formationNavCount');
  const categoryPills = document.getElementById('formationsCategoryPills');
  const searchInput = document.getElementById('formationsSearchInput');

  const STORAGE_KEY = 'ov_formations_videos';
  const csrfMeta = document.querySelector('meta[name="csrf-token"]');
  const usePhpApi = Boolean(csrfMeta && isPhpEnvironment());

  let formationsList = [];
  let activeCategory = 'all';
  let searchQuery = '';

  function escapeHtml(str) {
    return String(str || '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function extractYouTubeId(rawUrl) {
    const trimmed = String(rawUrl || '').trim();
    if (!trimmed) return null;

    let normalized = trimmed;
    if (!/^https?:\/\//i.test(normalized)) {
      normalized = 'https://' + normalized;
    }

    try {
      const parsed = new URL(normalized);
      const host = parsed.hostname.replace(/^www\./i, '').toLowerCase();
      let videoId = null;

      if (host === 'youtu.be') {
        videoId = parsed.pathname.replace(/^\/+/, '').split('/')[0] || null;
      } else if (['youtube.com', 'm.youtube.com', 'music.youtube.com', 'youtube-nocookie.com'].includes(host)) {
        if (parsed.searchParams.get('v')) {
          videoId = parsed.searchParams.get('v');
        } else {
          const match = parsed.pathname.match(/^\/(?:embed|shorts|live|v)\/([a-zA-Z0-9_-]{11})/);
          if (match) videoId = match[1];
        }
      }

      if (videoId && /^[a-zA-Z0-9_-]{11}$/.test(videoId)) {
        return videoId;
      }
    } catch (err) {
      return null;
    }

    return null;
  }

  function getThumbnailUrl(videoId) {
    return `https://img.youtube.com/vi/${videoId}/hqdefault.jpg`;
  }

  function getCanonicalYoutubeUrl(videoId) {
    return `https://www.youtube.com/watch?v=${videoId}`;
  }

  function formatLocalDate(isoDate) {
    try {
      const date = new Date(isoDate);
      if (isNaN(date.getTime())) return "Aujourd'hui";
      const diffMs = Date.now() - date.getTime();
      if (diffMs < 60000) return "À l'instant";
      if (diffMs < 3600000) return `Il y a ${Math.floor(diffMs / 60000)} min`;
      if (diffMs < 86400000) return "Aujourd'hui";
      return date.toLocaleDateString('fr-FR');
    } catch (err) {
      return "Aujourd'hui";
    }
  }

  function updateNavCount() {
    if (navCountEl) {
      navCountEl.textContent = String(formationsList.length);
    }
  }

  function loadLocalFormations() {
    try {
      const raw = localStorage.getItem(STORAGE_KEY);
      const parsed = raw ? JSON.parse(raw) : [];
      if (Array.isArray(parsed)) {
        return parsed.filter(item => item && item.youtube_id && item.title);
      }
    } catch (err) {}
    return [];
  }

  function saveLocalFormations(items) {
    try {
      localStorage.setItem(STORAGE_KEY, JSON.stringify(items));
    } catch (err) {}
  }

  function renderFormations() {
    updateNavCount();

    const filtered = formationsList.filter(item => {
      const matchesCat = activeCategory === 'all' || item.category === activeCategory;
      if (!matchesCat) return false;
      if (!searchQuery) return true;
      const hay = `${item.title || ''} ${item.category || ''} ${item.author_name || ''}`.toLowerCase();
      return hay.includes(searchQuery);
    });

    if (filtered.length === 0) {
      const isFilteredEmpty = formationsList.length > 0;
      grid.innerHTML = `
        <div class="formation-empty-state">
          <div class="formation-empty-icon">
            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <path d="M22 10v6M2 10l10-5 10 5-10 5z"></path>
              <path d="M6 12v5c3 3 9 3 12 0v-5"></path>
            </svg>
          </div>
          <h3>${isFilteredEmpty ? 'Aucune vidéo ne correspond à votre filtre' : 'Aucune ressource vidéo partagée pour le moment'}</h3>
          <p>${isFilteredEmpty
            ? 'Essayez une autre thématique ou effacez votre recherche pour voir toutes les vidéos gratuites.'
            : 'Partagez une vidéo YouTube gratuite utile au groupe (marketing, vente, business, productivité…). Ajoutez simplement un titre et un lien YouTube : la miniature apparaît automatiquement.'
          }</p>
          ${isFilteredEmpty
            ? '<button type="button" class="btn btn-secondary btn-sm" id="btnResetFormationFilters">Afficher toutes les vidéos</button>'
            : '<button type="button" class="btn btn-primary btn-sm" id="btnEmptyAddFormation">+ Ajouter une ressource vidéo</button>'
          }
        </div>
      `;

      const emptyAddBtn = document.getElementById('btnEmptyAddFormation');
      if (emptyAddBtn) emptyAddBtn.addEventListener('click', openModal);

      const resetBtn = document.getElementById('btnResetFormationFilters');
      if (resetBtn) {
        resetBtn.addEventListener('click', () => {
          activeCategory = 'all';
          searchQuery = '';
          if (searchInput) searchInput.value = '';
          if (categoryPills) {
            categoryPills.querySelectorAll('.formation-filter-pill').forEach(p => {
              p.classList.toggle('active', p.getAttribute('data-formation-cat') === 'all');
            });
          }
          renderFormations();
        });
      }
      return;
    }

    grid.innerHTML = filtered.map(item => {
      const videoId = escapeHtml(item.youtube_id);
      const watchUrl = escapeHtml(getCanonicalYoutubeUrl(item.youtube_id));
      const thumbUrl = escapeHtml(getThumbnailUrl(item.youtube_id));
      const title = escapeHtml(item.title);
      const category = escapeHtml(item.category || 'Marketing');
      const author = escapeHtml(item.author_name || 'Membre One Vision');
      const dateText = escapeHtml(item.date_display || formatLocalDate(item.created_at));
      const canDelete = item.can_delete !== false;

      return `
        <article class="formation-card" data-formation-id="${escapeHtml(item.id)}">
          <a href="${watchUrl}" target="_blank" rel="noopener noreferrer" class="formation-thumb-link" title="Regarder « ${title} » sur YouTube">
            <img src="${thumbUrl}" alt="${title}" class="formation-thumb-img" loading="lazy" onerror="this.onerror=null;this.src='https://img.youtube.com/vi/${videoId}/mqdefault.jpg';">
            <div class="formation-play-overlay">
              <div class="formation-play-btn">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="currentColor">
                  <polygon points="8 5 19 12 8 19 8 5"></polygon>
                </svg>
              </div>
            </div>
            <span class="formation-badge-free">Gratuit</span>
            <span class="formation-badge-yt">YouTube ↗</span>
          </a>
          <div class="formation-card-body">
            <div class="formation-card-top-meta">
              <span class="formation-category-tag">${category}</span>
              ${canDelete ? `
                <button type="button" class="formation-delete-btn" data-delete-formation-id="${escapeHtml(item.id)}" title="Retirer cette vidéo">
                  <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <polyline points="3 6 5 6 21 6"></polyline>
                    <path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"></path>
                    <path d="M10 11v6"></path>
                    <path d="M14 11v6"></path>
                  </svg>
                </button>
              ` : ''}
            </div>
            <h3 class="formation-card-title">
              <a href="${watchUrl}" target="_blank" rel="noopener noreferrer">${title}</a>
            </h3>
            <div class="formation-card-author">
              <span>Partagé par <strong>${author}</strong> • ${dateText}</span>
            </div>
            <div class="formation-card-footer">
              <a href="${watchUrl}" target="_blank" rel="noopener noreferrer" class="formation-watch-link">
                <span>Regarder sur YouTube</span>
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                  <path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"></path>
                  <polyline points="15 3 21 3 21 9"></polyline>
                  <line x1="10" y1="14" x2="21" y2="3"></line>
                </svg>
              </a>
            </div>
          </div>
        </article>
      `;
    }).join('');
  }

  function resetPreview() {
    if (previewBox) previewBox.style.display = 'none';
    if (previewImg) previewImg.src = '';
    if (urlHint) {
      urlHint.textContent = 'Collez un lien YouTube gratuit : la miniature apparaîtra automatiquement ci-dessous.';
      urlHint.classList.remove('is-error');
    }
  }

  function updateThumbnailPreview() {
    const val = urlInput ? urlInput.value.trim() : '';
    if (!val) {
      resetPreview();
      return;
    }

    const videoId = extractYouTubeId(val);
    if (videoId) {
      if (previewImg) {
        previewImg.onerror = () => {
          previewImg.onerror = null;
          previewImg.src = `https://img.youtube.com/vi/${videoId}/mqdefault.jpg`;
        };
        previewImg.src = getThumbnailUrl(videoId);
      }
      if (previewBox) previewBox.style.display = 'block';
      if (urlHint) {
        urlHint.textContent = 'Lien YouTube valide détecté.';
        urlHint.classList.remove('is-error');
      }
    } else {
      if (previewBox) previewBox.style.display = 'none';
      if (urlHint) {
        urlHint.textContent = 'Lien non reconnu : collez une URL YouTube (ex. https://www.youtube.com/watch?v=... ou https://youtu.be/...).';
        urlHint.classList.add('is-error');
      }
    }
  }

  function openModal() {
    form.reset();
    resetPreview();
    modal.style.display = 'flex';
    document.body.style.overflow = 'hidden';
    if (titleInput) setTimeout(() => titleInput.focus(), 60);
  }

  function closeModal() {
    modal.style.display = 'none';
    document.body.style.overflow = '';
  }

  if (btnOpen) btnOpen.addEventListener('click', openModal);
  if (btnClose) btnClose.addEventListener('click', closeModal);
  if (btnCancel) btnCancel.addEventListener('click', closeModal);
  if (backdrop) backdrop.addEventListener('click', closeModal);

  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && modal.style.display === 'flex') {
      closeModal();
    }
  });

  if (urlInput) {
    urlInput.addEventListener('input', updateThumbnailPreview);
    urlInput.addEventListener('paste', () => setTimeout(updateThumbnailPreview, 10));
  }

  if (categoryPills) {
    categoryPills.addEventListener('click', (e) => {
      const pill = e.target.closest('.formation-filter-pill');
      if (!pill) return;
      activeCategory = pill.getAttribute('data-formation-cat') || 'all';
      categoryPills.querySelectorAll('.formation-filter-pill').forEach(p => {
        p.classList.toggle('active', p === pill);
      });
      renderFormations();
    });
  }

  if (searchInput) {
    searchInput.addEventListener('input', () => {
      searchQuery = searchInput.value.trim().toLowerCase();
      renderFormations();
    });
  }

  // Suppression d'une formation
  grid.addEventListener('click', (e) => {
    const delBtn = e.target.closest('[data-delete-formation-id]');
    if (!delBtn) return;
    e.preventDefault();
    const idToDelete = delBtn.getAttribute('data-delete-formation-id');
    if (!idToDelete) return;

    if (usePhpApi) {
      fetch('api/formations.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-Token': csrfMeta.getAttribute('content') || ''
        },
        body: JSON.stringify({ action: 'delete', id: Number(idToDelete) })
      })
        .then(r => r.json())
        .then(data => {
          if (data && data.success) {
            formationsList = formationsList.filter(f => String(f.id) !== String(idToDelete));
            renderFormations();
            showToast('Ressource vidéo retirée de la liste.');
          } else {
            showToast((data && data.error) || 'Impossible de supprimer cette ressource vidéo.');
          }
        })
        .catch(() => showToast('Erreur réseau lors de la suppression.'));
    } else {
      formationsList = formationsList.filter(f => String(f.id) !== String(idToDelete));
      saveLocalFormations(formationsList);
      renderFormations();
      showToast('Ressource vidéo retirée de la liste.');
    }
  });

  // Soumission du formulaire d'ajout
  form.addEventListener('submit', (e) => {
    e.preventDefault();
    const title = titleInput ? titleInput.value.trim() : '';
    const rawUrl = urlInput ? urlInput.value.trim() : '';
    const category = categorySelect ? categorySelect.value : 'Marketing';
    const videoId = extractYouTubeId(rawUrl);

    if (title.length < 3) {
      showToast('Veuillez saisir un titre clair (au moins 3 caractères).');
      if (titleInput) titleInput.focus();
      return;
    }

    if (!videoId) {
      updateThumbnailPreview();
      showToast('Veuillez coller un lien YouTube valide.');
      if (urlInput) urlInput.focus();
      return;
    }

    if (usePhpApi) {
      const origHtml = submitBtn ? submitBtn.innerHTML : '';
      if (submitBtn) {
        submitBtn.disabled = true;
        submitBtn.textContent = 'Publication...';
      }

      fetch('api/formations.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-Token': csrfMeta.getAttribute('content') || ''
        },
        body: JSON.stringify({
          title,
          youtube_url: getCanonicalYoutubeUrl(videoId),
          category
        })
      })
        .then(r => r.json())
        .then(data => {
          if (submitBtn) {
            submitBtn.disabled = false;
            submitBtn.innerHTML = origHtml;
          }
          if (!data || !data.success || !data.formation) {
            showToast((data && data.error) || "Impossible d'enregistrer cette ressource vidéo.");
            return;
          }
          formationsList.unshift(data.formation);
          activeCategory = 'all';
          searchQuery = '';
          if (searchInput) searchInput.value = '';
          if (categoryPills) {
            categoryPills.querySelectorAll('.formation-filter-pill').forEach(p => {
              p.classList.toggle('active', p.getAttribute('data-formation-cat') === 'all');
            });
          }
          renderFormations();
          closeModal();
          showToast('Ressource vidéo ajoutée ! La vidéo est maintenant visible par le groupe.');
        })
        .catch(() => {
          if (submitBtn) {
            submitBtn.disabled = false;
            submitBtn.innerHTML = origHtml;
          }
          showToast('Erreur réseau lors de la publication.');
        });
      return;
    }

    // Mode HTML statique (localStorage)
    const userNameEl = document.getElementById('dashUserName');
    const authorName = (userNameEl && userNameEl.textContent.trim()) || localStorage.getItem('ov_member_name') || 'Membre One Vision';
    const newFormation = {
      id: 'form-' + Date.now(),
      title,
      youtube_url: getCanonicalYoutubeUrl(videoId),
      youtube_id: videoId,
      thumbnail_url: getThumbnailUrl(videoId),
      category,
      author_name: authorName,
      created_at: new Date().toISOString(),
      date_display: "À l'instant",
      can_delete: true
    };

    formationsList.unshift(newFormation);
    saveLocalFormations(formationsList);

    activeCategory = 'all';
    searchQuery = '';
    if (searchInput) searchInput.value = '';
    if (categoryPills) {
      categoryPills.querySelectorAll('.formation-filter-pill').forEach(p => {
        p.classList.toggle('active', p.getAttribute('data-formation-cat') === 'all');
      });
    }

    renderFormations();
    closeModal();
    showToast('Ressource vidéo ajoutée ! La vidéo est maintenant visible dans votre espace.');
  });

  // Chargement initial
  if (usePhpApi) {
    fetch('api/formations.php')
      .then(r => r.json())
      .then(data => {
        if (data && data.success && Array.isArray(data.formations)) {
          formationsList = data.formations;
        }
        renderFormations();
      })
      .catch(() => {
        formationsList = [];
        renderFormations();
      });
  } else {
    formationsList = loadLocalFormations();
    renderFormations();
  }
}

/* ==========================================================================
   ONGLET MODÈLES et OUTILS — AJOUT DE PDF / MODÈLES + IMAGE REPRÉSENTATIVE
   ========================================================================== */
function initResourcesUploadTab() {
  const grid = document.getElementById('resourcesGrid');
  const modal = document.getElementById('addResourceModal');
  const form = document.getElementById('addResourceForm');
  if (!grid || !modal || !form) return;

  // Limites de taille strictes (configurables)
  const MAX_RESOURCE_FILE_BYTES = 5 * 1024 * 1024;  // 5 Mo max pour PDF / modèle
  const MAX_RESOURCE_IMAGE_BYTES = 2 * 1024 * 1024; // 2 Mo max pour l'image représentative
  const ALLOWED_FILE_EXTS = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'csv', 'ppt', 'pptx', 'zip', 'txt'];
  const ALLOWED_IMG_EXTS = ['jpg', 'jpeg', 'png', 'webp', 'gif'];

  const btnOpen = document.getElementById('btnOpenAddResourceModal');
  const btnClose = document.getElementById('closeAddResourceModalBtn');
  const btnCancel = document.getElementById('cancelAddResourceBtn');
  const backdrop = document.getElementById('backdropAddResource');
  const modalTitleEl = document.getElementById('addResourceModalTitle');
  const editIdInput = document.getElementById('resourceEditIdInput');
  const titleInput = document.getElementById('resourceTitleInput');
  const descInput = document.getElementById('resourceDescInput');
  const imageInput = document.getElementById('resourceImageInput');
  const imageHint = document.getElementById('resourceImageHint');
  const imagePreviewWrap = document.getElementById('resourceImagePreviewWrap');
  const imagePreview = document.getElementById('resourceImagePreview');
  const fileInput = document.getElementById('resourceFileInput');
  const fileHint = document.getElementById('resourceFileHint');
  const visPublicRadio = document.getElementById('resourceVisPublic');
  const visPrivateRadio = document.getElementById('resourceVisPrivate');
  const submitBtn = document.getElementById('submitAddResourceBtn');
  const navCountEl = document.getElementById('resourcesNavCount');

  const csrfMeta = document.querySelector('meta[name="csrf-token"]');
  const usePhpApi = Boolean(csrfMeta && isPhpEnvironment());
  const BUILTIN_COUNT = grid.querySelectorAll('.builtin-resource-card').length;

  let customResources = [];

  function escapeHtml(str) {
    return String(str || '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function formatBytes(bytes) {
    if (bytes >= 1048576) return (bytes / 1048576).toFixed(1).replace('.', ',') + ' Mo';
    if (bytes >= 1024) return Math.round(bytes / 1024) + ' Ko';
    return bytes + ' o';
  }

  function getFileExt(filename) {
    const parts = String(filename || '').split('.');
    return parts.length > 1 ? parts.pop().toLowerCase() : '';
  }

  function readFileAsDataUrl(file) {
    return new Promise((resolve, reject) => {
      const reader = new FileReader();
      reader.onload = () => resolve(reader.result);
      reader.onerror = () => reject(new Error('Lecture fichier impossible'));
      reader.readAsDataURL(file);
    });
  }

  // IndexedDB pour stocker des PDF jusqu'à 5 Mo + images en mode HTML statique
  function openResourceDb() {
    return new Promise((resolve, reject) => {
      if (!window.indexedDB) {
        reject(new Error('IndexedDB indisponible'));
        return;
      }
      const req = window.indexedDB.open('ov_community_resources_db', 1);
      req.onupgradeneeded = (ev) => {
        const db = ev.target.result;
        if (!db.objectStoreNames.contains('resources')) {
          db.createObjectStore('resources', { keyPath: 'id' });
        }
      };
      req.onsuccess = () => resolve(req.result);
      req.onerror = () => reject(req.error);
    });
  }

  async function idbGetAllResources() {
    try {
      const db = await openResourceDb();
      return await new Promise((resolve, reject) => {
        const tx = db.transaction('resources', 'readonly');
        const store = tx.objectStore('resources');
        const req = store.getAll();
        req.onsuccess = () => {
          const items = Array.isArray(req.result) ? req.result : [];
          items.sort((a, b) => (b.created_ts || 0) - (a.created_ts || 0));
          resolve(items);
        };
        req.onerror = () => reject(req.error);
      });
    } catch (err) {
      return [];
    }
  }

  async function idbSaveResource(item) {
    const db = await openResourceDb();
    return new Promise((resolve, reject) => {
      const tx = db.transaction('resources', 'readwrite');
      tx.objectStore('resources').put(item);
      tx.oncomplete = () => resolve();
      tx.onerror = () => reject(tx.error);
    });
  }

  async function idbDeleteResource(id) {
    const db = await openResourceDb();
    return new Promise((resolve, reject) => {
      const tx = db.transaction('resources', 'readwrite');
      tx.objectStore('resources').delete(id);
      tx.oncomplete = () => resolve();
      tx.onerror = () => reject(tx.error);
    });
  }

  function updateNavCount() {
    if (navCountEl) {
      navCountEl.textContent = String(BUILTIN_COUNT + customResources.length);
    }
  }

  function renderCustomResources() {
    grid.querySelectorAll('.custom-resource-card').forEach(el => el.remove());

    const firstBuiltin = grid.querySelector('.builtin-resource-card');
    customResources.forEach(item => {
      const card = document.createElement('div');
      card.className = 'resource-card custom-resource-card';
      card.setAttribute('data-custom-resource-id', String(item.id));

      const extLabel = escapeHtml((item.file_ext || 'PDF').toUpperCase());
      const sizeLabel = escapeHtml(item.file_size_label || formatBytes(item.file_size || 0));
      const title = escapeHtml(item.title);
      const desc = escapeHtml(item.description);
      const author = escapeHtml(item.author_name || 'Membre One Vision');
      const hasImg = Boolean(item.image_url);
      const isPublic = item.is_public !== false;
      const canManage = item.can_manage !== false && item.can_delete !== false;

      const coverHtml = hasImg
        ? `<img src="${escapeHtml(item.image_url)}" alt="${title}" class="resource-cover-img" loading="lazy">`
        : `<div class="resource-cover-icon">📘</div>`;

      const visibilityPillHtml = canManage
        ? `<button type="button" class="resource-visibility-pill ${isPublic ? 'is-public' : 'is-private'}" data-toggle-vis-resource="${escapeHtml(item.id)}" title="${isPublic ? 'Public : cliquer pour passer en Privé' : 'Privé : cliquer pour rendre Public'}">
             <span>${isPublic ? '🌍 Public' : '🔒 Privé'}</span>
           </button>`
        : `<span class="resource-visibility-pill is-public" style="cursor:default;">🌍 Public</span>`;

      const ownerBarHtml = canManage
        ? `<div class="resource-owner-bar">
             <button type="button" class="resource-owner-btn" data-edit-custom-resource="${escapeHtml(item.id)}" title="Modifier cet outil">
               <span>✏️ Modifier</span>
             </button>
             <button type="button" class="resource-owner-btn is-danger" data-delete-custom-resource="${escapeHtml(item.id)}" title="Supprimer cet outil">
               <span>🗑️ Supprimer</span>
             </button>
           </div>`
        : '';

      const dlActionHtml = usePhpApi
        ? `<a href="${escapeHtml(item.file_url)}" download="${escapeHtml(item.file_name || 'outil.' + (item.file_ext || 'pdf').toLowerCase())}" class="btn btn-primary btn-sm resource-compact-dl-btn">
             <span>Télécharger</span>
           </a>`
        : `<button type="button" class="btn btn-primary btn-sm resource-compact-dl-btn" data-download-custom-resource="${escapeHtml(item.id)}">
             <span>Télécharger</span>
           </button>`;

      card.innerHTML = `
        <div class="resource-cover">
          <span class="resource-type-badge">${extLabel}</span>
          ${visibilityPillHtml}
          ${coverHtml}
        </div>
        <div class="resource-info">
          <h3 class="resource-title" title="${title}">${title}</h3>
          <p class="resource-desc" title="${desc}">${desc}</p>
          <div class="resource-meta">${sizeLabel} • Par ${author}</div>
        </div>
        ${ownerBarHtml}
        <div class="resource-download-actions">
          ${dlActionHtml}
        </div>
      `;

      if (firstBuiltin) {
        grid.insertBefore(card, firstBuiltin);
      } else {
        grid.appendChild(card);
      }
    });

    updateNavCount();
  }

  function resetModalFields(mode = 'create', existingItem = null) {
    form.reset();
    if (editIdInput) editIdInput.value = existingItem ? String(existingItem.id) : '';

    if (mode === 'edit' && existingItem) {
      if (modalTitleEl) modalTitleEl.textContent = "Modifier mon outil";
      if (submitBtn) submitBtn.innerHTML = '<span>Enregistrer</span>';
      if (titleInput) titleInput.value = existingItem.title || '';
      if (descInput) descInput.value = existingItem.description || '';
      if (imageInput) imageInput.required = false;
      if (fileInput) fileInput.required = false;
      if (existingItem.is_public === false) {
        if (visPrivateRadio) visPrivateRadio.checked = true;
      } else {
        if (visPublicRadio) visPublicRadio.checked = true;
      }
      if (existingItem.image_url && imagePreview && imagePreviewWrap) {
        imagePreview.src = existingItem.image_url;
        imagePreviewWrap.style.display = 'flex';
      } else if (imagePreviewWrap) {
        imagePreviewWrap.style.display = 'none';
      }
      if (imageHint) {
        imageHint.textContent = 'Optionnel en modification : choisissez une nouvelle image pour remplacer l\'actuelle (max 2 Mo).';
        imageHint.className = 'resource-upload-hint';
      }
      if (fileHint) {
        fileHint.textContent = `Fichier actuel : ${existingItem.file_name || 'document'} (${existingItem.file_size_label || ''}). Optionnel : choisissez un nouveau fichier pour le remplacer (max 5 Mo).`;
        fileHint.className = 'resource-upload-hint';
      }
    } else {
      if (modalTitleEl) modalTitleEl.textContent = "Ajouter un modèle ou un outil";
      if (submitBtn) submitBtn.innerHTML = '<span>Publier</span>';
      if (imageInput) imageInput.required = true;
      if (fileInput) fileInput.required = true;
      if (visPublicRadio) visPublicRadio.checked = true;
      if (imagePreviewWrap) imagePreviewWrap.style.display = 'none';
      if (imagePreview) imagePreview.src = '';
      if (imageHint) {
        imageHint.innerHTML = 'Obligatoire : JPG, PNG, WEBP ou GIF — <strong>2 Mo maximum</strong>.';
        imageHint.className = 'resource-upload-hint';
      }
      if (fileHint) {
        fileHint.innerHTML = 'Obligatoire : PDF, DOCX, XLSX, CSV, PPTX, ZIP, TXT — <strong>5 Mo maximum</strong>.';
        fileHint.className = 'resource-upload-hint';
      }
    }
  }

  function openModal(mode = 'create', existingItem = null) {
    resetModalFields(mode, existingItem);
    modal.style.display = 'flex';
    document.body.style.overflow = 'hidden';
    if (titleInput) setTimeout(() => titleInput.focus(), 60);
  }

  function closeModal() {
    modal.style.display = 'none';
    document.body.style.overflow = '';
  }

  if (btnOpen) btnOpen.addEventListener('click', () => openModal('create', null));
  if (btnClose) btnClose.addEventListener('click', closeModal);
  if (btnCancel) btnCancel.addEventListener('click', closeModal);
  if (backdrop) backdrop.addEventListener('click', closeModal);

  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && modal.style.display === 'flex') {
      closeModal();
    }
  });

  // Validation et aperçu en direct de l'image représentative
  if (imageInput) {
    imageInput.addEventListener('change', async () => {
      const imgFile = imageInput.files && imageInput.files[0];
      if (!imgFile) {
        if (!editIdInput || !editIdInput.value) {
          if (imagePreviewWrap) imagePreviewWrap.style.display = 'none';
        }
        if (imageHint) {
          imageHint.innerHTML = 'Obligatoire : JPG, PNG, WEBP ou GIF — <strong>2 Mo maximum</strong>.';
          imageHint.className = 'resource-upload-hint';
        }
        return;
      }

      const ext = getFileExt(imgFile.name);
      if (!ALLOWED_IMG_EXTS.includes(ext)) {
        imageInput.value = '';
        if (imagePreviewWrap) imagePreviewWrap.style.display = 'none';
        if (imageHint) {
          imageHint.textContent = 'Format image invalide (JPG, PNG, WEBP ou GIF uniquement).';
          imageHint.className = 'resource-upload-hint is-error';
        }
        return;
      }

      if (imgFile.size > MAX_RESOURCE_IMAGE_BYTES) {
        imageInput.value = '';
        if (imagePreviewWrap) imagePreviewWrap.style.display = 'none';
        if (imageHint) {
          imageHint.textContent = `Image trop lourde (${formatBytes(imgFile.size)}). Taille max : 2 Mo.`;
          imageHint.className = 'resource-upload-hint is-error';
        }
        return;
      }

      try {
        const dataUrl = await readFileAsDataUrl(imgFile);
        if (imagePreview) imagePreview.src = dataUrl;
        if (imagePreviewWrap) imagePreviewWrap.style.display = 'flex';
        if (imageHint) {
          imageHint.textContent = `Image prête : ${imgFile.name} (${formatBytes(imgFile.size)})`;
          imageHint.className = 'resource-upload-hint is-ok';
        }
      } catch (err) {}
    });
  }

  // Validation en direct du fichier PDF / modèle (taille max 5 Mo)
  if (fileInput) {
    fileInput.addEventListener('change', () => {
      const docFile = fileInput.files && fileInput.files[0];
      if (!docFile) {
        if (fileHint) {
          fileHint.innerHTML = 'Obligatoire : PDF, DOCX, XLSX, CSV, PPTX, ZIP, TXT — <strong>5 Mo maximum</strong>.';
          fileHint.className = 'resource-upload-hint';
        }
        return;
      }

      const ext = getFileExt(docFile.name);
      if (!ALLOWED_FILE_EXTS.includes(ext)) {
        fileInput.value = '';
        if (fileHint) {
          fileHint.textContent = 'Format non autorisé. Utilisez PDF, DOCX, XLSX, CSV, PPTX, ZIP ou TXT.';
          fileHint.className = 'resource-upload-hint is-error';
        }
        return;
      }

      if (docFile.size > MAX_RESOURCE_FILE_BYTES) {
        fileInput.value = '';
        if (fileHint) {
          fileHint.textContent = `Fichier trop volumineux (${formatBytes(docFile.size)}). La limite est fixée à 5 Mo maximum.`;
          fileHint.className = 'resource-upload-hint is-error';
        }
        return;
      }

      if (fileHint) {
        fileHint.textContent = `Fichier prêt : ${docFile.name} (${formatBytes(docFile.size)})`;
        fileHint.className = 'resource-upload-hint is-ok';
      }
    });
  }

  // Actions sur les outils : Télécharger, Public/Privé, Modifier, Supprimer
  grid.addEventListener('click', async (e) => {
    // 1. Téléchargement local (HTML statique)
    const dlBtn = e.target.closest('[data-download-custom-resource]');
    if (dlBtn) {
      const id = dlBtn.getAttribute('data-download-custom-resource');
      const item = customResources.find(r => String(r.id) === String(id));
      if (!item || !item.file_data_url) return;

      const a = document.createElement('a');
      a.href = item.file_data_url;
      a.download = item.file_name || `outil.${(item.file_ext || 'pdf').toLowerCase()}`;
      document.body.appendChild(a);
      a.click();
      a.remove();
      showToast(`Téléchargement de « ${item.title} » lancé !`);
      return;
    }

    // 2. Bascule Public / Privé
    const visBtn = e.target.closest('[data-toggle-vis-resource]');
    if (visBtn) {
      e.preventDefault();
      const id = visBtn.getAttribute('data-toggle-vis-resource');
      const item = customResources.find(r => String(r.id) === String(id));
      if (!item) return;

      const nextIsPublic = item.is_public === false;
      if (usePhpApi) {
        fetch('api/ressources.php', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'X-CSRF-Token': csrfMeta.getAttribute('content') || ''
          },
          body: JSON.stringify({ action: 'toggle_visibility', id: Number(id), is_public: nextIsPublic })
        })
          .then(r => r.json())
          .then(data => {
            if (data && data.success && data.resource) {
              item.is_public = data.resource.is_public;
              renderCustomResources();
              showToast(item.is_public ? '🌍 Outil passé en Public (visible par tous).' : '🔒 Outil passé en Privé (visible uniquement par vous).');
            } else {
              showToast((data && data.error) || 'Impossible de modifier la visibilité.');
            }
          })
          .catch(() => showToast('Erreur réseau.'));
      } else {
        item.is_public = nextIsPublic;
        try { await idbSaveResource(item); } catch (err) {}
        renderCustomResources();
        showToast(item.is_public ? '🌍 Outil passé en Public (visible par tous).' : '🔒 Outil passé en Privé (visible uniquement par vous).');
      }
      return;
    }

    // 3. Modifier un outil existant
    const editBtn = e.target.closest('[data-edit-custom-resource]');
    if (editBtn) {
      e.preventDefault();
      const id = editBtn.getAttribute('data-edit-custom-resource');
      const item = customResources.find(r => String(r.id) === String(id));
      if (item) {
        openModal('edit', item);
      }
      return;
    }

    // 4. Supprimer un outil
    const delBtn = e.target.closest('[data-delete-custom-resource]');
    if (!delBtn) return;
    e.preventDefault();
    const idToDelete = delBtn.getAttribute('data-delete-custom-resource');
    if (!idToDelete) return;
    if (!window.confirm('Voulez-vous vraiment supprimer cet outil ?')) return;

    if (usePhpApi) {
      fetch('api/ressources.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-Token': csrfMeta.getAttribute('content') || ''
        },
        body: JSON.stringify({ action: 'delete', id: Number(idToDelete) })
      })
        .then(r => r.json())
        .then(data => {
          if (data && data.success) {
            customResources = customResources.filter(r => String(r.id) !== String(idToDelete));
            renderCustomResources();
            showToast('Outil supprimé avec succès.');
          } else {
            showToast((data && data.error) || 'Impossible de supprimer cet outil.');
          }
        })
        .catch(() => showToast('Erreur réseau lors de la suppression.'));
    } else {
      try {
        await idbDeleteResource(idToDelete);
      } catch (err) {}
      customResources = customResources.filter(r => String(r.id) !== String(idToDelete));
      renderCustomResources();
      showToast('Outil supprimé avec succès.');
    }
  });

  // Soumission du formulaire (Création OU Modification)
  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    const editId = editIdInput ? editIdInput.value.trim() : '';
    const isEditing = Boolean(editId);
    const title = titleInput ? titleInput.value.trim() : '';
    const description = descInput ? descInput.value.trim() : '';
    const docFile = fileInput && fileInput.files ? fileInput.files[0] : null;
    const imgFile = imageInput && imageInput.files ? imageInput.files[0] : null;
    const isPublic = !(visPrivateRadio && visPrivateRadio.checked);

    if (title.length < 2) {
      showToast("Veuillez indiquer le nom de l'outil.");
      return;
    }
    if (description.length < 5) {
      showToast("Veuillez saisir une petite description de l'outil.");
      return;
    }

    if (!isEditing) {
      if (!imgFile) {
        showToast("L'image représentative est obligatoire.");
        return;
      }
      if (!docFile) {
        showToast('Le téléversement du fichier PDF ou modèle est obligatoire.');
        return;
      }
    }

    if (docFile) {
      const ext = getFileExt(docFile.name);
      if (!ALLOWED_FILE_EXTS.includes(ext)) {
        showToast('Format de fichier non autorisé.');
        return;
      }
      if (docFile.size <= 0 || docFile.size > MAX_RESOURCE_FILE_BYTES) {
        showToast(`Fichier trop volumineux (${formatBytes(docFile.size)}). Taille maximale : 5 Mo.`);
        return;
      }
    }

    if (imgFile) {
      const imgExt = getFileExt(imgFile.name);
      if (!ALLOWED_IMG_EXTS.includes(imgExt) || imgFile.size <= 0 || imgFile.size > MAX_RESOURCE_IMAGE_BYTES) {
        showToast("Image représentative invalide ou supérieure à 2 Mo.");
        return;
      }
    }

    const origBtnHtml = submitBtn ? submitBtn.innerHTML : '';
    if (submitBtn) {
      submitBtn.disabled = true;
      submitBtn.textContent = isEditing ? 'Enregistrement...' : 'Publication...';
    }

    if (usePhpApi) {
      const fd = new FormData();
      fd.append('action', isEditing ? 'update' : 'create');
      if (isEditing) fd.append('id', editId);
      fd.append('title', title);
      fd.append('description', description);
      fd.append('is_public', isPublic ? '1' : '0');
      if (docFile) fd.append('resource_file', docFile);
      if (imgFile) fd.append('resource_image', imgFile);

      fetch('api/ressources.php', {
        method: 'POST',
        headers: {
          'X-CSRF-Token': csrfMeta.getAttribute('content') || ''
        },
        body: fd
      })
        .then(r => r.json())
        .then(data => {
          if (submitBtn) {
            submitBtn.disabled = false;
            submitBtn.innerHTML = origBtnHtml;
          }
          if (!data || !data.success || !data.resource) {
            showToast((data && data.error) || "Impossible d'enregistrer cet outil.");
            return;
          }
          if (isEditing) {
            const idx = customResources.findIndex(r => String(r.id) === String(editId));
            if (idx !== -1) customResources[idx] = data.resource;
          } else {
            customResources.unshift(data.resource);
          }
          renderCustomResources();
          closeModal();
          showToast(isEditing ? 'Outil modifié avec succès !' : 'Outil publié avec succès !');
        })
        .catch(() => {
          if (submitBtn) {
            submitBtn.disabled = false;
            submitBtn.innerHTML = origBtnHtml;
          }
          showToast("Erreur réseau lors de l'envoi du fichier.");
        });
      return;
    }

    // Mode HTML statique : stockage IndexedDB
    try {
      if (isEditing) {
        const idx = customResources.findIndex(r => String(r.id) === String(editId));
        if (idx === -1) return;
        const current = { ...customResources[idx] };
        current.title = title;
        current.description = description;
        current.is_public = isPublic;
        if (docFile) {
          current.file_name = docFile.name;
          current.file_ext = getFileExt(docFile.name).toUpperCase();
          current.file_size = docFile.size;
          current.file_size_label = formatBytes(docFile.size);
          current.file_data_url = await readFileAsDataUrl(docFile);
        }
        if (imgFile) {
          current.image_url = await readFileAsDataUrl(imgFile);
        }
        await idbSaveResource(current);
        customResources[idx] = current;
        renderCustomResources();
        closeModal();
        showToast('Outil modifié avec succès !');
      } else {
        const fileDataUrl = await readFileAsDataUrl(docFile);
        const imageDataUrl = await readFileAsDataUrl(imgFile);
        const userNameEl = document.getElementById('dashUserName');
        const authorName = (userNameEl && userNameEl.textContent.trim()) || localStorage.getItem('ov_member_name') || 'Membre One Vision';

        const newRes = {
          id: 'res-' + Date.now(),
          title,
          description,
          file_name: docFile.name,
          file_ext: getFileExt(docFile.name).toUpperCase(),
          file_size: docFile.size,
          file_size_label: formatBytes(docFile.size),
          file_data_url: fileDataUrl,
          image_url: imageDataUrl,
          is_public: isPublic,
          author_name: authorName,
          created_ts: Date.now(),
          can_manage: true,
          can_delete: true
        };

        await idbSaveResource(newRes);
        customResources.unshift(newRes);
        renderCustomResources();
        closeModal();
        showToast(isPublic ? 'Outil publié en Public !' : 'Outil enregistré en Privé !');
      }
    } catch (err) {
      showToast("Erreur lors de l'enregistrement local du fichier.");
    } finally {
      if (submitBtn) {
        submitBtn.disabled = false;
        submitBtn.innerHTML = origBtnHtml;
      }
    }
  });

  // Chargement initial
  if (usePhpApi) {
    fetch('api/ressources.php')
      .then(r => r.json())
      .then(data => {
        if (data && data.success && Array.isArray(data.resources)) {
          customResources = data.resources;
        }
        renderCustomResources();
      })
      .catch(() => renderCustomResources());
  } else {
    idbGetAllResources().then(items => {
      customResources = items;
      renderCustomResources();
    });
  }
}

/* ==========================================================================
   PARAMÈTRES DU COMPTE — NAVIGATION PAR ONGLETS HORIZONTAUX (PAGE COMPACTE)
   ========================================================================== */
function initSettingsSubTabs() {
  const tabsNav = document.getElementById('settingsTabsNav');
  const settingsSection = document.getElementById('tab-parametres');
  if (!tabsNav || !settingsSection) return;

  const tabBtns = tabsNav.querySelectorAll('.settings-tab-btn[data-settings-pane]');
  const panes = settingsSection.querySelectorAll('.settings-pane[data-settings-pane-content]');
  const formActionsBar = document.getElementById('settingsFormActionsBar');
  const settingsForm = document.getElementById('accountSettingsForm');
  const mobileSettingsTrigger = document.getElementById('mobileSettingsMenuTrigger');
  const mobileSettingsLabel = document.getElementById('mobileSettingsMenuLabel');
  const settingsDropdownWrap = document.getElementById('settingsTabsDropdownWrap');
  const formPanes = ['pane-photo', 'pane-infos', 'pane-securite'];

  function closeMobileSettingsDropdown() {
    tabsNav.classList.remove('is-open');
    if (mobileSettingsTrigger) {
      mobileSettingsTrigger.setAttribute('aria-expanded', 'false');
      mobileSettingsTrigger.classList.remove('is-open');
    }
  }

  if (mobileSettingsTrigger) {
    mobileSettingsTrigger.addEventListener('click', (e) => {
      e.stopPropagation();
      const willOpen = !tabsNav.classList.contains('is-open');
      tabsNav.classList.toggle('is-open', willOpen);
      mobileSettingsTrigger.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
      mobileSettingsTrigger.classList.toggle('is-open', willOpen);
    });
  }

  document.addEventListener('click', (e) => {
    if (settingsDropdownWrap && !e.target.closest('#settingsTabsDropdownWrap')) {
      closeMobileSettingsDropdown();
    }
  });

  function activateSettingsPane(paneId) {
    hideToast();
    tabBtns.forEach(btn => {
      const isMatch = btn.getAttribute('data-settings-pane') === paneId;
      btn.classList.toggle('active', isMatch);
      btn.setAttribute('aria-selected', isMatch ? 'true' : 'false');
      if (isMatch && mobileSettingsLabel) {
        const spanEl = btn.querySelector('span');
        if (spanEl) mobileSettingsLabel.textContent = spanEl.textContent.trim();
      }
    });

    panes.forEach(pane => {
      const isMatch = pane.getAttribute('data-settings-pane-content') === paneId;
      pane.classList.toggle('active', isMatch);
    });

    if (formActionsBar) {
      formActionsBar.style.display = formPanes.includes(paneId) ? '' : 'none';
    }

    closeMobileSettingsDropdown();
  }

  tabsNav.addEventListener('click', (e) => {
    const btn = e.target.closest('.settings-tab-btn[data-settings-pane]');
    if (!btn) return;
    const paneId = btn.getAttribute('data-settings-pane');
    if (paneId) activateSettingsPane(paneId);
  });

  // Si un champ requis caché dans un autre onglet est invalide, basculer automatiquement dessus
  if (settingsForm) {
    settingsForm.addEventListener('invalid', (e) => {
      const parentPane = e.target && e.target.closest ? e.target.closest('.settings-pane[data-settings-pane-content]') : null;
      if (parentPane) {
        const paneId = parentPane.getAttribute('data-settings-pane-content');
        if (paneId) activateSettingsPane(paneId);
      }
    }, true);
  }

  activateSettingsPane('pane-photo');
}




