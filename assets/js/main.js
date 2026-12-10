console.log('HMPWK System Loaded');

// filter anggota departemen Halaman Tentang
document.addEventListener('DOMContentLoaded', function() {
  const anggotaSection = document.getElementById('struktur');
  if (anggotaSection) {
    const filterBtns = anggotaSection.querySelectorAll('.dept-filter-btn');
    const cards = anggotaSection.querySelectorAll('.anggota-card');

    filterBtns.forEach(function(btn) {
      btn.addEventListener('click', function() {
        filterBtns.forEach(function(b) { b.classList.remove('active'); });
        btn.classList.add('active');

        const dept = btn.getAttribute('data-dept') || 'all';

        cards.forEach(function(card) {
          const cardDept = card.getAttribute('data-departemen') || '';
          if (dept === 'all' || cardDept === dept) {
            card.style.display = '';
          } else {
            card.style.display = 'none';
          }
        });
      });
    });
  }

  // filter proker departemen Halaman Tentang
  const prokerSection = document.getElementById('proker');
  if (prokerSection) {
    const prokerFilterBtns = prokerSection.querySelectorAll('.proker-filter-btn');
    const prokerCards = prokerSection.querySelectorAll('.proker-card');

    prokerFilterBtns.forEach(function(btn) {
      btn.addEventListener('click', function() {
        prokerFilterBtns.forEach(function(b) { b.classList.remove('active'); });
        btn.classList.add('active');

        const dept = btn.getAttribute('data-dept') || 'all';

        prokerCards.forEach(function(card) {
          const cardDept = card.getAttribute('data-departemen') || '';
          if (dept === 'all' || cardDept === dept) {
            card.style.display = '';
          } else {
            card.style.display = 'none';
          }
        });
      });
    });
  }
  // Switch Informasi Kabinet via Dropdown di Halaman Tentang
  const selectKabinet = document.getElementById('selectKabinet');
  if (selectKabinet) {
    const kabinetImg = document.getElementById('kabinetImg');
    const kabinetNama = document.getElementById('kabinetNama');
    const kabinetDeskripsi = document.getElementById('kabinetDeskripsi');

    selectKabinet.addEventListener('change', function() {
      const opt = selectKabinet.options[selectKabinet.selectedIndex];
      if (!opt) return;

      const nama = opt.getAttribute('data-nama') || '';
      const deskripsi = opt.getAttribute('data-deskripsi') || '';
      const gambar = opt.getAttribute('data-gambar') || '../../assets/image/logo_hmpwk.jpg';

      if (kabinetImg) {
        kabinetImg.src = gambar;
        kabinetImg.alt = nama;
      }
      if (kabinetNama) {
        kabinetNama.textContent = nama;
      }
      if (kabinetDeskripsi) {
        // Render line breaks safely without HTML injection
        kabinetDeskripsi.textContent = '';
        const lines = deskripsi.split(/\r?\n/);
        lines.forEach(function(line, i) {
          kabinetDeskripsi.appendChild(document.createTextNode(line));
          if (i < lines.length - 1) {
            kabinetDeskripsi.appendChild(document.createElement('br'));
          }
        });
      }
    });
  }
});

// Toggle Show/Hide Password
document.addEventListener('DOMContentLoaded', function() {
  const toggleBtns = document.querySelectorAll('.auth-toggle-pwd');
  toggleBtns.forEach(function(btn) {
    btn.addEventListener('click', function() {
      const wrapper = btn.closest('.auth-input-wrapper');
      if (!wrapper) return;
      const pwdInput = wrapper.querySelector('input');
      const pwdIcon = btn.querySelector('i');
      if (pwdInput) {
        const isPassword = pwdInput.getAttribute('type') === 'password';
        pwdInput.setAttribute('type', isPassword ? 'text' : 'password');
        if (pwdIcon) {
          pwdIcon.classList.toggle('fa-eye', !isPassword);
          pwdIcon.classList.toggle('fa-eye-slash', isPassword);
        }
      }
    });
  });
});

// Lightbox / Pop-up Galeri Halaman Tentang
document.addEventListener('DOMContentLoaded', function() {
  const galeriModal = document.getElementById('galeriModal');
  if (!galeriModal) return;

  const galeriItems = Array.from(document.querySelectorAll('#galeriGrid .galeri-item'));
  if (galeriItems.length === 0) return;

  const modalImg = document.getElementById('galeriModalImg');
  const modalCaption = document.getElementById('galeriModalCaption');
  const modalDate = document.getElementById('galeriModalDate');
  const modalCounter = document.getElementById('galeriModalCounter');
  const btnClose = document.getElementById('galeriModalClose');
  const btnPrev = document.getElementById('galeriModalPrev');
  const btnNext = document.getElementById('galeriModalNext');
  const backdrop = galeriModal.querySelector('.galeri-modal-backdrop');

  let currentIndex = 0;
  let previousBodyOverflow = '';

  function updateModal(index, animate = false) {
    if (index < 0) {
      index = galeriItems.length - 1;
    } else if (index >= galeriItems.length) {
      index = 0;
    }
    currentIndex = index;

    const item = galeriItems[currentIndex];
    const src = item.getAttribute('data-src') || '';
    const caption = item.getAttribute('data-caption') || '';
    const date = item.getAttribute('data-date') || '';

    if (animate && modalImg) {
      modalImg.classList.add('fade-out');
      setTimeout(function() {
        modalImg.src = src;
        modalImg.alt = caption || 'Foto Galeri';
        modalImg.onload = function() {
          modalImg.classList.remove('fade-out');
        };
      }, 150);
    } else if (modalImg) {
      modalImg.src = src;
      modalImg.alt = caption || 'Foto Galeri';
    }

    if (modalCaption) {
      modalCaption.textContent = caption;
    }
    if (modalDate) {
      modalDate.textContent = date;
    }
    if (modalCounter) {
      modalCounter.textContent = (currentIndex + 1) + ' / ' + galeriItems.length;
    }

    if (galeriItems.length <= 1) {
      if (btnPrev) btnPrev.style.display = 'none';
      if (btnNext) btnNext.style.display = 'none';
    } else {
      if (btnPrev) btnPrev.style.display = '';
      if (btnNext) btnNext.style.display = '';
    }
  }

  function openModal(index) {
    previousBodyOverflow = document.body.style.overflow;
    document.body.style.overflow = 'hidden';
    updateModal(index, false);
    galeriModal.classList.add('active');
    galeriModal.setAttribute('aria-hidden', 'false');
  }

  function closeModal() {
    galeriModal.classList.remove('active');
    galeriModal.setAttribute('aria-hidden', 'true');
    document.body.style.overflow = previousBodyOverflow;
  }

  function nextImage() {
    updateModal(currentIndex + 1, true);
  }

  function prevImage() {
    updateModal(currentIndex - 1, true);
  }

  // Klik atau Enter pada item galeri
  galeriItems.forEach(function(item, idx) {
    item.addEventListener('click', function(e) {
      e.preventDefault();
      openModal(idx);
    });

    item.addEventListener('keydown', function(e) {
      if (e.key === 'Enter' || e.key === ' ') {
        e.preventDefault();
        openModal(idx);
      }
    });
  });

  // Tombol navigasi & close
  if (btnClose) btnClose.addEventListener('click', closeModal);
  if (btnPrev) btnPrev.addEventListener('click', function(e) {
    e.stopPropagation();
    prevImage();
  });
  if (btnNext) btnNext.addEventListener('click', function(e) {
    e.stopPropagation();
    nextImage();
  });
  if (backdrop) backdrop.addEventListener('click', closeModal);

  // Keyboard navigation
  document.addEventListener('keydown', function(e) {
    if (!galeriModal.classList.contains('active')) return;

    if (e.key === 'Escape') {
      closeModal();
    } else if (e.key === 'ArrowLeft') {
      prevImage();
    } else if (e.key === 'ArrowRight') {
      nextImage();
    }
  });

  // Touch Swipe Gesture untuk Mobile
  let touchStartX = 0;
  let touchStartY = 0;
  let touchEndX = 0;
  let touchEndY = 0;

  galeriModal.addEventListener('touchstart', function(e) {
    if (e.changedTouches && e.changedTouches.length > 0) {
      touchStartX = e.changedTouches[0].clientX;
      touchStartY = e.changedTouches[0].clientY;
    }
  }, { passive: true });

  galeriModal.addEventListener('touchend', function(e) {
    if (e.changedTouches && e.changedTouches.length > 0) {
      touchEndX = e.changedTouches[0].clientX;
      touchEndY = e.changedTouches[0].clientY;
      handleSwipe();
    }
  }, { passive: true });

  function handleSwipe() {
    const diffX = touchEndX - touchStartX;
    const diffY = touchEndY - touchStartY;
    // Minimal pergeseran 40px dan dominan horizontal
    if (Math.abs(diffX) > Math.abs(diffY) && Math.abs(diffX) > 40) {
      if (diffX < 0) {
        nextImage(); // Swipe kiri -> foto berikutnya
      } else {
        prevImage(); // Swipe kanan -> foto sebelumnya
      }
    }
  }
});