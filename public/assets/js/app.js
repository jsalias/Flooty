/* =========================================================
   BÚSQUEDA ROBUSTA
   Funciona desde:
   - index.php
   - listing.php
   - cualquier página dentro del mismo directorio
========================================================= */
function goToListings(e) {
  try {
    if (e && typeof e.preventDefault === 'function') {
      e.preventDefault();
    }

    const qEl = document.querySelector('#q');
    const cityEl = document.querySelector('#city');

    const q = qEl ? qEl.value.trim() : '';
    const city = cityEl ? cityEl.value.trim() : '';

    // Directorio actual (ej: /footy/public/)
    const dir = window.location.pathname.replace(/[^/]*$/, '');
    const base = window.location.origin + dir;

    // Siempre apuntamos a listings.php
    const url = new URL('listings.php', base);

    if (q) url.searchParams.set('q', q);
    if (city) url.searchParams.set('city', city);

    window.location.href = url.toString();
    return false;
  } catch (err) {
    // fallback: no romper navegación
    return true;
  }
}


/* =========================================================
   PREVISUALIZACIÓN DE IMÁGENES
   Usado en crear / editar anuncio
========================================================= */
function previewImages(input) {
  const container = document.querySelector('#preview');
  if (!container || !input || !input.files) return;

  container.innerHTML = '';

  Array.from(input.files).forEach(file => {
    const img = document.createElement('img');

    img.style.width = '90px';
    img.style.height = '90px';
    img.style.objectFit = 'cover';
    img.style.borderRadius = '12px';
    img.style.marginRight = '8px';

    const objectUrl = URL.createObjectURL(file);
    img.src = objectUrl;

    // Liberar memoria cuando cargó
    img.addEventListener(
      'load',
      () => URL.revokeObjectURL(objectUrl),
      { once: true }
    );

    container.appendChild(img);
  });
}


/* =========================================================
   SAFE GUARD
   Este archivo NO:
   - hace fetch
   - modifica innerHTML de grids
   - re-renderiza cards
   - toca anuncios
========================================================= */
