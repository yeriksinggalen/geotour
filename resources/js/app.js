import L from 'leaflet';
import Hls from 'hls.js';

window.L = L;

// Fix default Leaflet marker icons when bundled with Vite
import markerIcon2x from 'leaflet/dist/images/marker-icon-2x.png';
import markerIcon from 'leaflet/dist/images/marker-icon.png';
import markerShadow from 'leaflet/dist/images/marker-shadow.png';

delete L.Icon.Default.prototype._getIconUrl;
L.Icon.Default.mergeOptions({
    iconRetinaUrl: markerIcon2x,
    iconUrl: markerIcon,
    shadowUrl: markerShadow,
});

document.addEventListener('DOMContentLoaded', () => {
    // 0. Responsive Header Navigation (inline on wide viewports, popover on narrow)
    initResponsiveNavbar();

    // 1. Password visibility toggle
    document.querySelectorAll('[data-toggle-password]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const targetId = btn.getAttribute('data-toggle-password');
            const input = document.getElementById(targetId);
            if (!input) return;

            const isPassword = input.type === 'password';
            input.type = isPassword ? 'text' : 'password';
            btn.setAttribute('aria-pressed', String(isPassword));
            btn.textContent = isPassword ? 'Sembunyikan' : 'Tampilkan';
        });
    });

    // 2. Demo account quick-fill buttons on login page
    document.querySelectorAll('[data-demo-email]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const emailInput = document.getElementById('email');
            const passwordInput = document.getElementById('password');
            if (emailInput && passwordInput) {
                emailInput.value = btn.getAttribute('data-demo-email') || '';
                passwordInput.value = btn.getAttribute('data-demo-password') || 'password';
                emailInput.focus();
            }
        });
    });

    // 3. Print button trigger (CSP-safe)
    document.querySelectorAll('[data-print-trigger]').forEach((btn) => {
        btn.addEventListener('click', () => window.print());
    });

    // 4. Native <dialog> confirmation handler for critical forms
    const confirmDialog = document.getElementById('geotour-confirm-dialog');
    const confirmTitle = document.getElementById('confirm-dialog-title');
    const confirmBody = document.getElementById('confirm-dialog-body');
    let pendingForm = null;

    if (confirmDialog) {
        document.querySelectorAll('form[data-confirm]').forEach((form) => {
            form.addEventListener('submit', (e) => {
                if (form.dataset.confirmed === 'true') {
                    return;
                }
                e.preventDefault();
                pendingForm = form;
                if (confirmTitle) {
                    confirmTitle.textContent = form.getAttribute('data-confirm-title') || 'Konfirmasi Aksi';
                }
                if (confirmBody) {
                    confirmBody.textContent = form.getAttribute('data-confirm') || 'Lanjutkan proses ini?';
                }
                confirmDialog.showModal();
            });
        });

        confirmDialog.addEventListener('close', () => {
            const action = confirmDialog.returnValue;
            confirmDialog.returnValue = '';
            if (action === 'confirm' && pendingForm) {
                pendingForm.dataset.confirmed = 'true';
                pendingForm.requestSubmit();
            }
            pendingForm = null;
        });
    }

    // 5. WebGIS Map initialization when present
    const mapEl = document.getElementById('webgis-map');
    if (mapEl) {
        initWebGisMap(mapEl);
    }

    // 6. Interactive GeoJSON Coordinate Picker on destination detail
    const pickerEl = document.getElementById('feature-picker-map');
    if (pickerEl) {
        initFeaturePickerMap(pickerEl);
    }

    // 7. AHP Pairwise live preview
    const ahpPreviewBtn = document.getElementById('ahp-preview-btn');
    if (ahpPreviewBtn) {
        initAhpPreview(ahpPreviewBtn);
    }

    // 8. Cascading destination -> child select filter (analysis run / plan)
    initCascadingSelects();

    // 9. Live CCTV snapshot auto-refresh & provider form toggle
    initCctvFeeds();

    // 10. Mark individual notifications read when clicked
    initNotificationReadTracking();
});

function initResponsiveNavbar() {
    const sidebar = document.getElementById('app-sidebar');
    const openBtn = document.getElementById('sidebar-open-btn');
    if (!sidebar) return;

    const mq = window.matchMedia('(min-width: 1024px)');

    const syncSidebarMode = () => {
        if (mq.matches) {
            if (sidebar.matches(':popover-open')) {
                sidebar.hidePopover();
            }
            sidebar.removeAttribute('popover');
            sidebar.removeAttribute('role');
            openBtn?.setAttribute('aria-expanded', 'false');
        } else {
            sidebar.setAttribute('popover', 'auto');
            sidebar.setAttribute('role', 'dialog');
        }
    };

    sidebar.addEventListener('toggle', (event) => {
        openBtn?.setAttribute('aria-expanded', String(event.newState === 'open'));
    });

    syncSidebarMode();
    mq.addEventListener('change', syncSidebarMode);
}

function initFeaturePickerMap(pickerEl) {
    const lat = parseFloat(pickerEl.dataset.lat || '-7.95');
    const lng = parseFloat(pickerEl.dataset.lng || '113.55');
    const typeSelect = document.getElementById('feat-type');
    const geometryTextarea = document.getElementById('geometry_raw');
    const clearBtn = document.getElementById('picker-clear-btn');
    const hintEl = document.getElementById('picker-mode-hint');

    if (!geometryTextarea) return;

    const map = L.map(pickerEl, { zoomControl: true }).setView([lat, lng], 12);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap',
        maxZoom: 19,
    }).addTo(map);

    let vertices = [];
    let previewLayer = L.layerGroup().addTo(map);

    const isPolygonType = () => ['boundary', 'conservation_zone', 'buffer_zone'].includes(typeSelect?.value || '');
    const isLineType = () => (typeSelect?.value || '') === 'access_road';

    const updateHint = () => {
        if (!hintEl) return;
        if (isPolygonType()) {
            hintEl.textContent = `Mode Poligon: klik minimal 3 titik (${vertices.length} titik dipilih).`;
        } else if (isLineType()) {
            hintEl.textContent = `Mode Jalur Garis: klik minimal 2 titik (${vertices.length} titik dipilih).`;
        } else {
            hintEl.textContent = 'Mode Titik: klik peta untuk menentukan lokasi [lon, lat].';
        }
    };

    const syncGeometry = () => {
        previewLayer.clearLayers();

        if (vertices.length === 0) {
            updateHint();
            return;
        }

        vertices.forEach((v) => {
            L.circleMarker([v[1], v[0]], {
                radius: 5,
                color: '#D66A22',
                fillColor: '#FFF4E9',
                fillOpacity: 1,
                weight: 2,
            }).addTo(previewLayer);
        });

        let geojson = null;
        if (isPolygonType()) {
            if (vertices.length >= 3) {
                const ring = [...vertices, vertices[0]];
                geojson = { type: 'Polygon', coordinates: [ring] };
                L.polygon(ring.map((p) => [p[1], p[0]]), { color: '#D66A22', weight: 2, fillOpacity: 0.2 }).addTo(previewLayer);
            }
        } else if (isLineType()) {
            if (vertices.length >= 2) {
                geojson = { type: 'LineString', coordinates: vertices };
                L.polyline(vertices.map((p) => [p[1], p[0]]), { color: '#2563EB', weight: 3 }).addTo(previewLayer);
            }
        } else {
            const last = vertices[vertices.length - 1];
            vertices = [last];
            geojson = { type: 'Point', coordinates: last };
        }

        if (geojson) {
            geometryTextarea.value = JSON.stringify(geojson);
        }
        updateHint();
    };

    map.on('click', (e) => {
        const coord = [parseFloat(e.latlng.lng.toFixed(5)), parseFloat(e.latlng.lat.toFixed(5))];
        if (isPolygonType() || isLineType()) {
            vertices.push(coord);
        } else {
            vertices = [coord];
        }
        syncGeometry();
    });

    typeSelect?.addEventListener('change', () => {
        vertices = [];
        previewLayer.clearLayers();
        updateHint();
    });

    clearBtn?.addEventListener('click', () => {
        vertices = [];
        previewLayer.clearLayers();
        updateHint();
    });

    updateHint();
}

function initWebGisMap(mapEl) {
    const centerLat = parseFloat(mapEl.dataset.lat || '-2.5');
    const centerLng = parseFloat(mapEl.dataset.lng || '118.0');
    const zoom = parseInt(mapEl.dataset.zoom || '5', 10);
    const apiUrl = mapEl.dataset.geojsonUrl;
    const destBaseUrl = mapEl.dataset.destinationBaseUrl || '/destinations';

    const map = L.map(mapEl, { zoomControl: true }).setView([centerLat, centerLng], zoom);

    const osmLayer = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap contributors',
        maxZoom: 19,
    });

    const topoLayer = L.tileLayer('https://{s}.tile.opentopomap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenTopoMap contributors',
        maxZoom: 17,
    });

    osmLayer.addTo(map);
    L.control.layers({ 'OpenStreetMap': osmLayer, 'Topografi': topoLayer }).addTo(map);

    let geoLayer = null;
    const destFilter = document.getElementById('webgis-destination-filter');
    const layerFilter = document.getElementById('webgis-layer-filter');
    const thematicFilter = document.getElementById('webgis-thematic-filter');
    const featureCountEl = document.getElementById('webgis-feature-count');
    const inspectorEl = document.getElementById('webgis-inspector');

    const getColor = (props, thematicMode) => {
        if (thematicMode === 'restriction') {
            if (props.restriction_status === 'prohibited' || props.is_protected) return '#DC2626';
            if (props.restriction_status === 'conditional') return '#D97706';
            return '#16805B';
        }
        if (thematicMode === 'capacity') {
            const ratio = props.visitor_load_ratio ?? 0;
            if (ratio >= 1.0) return '#DC2626';
            if (ratio >= 0.85) return '#D97706';
            return '#2563EB';
        }
        switch (props.classification) {
            case 'protected': return '#DC2626';
            case 'over_capacity': return '#B91C1C';
            case 'high_suitability': return '#16805B';
            case 'moderate_suitability': return '#D66A22';
            case 'low_suitability': return '#64748B';
            default: return '#2563EB';
        }
    };

    const escapeHtml = (str) => String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');

    const loadGeoJson = async () => {
        const params = new URLSearchParams();
        if (destFilter && destFilter.value) params.set('destination_id', destFilter.value);
        if (layerFilter && layerFilter.value) params.set('layer', layerFilter.value);
        const thematic = thematicFilter ? thematicFilter.value : 'suitability';
        params.set('thematic', thematic);

        try {
            const res = await fetch(`${apiUrl}?${params.toString()}`, {
                headers: { 'Accept': 'application/json' },
            });
            const data = await res.json();

            if (geoLayer) {
                map.removeLayer(geoLayer);
            }

            geoLayer = L.geoJSON(data, {
                style: (feature) => {
                    const color = getColor(feature.properties, thematic);
                    return {
                        color,
                        weight: feature.properties.is_protected ? 3 : 2,
                        dashArray: feature.properties.is_protected ? '6,4' : null,
                        fillColor: color,
                        fillOpacity: 0.28,
                    };
                },
                pointToLayer: (feature, latlng) => {
                    const color = getColor(feature.properties, thematic);
                    return L.circleMarker(latlng, {
                        radius: 8,
                        color: '#FFFFFF',
                        weight: 2,
                        fillColor: color,
                        fillOpacity: 0.9,
                    });
                },
                onEachFeature: (feature, layer) => {
                    const p = feature.properties;
                    const simBadge = p.is_simulation ? '<span style="color:#9A4512;font-weight:700">[SIMULASI]</span> ' : '';
                    const thumbHtml = p.cover_image
                        ? `<img src="${escapeHtml(p.cover_image)}" alt="${escapeHtml(p.destination_name)}" width="240" height="120" loading="lazy" style="width:100%;height:110px;object-fit:cover;border-radius:8px;margin-bottom:8px">`
                        : '';
                    const popupHtml = `
                        <div style="min-width:220px;font-family:inherit">
                            ${thumbHtml}
                            <div style="font-weight:700;color:#26364A;margin-bottom:4px">${simBadge}${escapeHtml(p.name)}</div>
                            <div style="font-size:12px;color:#64748B;margin-bottom:6px">${escapeHtml(p.destination_name)} (${escapeHtml(p.feature_type)})</div>
                            <div style="font-size:12px;line-height:1.5">
                                <div><strong>Klasifikasi:</strong> ${escapeHtml(p.classification)}</div>
                                <div><strong>Pembatasan:</strong> ${escapeHtml(p.restriction_status)}</div>
                                <div><strong>Skor Komposit:</strong> ${p.composite_score ?? '-'}</div>
                                <div><strong>Kapasitas / Beban:</strong> ${p.capacity_value ?? '-'} / ${p.visitor_load_ratio ?? '-'}</div>
                                <div><strong>CRS / Sumber:</strong> ${escapeHtml(p.crs)} / ${escapeHtml(p.source)}</div>
                            </div>
                            <div style="margin-top:8px">
                                <a href="${escapeHtml(destBaseUrl)}/${encodeURIComponent(p.destination_id)}" style="color:#9A4512;font-weight:600;font-size:12px;text-decoration:underline">Detail Destinasi &rarr;</a>
                            </div>
                        </div>
                    `;
                    layer.bindPopup(popupHtml);
                    layer.on('click', () => {
                        if (inspectorEl) {
                            inspectorEl.innerHTML = popupHtml;
                        }
                    });
                },
            }).addTo(map);

            if (featureCountEl) {
                featureCountEl.textContent = `${data.features.length} fitur ditampilkan`;
            }

            if (data.features.length > 0 && geoLayer.getBounds().isValid()) {
                map.fitBounds(geoLayer.getBounds().pad(0.15));
            }
        } catch (err) {
            if (featureCountEl) {
                featureCountEl.textContent = 'Gagal memuat layer GeoJSON';
            }
        }
    };

    [destFilter, layerFilter, thematicFilter].forEach((el) => {
        if (el) el.addEventListener('change', loadGeoJson);
    });

    loadGeoJson();
}

function initCctvFeeds() {
    // Initialize HTML5 <video> HLS (.m3u8) live streams via hls.js or native Safari HLS
    const hlsPlayers = [];
    document.querySelectorAll('video[data-hls-src]').forEach((video) => {
        const src = video.getAttribute('data-hls-src');
        if (!src) return;

        if (Hls.isSupported()) {
            const hls = new Hls({
                lowLatencyMode: true,
                backBufferLength: 30,
            });
            hls.loadSource(src);
            hls.attachMedia(video);
            hls.on(Hls.Events.MANIFEST_PARSED, () => {
                video.play().catch(() => {});
            });
            hlsPlayers.push({ hls, video, src });
        } else if (video.canPlayType('application/vnd.apple.mpegurl')) {
            video.src = src;
            video.addEventListener('loadedmetadata', () => {
                video.play().catch(() => {});
            });
        }
    });

    const refreshFeeds = () => {
        const ts = Date.now();
        document.querySelectorAll('img[data-cctv-snapshot]').forEach((img) => {
            const base = img.getAttribute('data-cctv-snapshot');
            if (base) {
                img.src = `${base}?t=${ts}`;
            }
        });
        hlsPlayers.forEach(({ hls, video, src }) => {
            hls.loadSource(src);
            video.play().catch(() => {});
        });
    };

    document.querySelectorAll('[data-cctv-refresh]').forEach((btn) => {
        btn.addEventListener('click', refreshFeeds);
    });

    if (document.querySelector('img[data-cctv-snapshot]')) {
        window.setInterval(() => {
            if (!document.hidden) {
                refreshFeeds();
            }
        }, 60000);
    }

    const providerSelect = document.querySelector('[data-cctv-provider]');
    const magmaFields = document.querySelector('[data-cctv-magma-fields]');
    const urlFields = document.querySelector('[data-cctv-url-fields]');
    const urlInput = document.getElementById('cam-url');
    if (providerSelect && magmaFields && urlFields) {
        const syncProvider = () => {
            const isMagma = providerSelect.value === 'magma_esdm';
            magmaFields.hidden = !isMagma;
            urlFields.hidden = isMagma;

            if (urlInput) {
                if (providerSelect.value === 'hls_stream') {
                    urlInput.placeholder = 'https://pelindung.bandung.go.id:3443/video/.../stream.m3u8';
                } else if (providerSelect.value === 'youtube_embed') {
                    urlInput.placeholder = 'https://www.youtube.com/watch?v=...';
                } else {
                    urlInput.placeholder = 'https://.../snapshot.jpg';
                }
            }
        };
        providerSelect.addEventListener('change', syncProvider);
        syncProvider();
    }
}

function initNotificationReadTracking() {
    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    document.querySelectorAll('a[data-notif-key]').forEach((link) => {
        link.addEventListener('click', () => {
            const key = link.getAttribute('data-notif-key');
            const url = link.getAttribute('data-notif-url');
            if (!key || !url) return;

            fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrf,
                },
                body: JSON.stringify({ notification_key: key }),
                keepalive: true,
            }).catch(() => {});
        });
    });
}

function initCascadingSelects() {
    document.querySelectorAll('select[data-cascade-source]').forEach((source) => {
        const targetId = source.getAttribute('data-cascade-source');
        const target = document.getElementById(targetId);
        if (!target) return;

        const allOptions = Array.from(target.options).map((opt) => opt.cloneNode(true));

        const filterOptions = () => {
            const destId = source.value;
            const currentVal = target.value;
            target.innerHTML = '';

            const matching = allOptions.filter((opt) => {
                const optDest = opt.getAttribute('data-destination-id');
                return !optDest || optDest === destId;
            });

            matching.forEach((opt) => target.appendChild(opt.cloneNode(true)));

            if (Array.from(target.options).some((o) => o.value === currentVal)) {
                target.value = currentVal;
            }
        };

        source.addEventListener('change', filterOptions);
        filterOptions();
    });
}

function initAhpPreview(btn) {
    const url = btn.dataset.previewUrl;
    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
    const outEl = document.getElementById('ahp-preview-output');
    const hiddenMatrix = document.getElementById('pairwise_json');

    btn.addEventListener('click', async () => {
        const inputs = Array.from(document.querySelectorAll('[data-ahp-cell]'));
        const size = parseInt(btn.dataset.matrixSize || '5', 10);
        const matrix = Array.from({ length: size }, () => Array(size).fill(1));

        inputs.forEach((input) => {
            const r = parseInt(input.dataset.row, 10);
            const c = parseInt(input.dataset.col, 10);
            const val = parseFloat(input.value || '1');
            matrix[r][c] = val;
            if (r !== c && val > 0) {
                matrix[c][r] = parseFloat((1 / val).toFixed(4));
                const mirror = document.querySelector(`[data-row="${c}"][data-col="${r}"]`);
                if (mirror) mirror.value = matrix[c][r];
            }
        });

        try {
            const res = await fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrf || '',
                },
                body: JSON.stringify({ matrix }),
            });
            const data = await res.json();
            if (!res.ok) {
                if (outEl) outEl.textContent = data.message || 'Matriks AHP tidak valid.';
                return;
            }

            if (hiddenMatrix) {
                hiddenMatrix.value = JSON.stringify(matrix);
            }

            data.weights.forEach((w, idx) => {
                const weightInput = document.getElementById(`criterion-weight-${idx}`);
                if (weightInput) weightInput.value = w.toFixed(4);
            });

            if (outEl) {
                const statusText = data.is_consistent
                    ? 'KONSISTEN (CR <= 0.10)'
                    : 'TIDAK KONSISTEN (CR > 0.10 — harap sesuaikan perbandingan)';
                outEl.innerHTML = `
                    <span class="font-semibold ${data.is_consistent ? 'text-emerald-700' : 'text-red-700'}">
                        λmax = ${data.lambda_max} | CI = ${data.ci} | CR = ${data.cr} — ${statusText}
                    </span>
                `;
            }
        } catch (err) {
            if (outEl) outEl.textContent = 'Gagal menghitung pratinjau AHP.';
        }
    });
}
