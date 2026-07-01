/**
 * Canvas-based fantasy map renderer.
 * Draws landmasses, mountains, rivers, forests, political borders,
 * cities and labels described by an LLM-generated map JSON object.
 */
const MapRenderer = (() => {
    const BIOME_COLORS = {
        plains: '#c7d67e',
        forest: '#6f9a4c',
        jungle: '#3f7d3a',
        desert: '#e0c375',
        tundra: '#b9c9c2',
        snow: '#f2f5f7',
        swamp: '#7a8a5a',
        hills: '#a9b06a',
        savanna: '#d1c065',
    };

    function biomeColor(biome) {
        return BIOME_COLORS[biome] || BIOME_COLORS.plains;
    }

    function drawOcean(ctx, width, height) {
        const gradient = ctx.createLinearGradient(0, 0, 0, height);
        gradient.addColorStop(0, '#bcd9e6');
        gradient.addColorStop(1, '#94bccf');
        ctx.fillStyle = gradient;
        ctx.fillRect(0, 0, width, height);
    }

    function polygonPath(ctx, points) {
        if (!points.length) return;
        ctx.beginPath();
        ctx.moveTo(points[0][0], points[0][1]);
        for (let i = 1; i < points.length; i++) {
            ctx.lineTo(points[i][0], points[i][1]);
        }
        ctx.closePath();
    }

    function linePath(ctx, points) {
        if (!points.length) return;
        ctx.beginPath();
        ctx.moveTo(points[0][0], points[0][1]);
        for (let i = 1; i < points.length; i++) {
            ctx.lineTo(points[i][0], points[i][1]);
        }
    }

    function drawLandmasses(ctx, landmasses) {
        landmasses.forEach((land) => {
            polygonPath(ctx, land.points);
            ctx.fillStyle = land.color || biomeColor(land.biome);
            ctx.fill();
            ctx.lineWidth = 2;
            ctx.strokeStyle = '#4a3a24';
            ctx.stroke();
        });
    }

    function drawForests(ctx, forests) {
        ctx.fillStyle = 'rgba(30, 70, 20, 0.35)';
        forests.forEach((patch) => {
            polygonPath(ctx, patch.points);
            ctx.fill();
        });
    }

    function drawMountains(ctx, mountains) {
        mountains.forEach((range) => {
            const pts = range.points;
            ctx.strokeStyle = '#6b5a44';
            ctx.lineWidth = 1;
            for (let i = 0; i < pts.length - 1; i++) {
                const [x1, y1] = pts[i];
                const [x2, y2] = pts[i + 1];
                const dx = x2 - x1;
                const dy = y2 - y1;
                const segLen = Math.hypot(dx, dy);
                const steps = Math.max(1, Math.round(segLen / 14));
                for (let s = 0; s < steps; s++) {
                    const t = s / steps;
                    const cx = x1 + dx * t;
                    const cy = y1 + dy * t;
                    const nx = -dy / (segLen || 1);
                    const ny = dx / (segLen || 1);
                    const size = 6 + (s % 2) * 2;
                    ctx.beginPath();
                    ctx.moveTo(cx - nx * size, cy - ny * size - size);
                    ctx.lineTo(cx + nx * 3, cy + ny * 3);
                    ctx.lineTo(cx - nx * size, cy - ny * size + size);
                    ctx.stroke();
                }
            }
        });
    }

    function drawRivers(ctx, rivers) {
        rivers.forEach((river) => {
            linePath(ctx, river.points);
            ctx.strokeStyle = '#3f7fb0';
            ctx.lineWidth = 2.5;
            ctx.lineCap = 'round';
            ctx.lineJoin = 'round';
            ctx.stroke();
        });
    }

    function drawStates(ctx, states) {
        states.forEach((state) => {
            polygonPath(ctx, state.points);
            ctx.setLineDash([6, 4]);
            ctx.lineWidth = 1.5;
            ctx.strokeStyle = state.color || '#8b2020';
            ctx.stroke();
            ctx.setLineDash([]);
        });
    }

    function drawCities(ctx, cities) {
        cities.forEach((city) => {
            const isCapital = city.type === 'capital';
            const r = isCapital ? 6 : city.type === 'town' ? 4 : 2.5;

            ctx.beginPath();
            ctx.arc(city.x, city.y, r, 0, Math.PI * 2);
            ctx.fillStyle = isCapital ? '#8b1e1e' : '#3b2f24';
            ctx.fill();
            ctx.lineWidth = 1;
            ctx.strokeStyle = '#fff';
            ctx.stroke();

            ctx.font = isCapital ? 'bold 13px Georgia, serif' : '11px Georgia, serif';
            ctx.fillStyle = '#241c14';
            ctx.textBaseline = 'middle';
            ctx.fillText(city.name, city.x + r + 4, city.y);
        });
    }

    function drawLabels(ctx, labels) {
        labels.forEach((label) => {
            ctx.font = `italic ${label.size || 14}px Georgia, serif`;
            ctx.fillStyle = '#2c4a5e';
            ctx.textAlign = 'center';
            ctx.fillText(label.text, label.x, label.y);
        });
        ctx.textAlign = 'left';
    }

    function drawTitle(ctx, title, width) {
        ctx.font = 'bold 28px Georgia, serif';
        ctx.textAlign = 'center';
        ctx.lineWidth = 4;
        ctx.strokeStyle = 'rgba(255,255,255,0.7)';
        ctx.strokeText(title, width / 2, 42);
        ctx.fillStyle = '#2b1c10';
        ctx.fillText(title, width / 2, 42);
        ctx.textAlign = 'left';
    }

    function render(canvas, map) {
        const ctx = canvas.getContext('2d');
        const width = map.width || 1000;
        const height = map.height || 700;
        canvas.width = width;
        canvas.height = height;

        ctx.clearRect(0, 0, width, height);
        drawOcean(ctx, width, height);
        drawLandmasses(ctx, map.landmasses || []);
        drawForests(ctx, map.forests || []);
        drawMountains(ctx, map.mountains || []);
        drawRivers(ctx, map.rivers || []);
        drawStates(ctx, map.states || []);
        drawCities(ctx, map.cities || []);
        drawLabels(ctx, map.labels || []);
        drawTitle(ctx, map.title || 'Untitled World', width);
    }

    return { render };
})();
