(() => {
    const canvas = document.getElementById('world-globe-canvas');
    const dataEl = document.getElementById('globe-teams-data');
    if (!canvas || !dataEl) return;

    const ctx = canvas.getContext('2d');
    const stage = canvas.closest('.globe-stage');
    const tooltip = document.getElementById('globe-tooltip');
    const searchInput = document.getElementById('globe-team-search');
    const tabs = Array.from(document.querySelectorAll('[data-globe-filter]'));
    const chips = Array.from(document.querySelectorAll('[data-globe-team]'));

    let teams = [];
    try {
        teams = JSON.parse(dataEl.textContent || '[]');
    } catch (_) {
        return;
    }

    const teamMap = new Map(teams.map((t) => [t.code, t]));
    let features = [];
    let activeFilter = 'all';
    let searchTerm = '';
    let hoveredCode = null;
    let focusCode = null;

    // Rotation angles in radians (yaw rotates longitude, pitch tilts latitude)
    // Start facing Europe / North America / Atlantic cleanly
    let yaw = 0.65;
    let pitch = 0.42;
    let targetYaw = null;
    let targetPitch = null;
    let autoSpin = true;
    let dragging = false;
    let lastX = 0;
    let lastY = 0;
    let dragDist = 0;
    let pointerX = -1;
    let pointerY = -1;
    let hitPaths = [];

    const CONTINENT_TARGETS = {
        all: [30, -25],
        europe: [48, 12],
        americas: [14, -82],
        asia_oceania: [24, 96],
        africa: [6, 18],
        hosts: [38, -98],
    };

    function degToRad(d) {
        return (d * Math.PI) / 180;
    }

    function latLonToTarget(lat, lon) {
        // Point facing forward along +Z corresponds to lon = -yaw, pitch = lat
        return {
            yaw: -degToRad(lon),
            pitch: Math.max(-0.95, Math.min(0.95, degToRad(lat))),
        };
    }

    function projectPoint(lonDeg, latDeg, cosY, sinY, cosP, sinP) {
        const lambda = degToRad(lonDeg);
        const phi = degToRad(latDeg);
        const cp = Math.cos(phi);
        const x0 = cp * Math.sin(lambda);
        const y0 = Math.sin(phi);
        const z0 = cp * Math.cos(lambda);

        // Rotate around Y (yaw)
        const x1 = x0 * cosY + z0 * sinY;
        const z1 = -x0 * sinY + z0 * cosY;
        const y1 = y0;

        // Rotate around X (pitch) -> tilt north pole forward when pitch > 0
        const y2 = y1 * cosP - z1 * sinP;
        const z2 = y1 * sinP + z1 * cosP;

        return [x1, y2, z2];
    }

    function clipRingToHemisphere(ring, cosY, sinY, cosP, sinP) {
        if (!ring || ring.length < 3) return [];
        const pts3d = ring.map(([lon, lat]) => projectPoint(lon, lat, cosY, sinY, cosP, sinP));
        const clipped = [];
        const n = pts3d.length;
        for (let i = 0; i < n; i++) {
            const curr = pts3d[i];
            const prev = pts3d[(i - 1 + n) % n];
            const cIn = curr[2] >= 0;
            const pIn = prev[2] >= 0;
            if (cIn && !pIn) {
                const t = prev[2] / (prev[2] - curr[2]);
                let hx = prev[0] + t * (curr[0] - prev[0]);
                let hy = prev[1] + t * (curr[1] - prev[1]);
                const mag = Math.hypot(hx, hy) || 1;
                clipped.push([hx / mag, hy / mag, 0, true]);
            }
            if (cIn) {
                clipped.push([curr[0], curr[1], curr[2], false]);
            } else if (pIn) {
                const t = prev[2] / (prev[2] - curr[2]);
                let hx = prev[0] + t * (curr[0] - prev[0]);
                let hy = prev[1] + t * (curr[1] - prev[1]);
                const mag = Math.hypot(hx, hy) || 1;
                clipped.push([hx / mag, hy / mag, 0, true]);
            }
        }
        return clipped;
    }

    function matchesFilter(team) {
        if (!team) return false;
        if (activeFilter === 'hosts') return Boolean(team.is_host);
        if (activeFilter !== 'all' && team.continent !== activeFilter) return false;
        return true;
    }

    function resizeCanvas() {
        const rect = canvas.getBoundingClientRect();
        const dpr = Math.min(window.devicePixelRatio || 1, 2);
        const size = Math.max(280, Math.round(rect.width));
        if (canvas.width !== size * dpr || canvas.height !== size * dpr) {
            canvas.width = size * dpr;
            canvas.height = size * dpr;
        }
        return { size, dpr };
    }

    function updateTooltip(team, screenX, screenY) {
        if (!tooltip || !stage) return;
        if (!team) {
            tooltip.hidden = true;
            return;
        }
        tooltip.querySelector('[data-tip-name]').textContent = team.name;
        tooltip.querySelector('[data-tip-code]').textContent = team.code;
        tooltip.querySelector('[data-tip-badge]').textContent =
            team.finish + (team.group_name ? ' · ' + team.group_name + '组' : '');
        const gdSign = team.gd > 0 ? '+' + team.gd : String(team.gd);
        tooltip.querySelector('[data-tip-stats]').textContent =
            `${team.played}场 · ${team.wins}胜${team.draws}平${team.losses}负 · 进${team.gf}失${team.ga} · 净胜${gdSign}`;

        tooltip.hidden = false;
        const stageRect = stage.getBoundingClientRect();
        const tipW = tooltip.offsetWidth || 256;
        const tipH = tooltip.offsetHeight || 104;
        let left = screenX + 16;
        let top = screenY - tipH - 12;
        if (left + tipW > stageRect.width - 12) left = screenX - tipW - 16;
        if (left < 12) left = 12;
        if (top < 12) top = screenY + 18;
        if (top + tipH > stageRect.height - 12) top = stageRect.height - tipH - 12;
        tooltip.style.left = `${left}px`;
        tooltip.style.top = `${top}px`;
    }

    function draw() {
        const { size, dpr } = resizeCanvas();
        ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
        ctx.clearRect(0, 0, size, size);

        const cx = size / 2;
        const cy = size / 2;
        const R = size * 0.44;

        // Soft floor shadow under sphere
        ctx.save();
        const shadowGrad = ctx.createRadialGradient(cx, cy + R * 1.06, R * 0.05, cx, cy + R * 1.06, R * 0.72);
        shadowGrad.addColorStop(0, 'rgba(11, 31, 58, 0.12)');
        shadowGrad.addColorStop(1, 'rgba(11, 31, 58, 0)');
        ctx.fillStyle = shadowGrad;
        ctx.beginPath();
        ctx.ellipse(cx, cy + R * 1.04, R * 0.68, R * 0.09, 0, 0, Math.PI * 2);
        ctx.fill();
        ctx.restore();

        // Ocean sphere fill
        ctx.save();
        ctx.beginPath();
        ctx.arc(cx, cy, R, 0, Math.PI * 2);
        const oceanGrad = ctx.createRadialGradient(cx - R * 0.3, cy - R * 0.3, R * 0.1, cx, cy, R);
        oceanGrad.addColorStop(0, '#FFFFFF');
        oceanGrad.addColorStop(0.58, '#EBF4FE');
        oceanGrad.addColorStop(1, '#D5E7FA');
        ctx.fillStyle = oceanGrad;
        ctx.fill();
        ctx.clip();

        const cosY = Math.cos(yaw);
        const sinY = Math.sin(yaw);
        const cosP = Math.cos(pitch);
        const sinP = Math.sin(pitch);

        // Subtle graticule lines
        ctx.strokeStyle = 'rgba(148, 163, 184, 0.18)';
        ctx.lineWidth = 0.8;
        for (let lat = -60; lat <= 60; lat += 30) {
            ctx.beginPath();
            let started = false;
            for (let lon = -180; lon <= 180; lon += 6) {
                const [px, py, pz] = projectPoint(lon, lat, cosY, sinY, cosP, sinP);
                if (pz >= 0) {
                    const sx = cx + px * R;
                    const sy = cy - py * R;
                    if (!started) { ctx.moveTo(sx, sy); started = true; }
                    else ctx.lineTo(sx, sy);
                } else {
                    started = false;
                }
            }
            ctx.stroke();
        }
        for (let lon = -150; lon <= 180; lon += 30) {
            ctx.beginPath();
            let started = false;
            for (let lat = -84; lat <= 84; lat += 6) {
                const [px, py, pz] = projectPoint(lon, lat, cosY, sinY, cosP, sinP);
                if (pz >= 0) {
                    const sx = cx + px * R;
                    const sy = cy - py * R;
                    if (!started) { ctx.moveTo(sx, sy); started = true; }
                    else ctx.lineTo(sx, sy);
                } else {
                    started = false;
                }
            }
            ctx.stroke();
        }

        // Draw non-participating countries first, then participating teams, then hovered team on top
        const nextHitPaths = [];
        const layers = { other: [], team: [], active: [] };

        for (const feat of features) {
            if (feat.type === 'other') {
                layers.other.push(feat);
            } else if (feat.id === hoveredCode || feat.id === focusCode) {
                layers.active.push(feat);
            } else {
                layers.team.push(feat);
            }
        }

        const renderFeature = (feat, mode) => {
            const team = teamMap.get(feat.id);
            const path = new Path2D();
            let hasVisible = false;

            for (const poly of feat.polygons) {
                const clipped = clipRingToHemisphere(poly, cosY, sinY, cosP, sinP);
                if (clipped.length < 3) continue;
                hasVisible = true;
                for (let i = 0; i < clipped.length; i++) {
                    const [hx, hy] = clipped[i];
                    const sx = cx + hx * R;
                    const sy = cy - hy * R;
                    if (i === 0) {
                        path.moveTo(sx, sy);
                    } else {
                        const prev = clipped[i - 1];
                        if (prev[3] && clipped[i][3]) {
                            // Arc seamlessly along sphere limb between two horizon exit/entry points
                            let a0 = Math.atan2(-prev[1], prev[0]);
                            let a1 = Math.atan2(-hy, hx);
                            let diff = a1 - a0;
                            while (diff > Math.PI) diff -= Math.PI * 2;
                            while (diff < -Math.PI) diff += Math.PI * 2;
                            path.arc(cx, cy, R, a0, a0 + diff, diff < 0);
                        } else {
                            path.lineTo(sx, sy);
                        }
                    }
                }
                path.closePath();
            }

            if (!hasVisible) return;

            if (mode === 'other') {
                ctx.fillStyle = '#EEF2F7';
                ctx.strokeStyle = '#CBD5E1';
                ctx.lineWidth = 0.7;
                ctx.fill(path);
                ctx.stroke(path);
                return;
            }

            const inFilter = matchesFilter(team);
            if (mode === 'active') {
                ctx.save();
                ctx.shadowColor = 'rgba(0, 135, 81, 0.35)';
                ctx.shadowBlur = 14;
                ctx.fillStyle = '#008751';
                ctx.fill(path);
                ctx.restore();
                ctx.strokeStyle = '#FFFFFF';
                ctx.lineWidth = 2;
                ctx.stroke(path);
            } else {
                ctx.fillStyle = inFilter ? '#BDECD5' : '#E7EEF6';
                ctx.strokeStyle = inFilter ? 'rgba(0, 135, 81, 0.55)' : '#CBD5E1';
                ctx.lineWidth = inFilter ? 1.05 : 0.7;
                ctx.fill(path);
                ctx.stroke(path);
            }

            nextHitPaths.push({ code: feat.id, path });
        };

        for (const f of layers.other) renderFeature(f, 'other');
        for (const f of layers.team) renderFeature(f, 'team');
        for (const f of layers.active) renderFeature(f, 'active');

        // Subtle clickable halo on small island teams (e.g. CPV / CUW / HAI / QAT) when visible on front hemisphere
        for (const t of teams) {
            if (!['CPV', 'CUW', 'HAI', 'QAT'].includes(t.code)) continue;
            const [px, py, pz] = projectPoint(t.lon, t.lat, cosY, sinY, cosP, sinP);
            if (pz <= 0.12) continue;
            const sx = cx + px * R;
            const sy = cy - py * R;
            const hit = new Path2D();
            hit.arc(sx, sy, 9, 0, Math.PI * 2);
            const active = t.code === hoveredCode || t.code === focusCode;
            ctx.beginPath();
            ctx.arc(sx, sy, active ? 6 : 4.2, 0, Math.PI * 2);
            ctx.fillStyle = active ? '#008751' : '#34D399';
            ctx.fill();
            ctx.strokeStyle = '#FFFFFF';
            ctx.lineWidth = 1.6;
            ctx.stroke();
            nextHitPaths.push({ code: t.code, path: hit });
        }

        ctx.restore();

        // Crisp outer rim
        ctx.beginPath();
        ctx.arc(cx, cy, R, 0, Math.PI * 2);
        ctx.strokeStyle = '#CBD5E1';
        ctx.lineWidth = 1.5;
        ctx.stroke();

        hitPaths = nextHitPaths;

        // Live hit-test if pointer inside canvas
        if (pointerX >= 0 && pointerY >= 0 && !dragging) {
            checkHover(pointerX * dpr, pointerY * dpr);
        }
    }

    function checkHover(pxDpr, pyDpr) {
        let found = null;
        for (let i = hitPaths.length - 1; i >= 0; i--) {
            if (ctx.isPointInPath(hitPaths[i].path, pxDpr, pyDpr)) {
                found = hitPaths[i].code;
                break;
            }
        }
        if (found !== hoveredCode) {
            hoveredCode = found;
            canvas.classList.toggle('is-hovering', Boolean(found));
            chips.forEach((chip) => {
                chip.classList.toggle('is-highlighted', chip.dataset.globeTeam === found);
            });
        }
        if (found && stage) {
            const cRect = canvas.getBoundingClientRect();
            const sRect = stage.getBoundingClientRect();
            const sx = cRect.left - sRect.left + pointerX;
            const sy = cRect.top - sRect.top + pointerY;
            updateTooltip(teamMap.get(found), sx, sy);
        } else {
            updateTooltip(null, 0, 0);
        }
    }

    function tick() {
        if (!dragging) {
            if (targetYaw !== null && targetPitch !== null) {
                let dy = targetYaw - yaw;
                while (dy > Math.PI) dy -= Math.PI * 2;
                while (dy < -Math.PI) dy += Math.PI * 2;
                const dp = targetPitch - pitch;
                yaw += dy * 0.1;
                pitch += dp * 0.1;
                if (Math.abs(dy) < 0.005 && Math.abs(dp) < 0.005) {
                    yaw = targetYaw;
                    pitch = targetPitch;
                    targetYaw = null;
                    targetPitch = null;
                }
            } else if (autoSpin && !hoveredCode && !focusCode) {
                yaw += 0.0022;
            }
        }
        draw();
        requestAnimationFrame(tick);
    }

    function filterList() {
        const q = searchTerm.trim().toLowerCase();
        chips.forEach((chip) => {
            const code = chip.dataset.globeTeam;
            const team = teamMap.get(code);
            const okFilter = matchesFilter(team);
            const text = (chip.textContent || '').toLowerCase() + ' ' + (code || '').toLowerCase();
            const okSearch = !q || text.includes(q);
            chip.style.display = okFilter && okSearch ? '' : 'none';
        });
    }

    tabs.forEach((btn) => {
        btn.addEventListener('click', () => {
            activeFilter = btn.dataset.globeFilter || 'all';
            tabs.forEach((t) => t.classList.toggle('is-active', t === btn));
            filterList();
            const coords = CONTINENT_TARGETS[activeFilter];
            if (coords) {
                const t = latLonToTarget(coords[0], coords[1]);
                targetYaw = t.yaw;
                targetPitch = t.pitch;
                autoSpin = activeFilter === 'all';
            }
        });
    });

    searchInput?.addEventListener('input', () => {
        searchTerm = searchInput.value;
        filterList();
    });

    chips.forEach((chip) => {
        const code = chip.dataset.globeTeam;
        chip.addEventListener('mouseenter', () => {
            const team = teamMap.get(code);
            if (!team) return;
            focusCode = code;
            autoSpin = false;
            const t = latLonToTarget(team.lat, team.lon);
            targetYaw = t.yaw;
            targetPitch = t.pitch;
        });
        chip.addEventListener('mouseleave', () => {
            focusCode = null;
            autoSpin = true;
        });
    });

    canvas.addEventListener('pointerdown', (e) => {
        dragging = true;
        autoSpin = false;
        targetYaw = null;
        targetPitch = null;
        dragDist = 0;
        lastX = e.clientX;
        lastY = e.clientY;
        canvas.classList.add('is-dragging');
        canvas.setPointerCapture(e.pointerId);
    });

    canvas.addEventListener('pointermove', (e) => {
        const rect = canvas.getBoundingClientRect();
        pointerX = e.clientX - rect.left;
        pointerY = e.clientY - rect.top;

        if (dragging) {
            const dx = e.clientX - lastX;
            const dy = e.clientY - lastY;
            dragDist += Math.hypot(dx, dy);
            lastX = e.clientX;
            lastY = e.clientY;
            yaw += dx * 0.007;
            pitch = Math.max(-1.05, Math.min(1.05, pitch + dy * 0.007));
            updateTooltip(null, 0, 0);
        }
    });

    const endDrag = (e) => {
        if (!dragging) return;
        dragging = false;
        canvas.classList.remove('is-dragging');
        if (dragDist < 6) {
            const dpr = canvas.width / Math.max(1, canvas.getBoundingClientRect().width);
            checkHover(pointerX * dpr, pointerY * dpr);
            if (hoveredCode) {
                window.location.href = `index.php?page=journey&team=${encodeURIComponent(hoveredCode)}`;
            }
        }
    };

    canvas.addEventListener('pointerup', endDrag);
    canvas.addEventListener('pointercancel', endDrag);
    canvas.addEventListener('pointerleave', () => {
        pointerX = -1;
        pointerY = -1;
        hoveredCode = null;
        canvas.classList.remove('is-hovering');
        chips.forEach((c) => c.classList.remove('is-highlighted'));
        updateTooltip(null, 0, 0);
    });

    fetch('assets/world-countries.json')
        .then((r) => r.json())
        .then((data) => {
            features = Array.isArray(data.features) ? data.features : [];
            requestAnimationFrame(tick);
        })
        .catch(() => {});
})();
