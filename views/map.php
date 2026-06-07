<?php
/** @var string $nodesJson @var string $edgesJson
 *  @var int $airportCount @var int $flightCount */
?>
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
      integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="" />

<div class="page-head">
    <span class="tag">Geographic View</span>
    <h1>Live Network Map</h1>
    <p>The same graph the Navigation module searches, plotted on a real map. Airports sit at their true
       OpenFlights coordinates; each thin line is a direct flight. <strong>Click an origin, then a
       destination</strong> — the server-side Dijkstra finds the optimal route and draws it.</p>
</div>

<div class="grid cols-4">
    <div class="stat"><div class="n"><?= number_format($airportCount) ?></div><div class="l">Airports plotted</div></div>
    <div class="stat"><div class="n"><?= number_format($flightCount) ?></div><div class="l">Routes drawn</div></div>
    <div class="stat"><div class="n">OSM</div><div class="l">Tiles · OpenStreetMap</div></div>
    <div class="stat"><div class="n">Real</div><div class="l">OpenFlights data</div></div>
</div>

<div class="card section-gap">
    <div class="row" style="align-items:flex-end">
        <div class="field" style="max-width:160px">
            <label>Optimise route by</label>
            <select id="map-metric">
                <option value="cost">Cost</option>
                <option value="distance">Distance</option>
                <option value="time">Time</option>
            </select>
        </div>
        <button class="btn" id="map-reset" type="button">Reset selection</button>
        <div id="map-status" class="muted" style="font-size:13px;flex:1;min-width:200px">
            Click an airport to set the <strong>origin</strong>.
        </div>
    </div>

    <div id="map-result" class="kpi-row section-gap" style="display:none"></div>

    <div id="skynet-map" style="height:600px;border-radius:10px;overflow:hidden;margin-top:14px"></div>
    <p class="muted" style="font-size:12px;margin-top:8px">
        Drag to pan, scroll to zoom. Hover a dot for its details; bigger dots are busier hubs.
    </p>
</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
        integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
<script>
(function () {
    var nodes = <?= $nodesJson ?>;
    var edges = <?= $edgesJson ?>;

    var byCode = {};
    nodes.forEach(function (a) { byCode[a.c] = a; });

    var map = L.map('skynet-map', { worldCopyJump: true, preferCanvas: true }).setView([25, 15], 2);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 8,
        attribution: '&copy; OpenStreetMap contributors'
    }).addTo(map);

    // Background routes on a shared canvas (under the markers).
    var routeRenderer = L.canvas({ padding: 0.5 });
    edges.forEach(function (e) {
        var a = byCode[e[0]], b = byCode[e[1]];
        if (!a || !b) return;
        L.polyline([[a.lat, a.lon], [b.lat, b.lon]], {
            renderer: routeRenderer, color: '#3b82f6', weight: 0.5, opacity: 0.2
        }).addTo(map);
    });

    function radius(d) { return Math.max(3, Math.min(11, 3 + Math.sqrt(d))); }

    var IDLE   = { color: '#0b3d91', fillColor: '#f59e0b', fillOpacity: 0.9, weight: 1 };
    var ORIGIN = { color: '#065f46', fillColor: '#10b981', fillOpacity: 1,   weight: 2 };
    var DEST   = { color: '#7c2d12', fillColor: '#ef4444', fillOpacity: 1,   weight: 2 };

    var markers = {};               // code -> circleMarker
    var selFrom = null, selTo = null;
    var highlighted = [];           // codes currently restyled (path + endpoints)
    var pathLayer = L.layerGroup().addTo(map);

    var statusEl = document.getElementById('map-status');
    var resultEl = document.getElementById('map-result');
    var metricEl = document.getElementById('map-metric');

    nodes.forEach(function (a) {
        var m = L.circleMarker([a.lat, a.lon], Object.assign({ radius: radius(a.d) }, IDLE))
            .bindTooltip('<strong>' + a.c + '</strong> · ' + a.n + ' · ' + a.d + ' routes',
                         { direction: 'top', opacity: 0.95 })
            .on('click', function () { pick(a.c); })
            .addTo(map);
        markers[a.c] = m;
    });

    function setStyle(code, style) {
        if (markers[code]) { markers[code].setStyle(style); }
    }

    function reset() {
        highlighted.forEach(function (code) { setStyle(code, IDLE); });
        highlighted = [];
        selFrom = selTo = null;
        pathLayer.clearLayers();
        resultEl.style.display = 'none';
        resultEl.innerHTML = '';
        statusEl.innerHTML = 'Click an airport to set the <strong>origin</strong>.';
    }

    function pick(code) {
        // Starting a fresh selection (none yet, or a full pair already drawn).
        if (!selFrom || (selFrom && selTo)) {
            reset();
            selFrom = code;
            setStyle(code, ORIGIN);
            highlighted.push(code);
            statusEl.innerHTML = 'Origin <strong>' + code + '</strong> selected. Now click a destination.';
            return;
        }
        if (code === selFrom) { return; } // ignore re-clicking the origin
        selTo = code;
        setStyle(code, DEST);
        highlighted.push(code);
        statusEl.innerHTML = 'Routing <strong>' + selFrom + '</strong> → <strong>' + code + '</strong> …';
        fetchRoute(selFrom, selTo, metricEl.value);
    }

    function unit(metric) { return metric === 'cost' ? 'USD' : (metric === 'distance' ? 'km' : 'min'); }
    function fmt(v, metric) {
        return metric === 'cost' ? '$' + Math.round(v).toLocaleString()
                                 : Math.round(v).toLocaleString() + ' ' + unit(metric);
    }

    function fetchRoute(from, to, metric) {
        var url = '/map/route?from=' + from + '&to=' + to + '&metric=' + metric;
        fetch(url).then(function (r) { return r.json(); }).then(function (res) {
            pathLayer.clearLayers();
            if (!res.ok) {
                statusEl.innerHTML = '⚠ ' + (res.error || 'No route found.');
                resultEl.style.display = 'none';
                return;
            }
            drawPath(res.path);
            statusEl.innerHTML = 'Optimal route <strong>' + from + '</strong> → <strong>' + to +
                                 '</strong> (' + metric + '). Click any airport to start again.';
            resultEl.style.display = 'flex';
            resultEl.innerHTML =
                '<div class="kpi"><b>' + fmt(res.distance, metric) + '</b>Total ' + metric + '</div>' +
                '<div class="kpi"><b>' + (res.path.length - 1) + '</b>Hops</div>' +
                '<div class="kpi"><b>' + res.settled + '</b>Nodes settled (Dijkstra)</div>' +
                '<div class="kpi"><b>' + res.path.join(' → ') + '</b>Path</div>';
        }).catch(function () {
            statusEl.innerHTML = '⚠ Route lookup failed.';
        });
    }

    function drawPath(path) {
        var latlngs = [];
        path.forEach(function (code) {
            var a = byCode[code];
            if (a) { latlngs.push([a.lat, a.lon]); }
        });
        if (latlngs.length < 2) { return; }
        // Glow underlay + bright route on top.
        L.polyline(latlngs, { color: '#fde68a', weight: 8, opacity: 0.6 }).addTo(pathLayer);
        L.polyline(latlngs, { color: '#ef4444', weight: 3, opacity: 1 }).addTo(pathLayer);
        // Re-assert endpoint styles above the line, and label each hop.
        path.forEach(function (code, i) {
            if (markers[code] && i !== 0 && i !== path.length - 1) {
                markers[code].setStyle({ color: '#7c2d12', fillColor: '#fbbf24', fillOpacity: 1, weight: 2 });
                highlighted.push(code);
            }
            markers[code] && markers[code].bringToFront && markers[code].bringToFront();
        });
        map.fitBounds(L.latLngBounds(latlngs).pad(0.3));
    }

    document.getElementById('map-reset').addEventListener('click', reset);
    metricEl.addEventListener('change', function () {
        if (selFrom && selTo) { fetchRoute(selFrom, selTo, metricEl.value); }
    });
})();
</script>
