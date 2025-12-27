// Búsqueda robusta (funciona desde index.php, listing.php, etc.)
function goToListings() {
  const qEl = document.querySelector('#q');
  const cityEl = document.querySelector('#city');
  const q = qEl ? qEl.value.trim() : '';
  const city = cityEl ? cityEl.value.trim() : '';

  // Saca el archivo actual y se queda con el directorio (/footy/public/)
  const dir = window.location.pathname.replace(/[^/]*$/, '');
  const base = window.location.origin + dir;

  // Siempre apunta a listings.php en el mismo directorio
  const url = new URL('listings.php', base);

  if (q) url.searchParams.set('q', q);
  if (city) url.searchParams.set('city', city);

  window.location.href = url.toString();
}


// Previsualización de imágenes en crear anuncio
function previewImages(input){
  const c = document.querySelector('#preview');
  c.innerHTML='';
  [...input.files].forEach(f=>{
    const img = document.createElement('img');
    img.style.width='90px'; img.style.height='90px'; img.style.objectFit='cover'; img.style.borderRadius='12px'; img.style.marginRight='8px';
    img.src = URL.createObjectURL(f); c.appendChild(img);
  })
}
