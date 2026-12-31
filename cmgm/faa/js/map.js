'use strict';

const map = L.map('map').setView([39, -98], 4);
L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
  maxZoom: 19,
  attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
}).addTo(map);

const form = document.querySelector('#search');
const fields = form.elements;
const statusLine = document.querySelector('#status');
const results = document.querySelector('#results');
const layers = L.layerGroup().addTo(map);

let request;
const preloads = new Map();

function preloadCase(asn) {
  if (!preloads.has(asn)) {
    const pending = fetch('proxy/preload.php', {
      method: 'POST',
      body: new URLSearchParams({ asn })
    }).then(response => response.ok ? response.json() : null)
      .then(data => data?.name)
      .catch(() => null)
      .finally(() => preloads.delete(asn));
    preloads.set(asn, pending);
  }
  return preloads.get(asn);
}

map.on('click', ({ latlng }) => {
  fields.coords.value = latlng.lat.toFixed(6) + ', ' + latlng.lng.toFixed(6);
  form.requestSubmit();
});

async function fetchData(params, signal) {
  const response = await fetch('proxy/search.php?' + new URLSearchParams(params), { signal });
  const data = await response.json();
  if (!response.ok) throw new Error(data.error || 'FAA search failed.');
  return data;
}

function element(tag, text) {
  const node = document.createElement(tag);
  node.textContent = text;
  return node;
}

function showCase(item) {
  const name = item.name || item.asn;
  const date = (Number(item.submitted) ? 'Submitted ' : 'Received ') + item.date;
  const title = element('strong', name);
  const popupTitle = title.cloneNode(true);
  const button = document.createElement('button');
  const details = [item.structure, item.height != null ? Number(item.height) + ' ft AGL' : '', item.status]
    .filter(Boolean).join(' · ');
  button.append(title, element('small', details), element('small', date));
  if (name !== item.asn) button.append(element('small', item.asn));
  results.append(button);

  const popup = document.createElement('div');
  const link = element('a', 'View case ' + item.asn + ' ↗');
  link.href = '/faa/?asn=' + encodeURIComponent(item.asn);
  link.target = '_blank';
  link.rel = 'noopener';
  popup.append(popupTitle, element('div', details), element('div', date), link);
  const marker = L.circleMarker([item.lat, item.lon], {
    radius: 7, fillColor: '#0969ac', fillOpacity: 1, color: '#fff', weight: 2
  }).addTo(layers).bindPopup(popup).bindTooltip(element('span', name));
  marker.on('popupopen', async () => {
    if (Number(item.cached)) return;
    const updated = await preloadCase(item.asn);
    if (!updated || Number(item.cached)) return;
    item.cached = true;
    if (name === item.asn && updated !== name) button.append(element('small', item.asn));
    title.textContent = popupTitle.textContent = updated;
    marker.setTooltipContent(element('span', updated));
    if (marker.isPopupOpen()) marker.getPopup().update();
  });
  button.onclick = () => {
    map.panTo(marker.getLatLng(), { animate: false });
    marker.bringToFront().openPopup();
  };
}

form.addEventListener('submit', async event => {
  event.preventDefault();
  request?.abort();
  request = new AbortController();
  const { signal } = request;
  layers.clearLayers();
  results.replaceChildren();
  const parts = fields.coords.value.split(',').map(value => value.trim());
  const [lat, lon] = parts.map(Number);
  if (parts.length !== 2 || parts.some(value => !/^[+-]?(?:\d+\.?\d*|\.\d+)$/.test(value))
      || Math.abs(lat) > 90 || Math.abs(lon) > 180) {
    statusLine.textContent = 'Enter valid decimal coordinates, for example 37.77, -122.42.';
    return;
  }
  const { radius, from, to } = Object.fromEntries(new FormData(form));
  if (from > to) {
    statusLine.textContent = 'The start date must be on or before the end date.';
    return;
  }
  const circle = L.circle([lat, lon], {
    radius: radius * 1609.344, weight: 2, fillOpacity: 0.05, interactive: false
  }).addTo(layers);
  map.fitBounds(circle.getBounds(), { padding: [12, 12], maxZoom: 17 });
  statusLine.textContent = 'Searching FAA cases…';
  try {
    const { cases, limited } = await fetchData({ lat, lon, radius, from, to }, signal);
    if (signal.aborted) return;
    const summary = cases.length + (cases.length === 1 ? ' case' : ' cases') + ' within ' + radius + ' mi';
    statusLine.textContent = limited ? 'Showing the newest 1,000 cases. Narrow your search for more detail.' : summary;
    cases.forEach(showCase);
  } catch (error) {
    if (!signal.aborted) statusLine.textContent = error.message;
  }
});
