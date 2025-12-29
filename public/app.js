// Detectar la ruta base correcta
const getBasePath = () => {
  const path = window.location.pathname;
  // Si estamos en /curso/public/index.html, la base es /curso
  if (path.includes('/public/')) {
    return path.substring(0, path.indexOf('/public/'));
  }
  // Si estamos en /curso/public/, la base es /curso
  if (path.endsWith('/public/') || path.endsWith('/public')) {
    return path.substring(0, path.lastIndexOf('/public'));
  }
  // Por defecto, intentar ruta relativa
  return '';
};

const API = getBasePath() + "/api/news.php";

// Log para debugging
console.log('Ruta base detectada:', getBasePath());
console.log('URL de la API:', API);

const state = {
  all: [],
  filtered: [],
  category: "Todos",
  showList: false,
  loading: false,
};

const el = (q) => document.querySelector(q);
const cards = el("#cards");
const headlines = el("#headlines");
const updated = el("#updated");

function fmtDate(iso){
  try {
    const d = new Date(iso);
    if (isNaN(d.getTime())) return 'Fecha no disponible';
    return d.toLocaleDateString("es-ES", { day:"2-digit", month:"short", year:"numeric" });
  } catch(e) {
    return 'Fecha no disponible';
  }
}

function escapeHtml(text) {
  const div = document.createElement('div');
  div.textContent = text;
  return div.innerHTML;
}

function render(){
  if (!cards) return;
  
  const data = state.category==="Todos" ? state.all : state.all.filter(a => a.category===state.category);
  state.filtered = data;

  if (data.length === 0) {
    cards.innerHTML = `
      <div style="grid-column: 1 / -1; text-align: center; padding: 3rem; color: var(--muted);">
        <p style="font-size: 1.2rem; margin-bottom: 1rem;">No hay artículos disponibles</p>
        <p>Intenta actualizar o verifica la conexión con la API.</p>
      </div>
    `;
    if (headlines) headlines.innerHTML = '<li style="color: var(--muted);">No hay titulares disponibles</li>';
    return;
  }

  // tarjetas
  cards.innerHTML = data.map(a => {
    const imageUrl = a.image || 'data:image/svg+xml,%3Csvg xmlns="http://www.w3.org/2000/svg" width="400" height="225" viewBox="0 0 400 225"%3E%3Crect fill="%23ddd" width="400" height="225"/%3E%3Ctext fill="%23999" font-family="sans-serif" font-size="18" x="50%25" y="50%25" text-anchor="middle" dy=".3em"%3ESin imagen%3C/text%3E%3C/svg%3E';
    return `
    <article class="card">
      <div class="thumb">
        <img src="${escapeHtml(imageUrl)}" alt="${escapeHtml(a.title || '')}" 
             onerror="this.src='data:image/svg+xml,%3Csvg xmlns=\\'http://www.w3.org/2000/svg\\' width=\\'400\\' height=\\'225\\' viewBox=\\'0 0 400 225\\'%3E%3Crect fill=\\'%23ddd\\' width=\\'400\\' height=\\'225\\'/%3E%3Ctext fill=\\'%23999\\' font-family=\\'sans-serif\\' font-size=\\'18\\' x=\\'50%25\\' y=\\'50%25\\' text-anchor=\\'middle\\' dy=\\'.3em\\'%3ESin imagen%3C/text%3E%3C/svg%3E';">
        <span class="badge">${escapeHtml(a.category || 'Arquitectura')}</span>
      </div>
      <div class="body">
        <div class="meta">
          <span>${fmtDate(a.date)}</span>
          <span class="src">${escapeHtml(a.source || 'Desconocido')}</span>
        </div>
        <h3 class="title">${escapeHtml(a.title || '(Sin título)')}</h3>
        <p class="excerpt">${escapeHtml(a.excerpt || "Sin descripción disponible.")}</p>
      </div>
      <div class="actions-row">
        <a class="more" href="${escapeHtml(a.url || '#')}" target="_blank" rel="noopener">Leer más →</a>
      </div>
    </article>
  `;
  }).join("");

  // titulares
  if (headlines) {
    headlines.innerHTML = data.slice(0, 50).map(a => `
      <li>
        <a href="${escapeHtml(a.url || '#')}" target="_blank" rel="noopener">${escapeHtml(a.title || '(Sin título)')}</a>
        <div class="src">${escapeHtml(a.source || 'Desconocido')} · ${fmtDate(a.date)}</div>
      </li>
    `).join("");
  }
}

function showLoading() {
  if (!cards) return;
  state.loading = true;
  cards.innerHTML = `
    <div style="grid-column: 1 / -1; text-align: center; padding: 3rem; color: var(--muted);">
      <p style="font-size: 1.2rem;">Cargando noticias...</p>
    </div>
  `;
  if (updated) updated.textContent = "Cargando...";
}

async function load(refresh=false){
  showLoading();
  try{
    const url = refresh ? `${API}?refresh=1` : API;
    console.log('Cargando desde:', url);
    
    const res = await fetch(url, { 
      cache: "no-cache",
      method: 'GET',
      headers: {
        'Accept': 'application/json'
      }
    });
    
    if (!res.ok) {
      const errorText = await res.text();
      throw new Error(`HTTP error! status: ${res.status} - ${errorText.substring(0, 100)}`);
    }
    
    const json = await res.json();
    console.log('Datos recibidos:', json);
    
    state.all = json.articles || [];
    state.loading = false;
    
    if (updated) {
      updated.textContent = `Actualizado: ${fmtDate(json.updated_at || new Date().toISOString())} — ${state.all.length} artículos`;
    }
    render();
  }catch(e){
    state.loading = false;
    console.error('Error loading news:', e);
    if (updated) updated.textContent = "Error al cargar el feed. Verifica la consola para más detalles.";
    if (cards) {
      cards.innerHTML = `
        <div style="grid-column: 1 / -1; text-align: center; padding: 3rem; color: #dc2626;">
          <p style="font-size: 1.2rem; margin-bottom: 1rem;">Error al cargar las noticias</p>
          <p style="margin-bottom: 1rem; font-size: 0.9rem; color: #666;">${escapeHtml(e.message || 'Error desconocido')}</p>
          <p style="margin-bottom: 1rem; font-size: 0.85rem; color: #888;">URL intentada: ${escapeHtml(API)}</p>
          <button onclick="load(true)" style="padding: 10px 20px; background: var(--accent); color: white; border: none; border-radius: 8px; cursor: pointer; font-size: 14px;">
            🔄 Reintentar
          </button>
        </div>
      `;
    }
  }
}

// Hacer load accesible globalmente para el botón de reintentar
window.load = load;

// Esperar a que el DOM esté listo
document.addEventListener('DOMContentLoaded', function() {
  // Filtros UI
  document.querySelectorAll(".chip").forEach(btn=>{
    btn.addEventListener("click", ()=>{
      document.querySelectorAll(".chip").forEach(b=>b.classList.remove("active"));
      btn.classList.add("active");
      state.category = btn.dataset.cat;
      render();
    });
  });

  // Acciones
  const btnRefresh = el("#btnRefresh");
  const btnToggleList = el("#btnToggleList");
  
  if (btnRefresh) {
    btnRefresh.addEventListener("click", ()=>load(true));
  }
  
  if (btnToggleList) {
    btnToggleList.addEventListener("click", ()=>{
      state.showList = !state.showList;
      const sidebar = el("#sidebar");
      if (sidebar) {
        sidebar.classList.toggle("hidden", !state.showList);
      }
    });
  }

  // Cargar datos iniciales
  load();
});

