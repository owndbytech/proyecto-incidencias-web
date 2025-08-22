// =================================================================
// 1. FUNCIONES DE AYUDA (HELPERS)
// =================================================================
const $ = (s) => document.querySelector(s);

const msg = (t, ok = true) => {
  const p = $('#formMsg');
  p.textContent = t;
  p.className = ok ? 'ok' : 'err';
};

const populateSelect = (selectId, items, valueField = 'id', textField = 'nombre') => {
  const select = $(selectId);
  select.innerHTML = `<option value="">--Selecciona--</option>`;
  for (const item of items) {
    const option = document.createElement('option');
    option.value = item[valueField];
    option.textContent = item[textField];
    select.appendChild(option);
  }
};

// =================================================================
// 2. LÓGICA DE LA APLICACIÓN
// =================================================================
let user = null;
let map, cluster, markers = [];
let catalogs = {};

// --- FUNCIONES DE USUARIO ---
function handleCredentialResponse(response) {
  const id_token = response.credential;
  const userObject = JSON.parse(atob(id_token.split('.')[1]));
  
  fetch(`${window.API_BASE}/register_google.php`, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({
      google_id: userObject.sub,
      email: userObject.email,
      nombre: userObject.name
    })
  })
  .then(res => res.json())
  .then(data => {
    if (data.ok) {
      location.reload();
    } else {
      alert('Error en el registro: ' + data.error);
    }
  });
}

function updateUIBasedOnLoginStatus() {
  const userInfoDiv = $('#user-info');
  const welcomePanel = $('#welcomePanel');
  const formPanel = $('#formPanel');
  
  welcomePanel.style.display = 'block';

  if (user) {
    $('#welcomeTitle').textContent = `¡Hola, ${user.nombre}!`;
    $('#welcomeMessage').textContent = `Tu rol es: ${user.rol}. Ya puedes reportar una incidencia.`;
    userInfoDiv.innerHTML = `<button onclick="google.accounts.id.disableAutoSelect(); location.href='/incidencias/api/logout.php';">Cerrar Sesión</button>`;
    formPanel.style.display = 'block';
  } else {
    $('#welcomeTitle').textContent = 'Bienvenido al Sistema de Incidencias';
    $('#welcomeMessage').textContent = 'Para reportar una incidencia, por favor, inicia sesión con tu cuenta de Google.';
    userInfoDiv.innerHTML = '';
    formPanel.style.display = 'none';

    google.accounts.id.initialize({
      client_id: '1074360073115-3ri9ns2vla6i0frajolteos2moaq7jb0.apps.googleusercontent.com', // ¡RECUERDA CAMBIAR ESTO POR TU PROPIO ID DE CLIENTE!
      callback: handleCredentialResponse
    });
    google.accounts.id.renderButton(userInfoDiv, { theme: "outline", size: "large" });
    google.accounts.id.prompt();
  }
}

// --- FUNCIONES DEL MAPA Y DATOS ---
const iconByType = (type) => {
  const map = {
    'Accidente de tránsito': '🚑', 'Bache en la vía': '🕳️', 'Fallo de alumbrado': '💡',
    'Acto de delincuencia': '🚨', 'Incendio': '🔥', 'Inundación': '🌊', 'Otro': '📍'
  };
  const html = map[type] || '📍';
  return L.divIcon({ html: `<div class="em">${html}</div>`, className: 'em-ic', iconSize: [24, 24] });
};

function initMap() {
  map = L.map('map').setView([18.4861, -69.9312], 11);
  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '&copy; OpenStreetMap'
  }).addTo(map);
  cluster = L.markerClusterGroup();
  map.addLayer(cluster);
  map.on('click', (e) => {
    const { lat, lng } = e.latlng;
    $('#lat').value = lat.toFixed(6);
    $('#lng').value = lng.toFixed(6);
  });
}

async function fetchIncidents(params = {}) {
  const q = new URLSearchParams(params).toString();
  const url = `${window.API_BASE}/list_incidents.php${q ? ('?' + q) : ''}`;
  const r = await fetch(url);
  const data = await r.json();
  if (!data.ok) throw new Error(data.error || 'Error listando incidencias');
  return data.items;
}

async function fetchCatalogs() {
  const url = `${window.API_BASE}/get_catalogs.php`;
  const r = await fetch(url);
  const data = await r.json();
  if (!data.ok) throw new Error(data.error || 'Error cargando los catálogos');
  return data.data;
}

function renderMarkers(items) {
  cluster.clearLayers();
  markers = [];
  items.forEach(it => {
    const tipoNombre = catalogs.tipos_incidencia?.find(t => t.id == it.tipo_id)?.nombre || 'Otro';
    const m = L.marker([it.latitud, it.longitud], { icon: iconByType(tipoNombre) });
    m.on('click', () => openModal(it));
    cluster.addLayer(m);
    markers.push(m);
  });
}

// --- FUNCIONES PARA COMENTARIOS Y CORRECCIONES ---
async function fetchComments(incidentId) {
  const res = await fetch(`${window.API_BASE}/manage_comments.php?incident_id=${incidentId}`);
  const data = await res.json();
  if (!data.ok) return [];
  return data.items;
}

function renderComments(comments) {
  const list = $('#mCommentsList');
  if (comments.length === 0) {
    list.innerHTML = '<p class="comment-empty">No hay comentarios. ¡Sé el primero!</p>';
    return;
  }
  list.innerHTML = comments.map(c => `
    <div class="comment">
      <strong>${c.usuario_nombre}</strong> <small>${new Date(c.fecha_comentario).toLocaleString('es-DO')}</small>
      <p>${c.comentario}</p>
    </div>
  `).join('');
}

async function openModal(it) {
  $('#mTitle').textContent = it.titulo;
  $('#mDate').textContent = `Ocurrió el: ${new Date(it.fecha_ocurrencia).toLocaleString('es-DO')}`;
  const tipoNombre = catalogs.tipos_incidencia?.find(t => t.id == it.tipo_id)?.nombre || '(desconocido)';
  const provinciaNombre = catalogs.provincias?.find(p => p.id == it.provincia_id)?.nombre || '(desconocida)';
  $('#mType').textContent = tipoNombre;
  $('#mDesc').textContent = it.descripcion;
  $('#mAddr').textContent = `${provinciaNombre}`;
  const cont = $('#mPhotos');
  cont.innerHTML = '';
  (it.photos || []).forEach(p => {
    const img = document.createElement('img');
    img.src = p;
    img.loading = 'lazy';
    cont.appendChild(img);
  });
  
  document.getElementById('incidentModal').showModal();

  renderComments(await fetchComments(it.id));

  const commentForm = $('#commentForm');
  const commentMsg = $('#commentMsg');
  commentMsg.textContent = '';
  
  if (user) { commentForm.style.display = 'block'; } 
  else { commentForm.style.display = 'none'; }
  
  commentForm.onsubmit = async (e) => {
    e.preventDefault();
    if (!user) { commentMsg.textContent = 'Debes iniciar sesión para comentar.'; return; }
    const fd = new FormData(commentForm);
    const comentario = fd.get('comentario').trim();
    if (!comentario) return;
    try {
      const res = await fetch(`${window.API_BASE}/manage_comments.php?incident_id=${it.id}`, {
        method: 'POST', headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ comentario })
      });
      const data = await res.json();
      if (!data.ok) throw new Error(data.error);
      commentForm.reset();
      renderComments(await fetchComments(it.id));
    } catch (err) { commentMsg.textContent = 'Error: ' + err.message; }
  };

  // Lógica para el formulario de correcciones
  const correctionContainer = $('#correctionContainer');
  const correctionBtn = $('#toggleCorrectionBtn');
  const correctionForm = $('#correctionForm');
  const correctionMsg = $('#correctionMsg');
  
  if (user) { correctionBtn.style.display = 'block'; }
  else { correctionBtn.style.display = 'none'; }

  correctionContainer.style.display = 'none';
  correctionMsg.textContent = '';
  
  correctionBtn.onclick = () => {
    correctionContainer.style.display = correctionContainer.style.display === 'none' ? 'block' : 'none';
  };

  correctionForm.onsubmit = async (e) => {
    e.preventDefault();
    const fd = new FormData(correctionForm);
    const campo_corregir = fd.get('campo_corregir');
    const valor_sugerido = fd.get('valor_sugerido').trim();
    if (!valor_sugerido) { correctionMsg.textContent = 'El nuevo valor no puede estar vacío.'; return; }
    correctionMsg.textContent = 'Enviando...';
    try {
      const res = await fetch(`${window.API_BASE}/suggest_correction.php`, {
        method: 'POST', headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ incident_id: it.id, campo_corregir, valor_sugerido })
      });
      const data = await res.json();
      if (!data.ok) throw new Error(data.error);
      correctionMsg.textContent = data.message;
      correctionForm.reset();
      correctionContainer.style.display = 'none';
    } catch (err) { correctionMsg.textContent = 'Error: ' + err.message; }
  };
}

// =================================================================
// 3. EVENT LISTENERS Y EJECUCIÓN INICIAL
// =================================================================
document.addEventListener('DOMContentLoaded', async () => {
  try {
    const res = await fetch(`${window.API_BASE}/get_user_status.php`);
    const status = await res.json();
    if (status.loggedIn) { user = status.user; }
  } catch (e) { console.error("Error verificando sesión:", e); }

  updateUIBasedOnLoginStatus();
  initMap();

  try {
    const [items, catalogData] = await Promise.all([
      fetchIncidents(),
      fetchCatalogs()
    ]);
    catalogs = catalogData;
    renderMarkers(items);

    populateSelect('#incidentForm [name="provincia_id"]', catalogs.provincias);
    populateSelect('#incidentForm [name="tipo_id"]', catalogs.tipos_incidencia);
    populateSelect('#filterProvincia', catalogs.provincias);
    populateSelect('#filterTipo', catalogs.tipos_incidencia);

    const provinciaSelect = $('#incidentForm [name="provincia_id"]');
    const municipioSelect = $('#incidentForm [name="municipio_id"]');
    const barrioSelect = $('#incidentForm [name="barrio_id"]');

    provinciaSelect.addEventListener('change', () => {
      const provinciaId = parseInt(provinciaSelect.value);
      const municipiosFiltrados = catalogs.municipios.filter(m => m.provincia_id == provinciaId);
      populateSelect('[name="municipio_id"]', municipiosFiltrados);
      barrioSelect.innerHTML = '<option value="">-- Opcional --</option>';
    });

    municipioSelect.addEventListener('change', () => {
      const municipioId = parseInt(municipioSelect.value);
      const barriosFiltrados = catalogs.barrios.filter(b => b.municipio_id == municipioId);
      populateSelect('[name="barrio_id"]', barriosFiltrados);
    });
  } catch (e) {
    console.error(e);
    alert('No se pudo cargar la información inicial. ' + e.message);
  }
});

$('#closeModal').addEventListener('click', () => document.getElementById('incidentModal').close());

$('#applyFilters').addEventListener('click', async () => {
  msg('Aplicando filtros...', true);
  try {
    const params = {
      periodo: $('#filterPeriodo').value,
      provincia_id: $('#filterProvincia').value,
      tipo_id: $('#filterTipo').value,
      titulo: $('#filterTitulo').value.trim()
    };
    Object.keys(params).forEach(k => { if (!params[k]) delete params[k]; });
    const items = await fetchIncidents(params);
    renderMarkers(items);
    msg(items.length + ' incidencias encontradas.', true);
  } catch (err) { msg('Error al aplicar filtros: ' + err.message, false); }
});

$('#incidentForm').addEventListener('submit', async (e) => {
  e.preventDefault();
  if (!user) { msg('Debes iniciar sesión para reportar una incidencia.', false); return; }
  const form = e.currentTarget;
  const fd = new FormData(form);
  if (!fd.get('titulo')?.trim()) return msg('Título es obligatorio', false);
  if (!fd.get('descripcion')?.trim()) return msg('Descripción es obligatoria', false);
  if (!fd.get('latitud') || !fd.get('longitud')) return msg('Selecciona coordenadas en el mapa', false);
  fd.append('usuario_id', user.id);
  msg('Guardando...', true);
  try {
    const res = await fetch(`${window.API_BASE}/create_incident.php`, { method: 'POST', body: fd });
    const data = await res.json();
    if (!data.ok) throw new Error(data.error || 'Error guardando');
    msg('¡Incidencia registrada! ID: ' + data.id, true);
    const newIncidents = await fetchIncidents();
    renderMarkers(newIncidents);
    form.reset();
    $('#incidentForm [name="municipio_id"]').innerHTML = '<option value="">--Selecciona--</option>';
    $('#incidentForm [name="barrio_id"]').innerHTML = '<option value="">-- Opcional --</option>';
  } catch (err) { msg(err.message, false); }
});