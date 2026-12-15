(() => {
    const canvas = document.getElementById('hostino-globe');
    const context = canvas?.getContext('2d');
    if (!context) return;
    const accent = getComputedStyle(document.documentElement).getPropertyValue('--accent').trim();

    const radians = Math.PI / 180;
    const tilt = 18 * radians;
    const sinTilt = Math.sin(tilt);
    const cosTilt = Math.cos(tilt);
    const circle = 2 * Math.PI;
    const motion = window.matchMedia('(prefers-reduced-motion: reduce)');
    const scheme = window.matchMedia('(prefers-color-scheme: dark)');
    const lightPalette = ['#fff1e8', '#c8c9cb', '#c2c3c7', '#d7400a'];
    const darkPalette = ['#4b2b44', '#b37d79', '#c4a1b2', '#ffe8be'];
    let palette;
    function updatePalette() {
        const theme = document.documentElement.dataset.theme;
        palette = (theme ? theme === 'dark' : scheme.matches) ? darkPalette : lightPalette;
    }
    updatePalette();
    const beacons = [
        [49.3, -123.1], [37.8, -122.4], [34, -118.2], [41.9, -87.6], [40.7, -74],
        [25.8, -80.2], [19.4, -99.1], [14.6, -90.5], [4.7, -74.1], [-12, -77],
        [-33.4, -70.7], [-23.5, -46.6], [-34.6, -58.4], [51.5, -.1], [40.4, -3.7],
        [48.9, 2.4], [59.3, 18.1], [30, 31.2], [6.5, 3.4], [-33.9, 18.4],
        [-1.3, 36.8], [25.2, 55.3], [19.1, 72.9], [13.8, 100.5], [1.3, 103.8],
        [22.3, 114.2], [35.7, 139.7], [-33.9, 151.2],
    ];
    const point = (lat, lon) => [Math.sin(lat * radians), Math.cos(lat * radians), Math.sin(lon * radians), Math.cos(lon * radians)];
    const signals = beacons.map(([lat, lon]) => point(lat, lon));
    const landDots = [];
    const oceanDots = [];
    let angle = -72 * radians;
    let phase = 0;
    let previous = 0;
    let frame = 0;
    let onScreen = true;

    // Natural Earth 1:110m land (public domain). Each row contains latitude and coastline pairs.
    for (const [latitude, ...edges] of coastlines()) {
        const spacing = 1.25 / Math.cos(latitude * radians);
        for (let longitude = -180; longitude < 180; longitude += spacing) {
            const onLand = edges.some((west, i) => i % 2 === 0 && longitude >= west && longitude < edges[i + 1]);
            if (onLand) landDots.push(point(latitude, longitude));
            else if (Number.isInteger(latitude) && Math.round((longitude + 180) / spacing) % 3 === 0) oceanDots.push(point(latitude, longitude));
        }
    }

    function project([sinLat, cosLat, sinLon, cosLon], { x, y, radius, sinTurn, cosTurn }) {
        const east = cosLat * (sinLon * cosTurn - cosLon * sinTurn);
        const depth = cosLat * (cosLon * cosTurn + sinLon * sinTurn);
        return [
            x + radius * east,
            y - radius * (sinLat * cosTilt - depth * sinTilt),
            depth * cosTilt + sinLat * sinTilt,
        ];
    }

    function paintDots(dots, projection, scale, color, opacity) {
        context.beginPath();
        for (const location of dots) {
            const [left, top, depth] = project(location, projection);
            if (depth <= 0) continue;
            const size = scale * (.6 + depth * .4);
            context.moveTo(left + size, top);
            context.arc(left, top, size, 0, circle);
        }
        context.globalAlpha = opacity;
        context.fillStyle = color;
        context.fill();
        context.globalAlpha = 1;
    }

    const links = [[0, 4], [1, 7], [4, 13], [7, 11], [10, 8], [11, 18], [13, 17], [14, 20],
        [15, 21], [18, 19], [21, 24], [22, 26], [24, 27], [25, 26]];

    function drawLinks(projection, scale) {
        const locations = signals.map(signal => project(signal, projection));
        links.forEach(([from, to], index) => {
            const [x, y, z] = locations[from];
            const [endX, endY, endZ] = locations[to];
            const opacity = Math.min(1, Math.min(z, endZ) * 4);
            if (opacity <= 0) return;
            const middleX = (x + endX) / 2;
            const middleY = (y + endY) / 2 - Math.hypot(endX - x, endY - y) * .36;
            context.beginPath();
            context.moveTo(x, y);
            context.quadraticCurveTo(middleX, middleY, endX, endY);
            context.lineWidth = scale;
            context.strokeStyle = palette[3];
            context.globalAlpha = .46 * opacity;
            context.stroke();

            const t = (phase * .32 + index * .41) % 1;
            const u = 1 - t;
            context.beginPath();
            context.arc(u*u*x + 2*u*t*middleX + t*t*endX, u*u*y + 2*u*t*middleY + t*t*endY, 2 * scale, 0, circle);
            context.fillStyle = palette[3];
            context.globalAlpha = opacity;
            context.fill();
        });
        context.globalAlpha = 1;
    }

    function draw() {
        const { width, height } = canvas;
        const x = width / 2;
        const y = height / 2;
        const radius = height * .465;
        const scale = width / 720;
        const projection = { x, y, radius, sinTurn: Math.sin(angle), cosTurn: Math.cos(angle) };
        context.clearRect(0, 0, width, height);
        const halo = context.createRadialGradient(x, y, radius * .22, x, y, radius * 1.25);
        halo.addColorStop(0, palette[0]);
        halo.addColorStop(1, palette[0] + '00');
        context.fillStyle = halo;
        context.fillRect(0, 0, width, height);
        context.strokeStyle = palette[1];
        context.lineWidth = .85 * scale;
        context.beginPath();
        context.arc(x, y, radius, 0, circle);
        context.stroke();

        paintDots(oceanDots, projection, scale * .52, palette[2], .32);
        paintDots(landDots, projection, scale * 1.2, accent, .84);
        drawLinks(projection, scale);
        signals.forEach((location, index) => {
            const [left, top, depth] = project(location, projection);
            if (depth < .08) return;
            const pulse = (phase * .26 + index * .37) % 1;
            const intensity = motion.matches ? .7 : Math.pow(Math.max(0, Math.cos(pulse * circle)), 2);
            context.beginPath();
            context.strokeStyle = accent;
            context.globalAlpha = intensity * depth * .72;
            context.arc(left, top, (5 + (1 - intensity) * 10) * scale, 0, circle);
            context.stroke();
            context.beginPath();
            context.globalAlpha = (.15 + intensity * .85) * (.55 + depth * .45);
            context.fillStyle = palette[3];
            context.shadowBlur = 11 * scale * intensity;
            context.shadowColor = accent;
            context.arc(left, top, (1.55 + depth * 1.65) * scale, 0, circle);
            context.fill();
            context.shadowBlur = 0;
        });
        context.globalAlpha = 1;
    }

    let drag = null;
    let target = angle;
    let velocity = 0;

    canvas.addEventListener('pointerdown', event => {
        if (!event.isPrimary || event.button !== 0) return;
        canvas.setPointerCapture(event.pointerId);
        drag = { start: event.clientX, angle };
        target = angle;
        velocity = 0;
    });
    canvas.addEventListener('pointermove', event => {
        if (!drag || !canvas.hasPointerCapture(event.pointerId)) return;
        target = drag.angle - (event.clientX - drag.start) * 4 / canvas.clientWidth;
        if (motion.matches) {
            angle = target;
            draw();
        }
    });
    canvas.addEventListener('lostpointercapture', () => { drag = null; });

    // Adapted from lucasmarkes/hairline core/motion.ts, stepS (034f4bf).
    function followPointer(elapsed) {
        const steps = Math.max(1, Math.ceil(elapsed * 240));
        const dt = elapsed / steps;
        for (let i = 0; i < steps; i++) {
            velocity += (-100 * (angle - target) - 18 * velocity) * dt;
            angle += velocity * dt;
        }
    }

    function tick(time) {
        if (!onScreen || motion.matches || document.hidden) {
            frame = 0;
            return;
        }
        if (previous && time - previous < 30) {
            frame = requestAnimationFrame(tick);
            return;
        }
        const elapsed = previous ? Math.min((time - previous) / 1000, .05) : 0;
        previous = time;
        phase += elapsed;
        if (!drag) target += elapsed * .16;
        followPointer(elapsed);
        draw();
        frame = requestAnimationFrame(tick);
    }

    function update() {
        const running = onScreen && !motion.matches && !document.hidden;
        if (running && !frame) {
            previous = 0;
            frame = requestAnimationFrame(tick);
        } else if (!running && frame) {
            cancelAnimationFrame(frame);
            frame = 0;
        }
        if (!running) draw();
    }

    new ResizeObserver(() => {
        const ratio = Math.min(window.devicePixelRatio || 1, 2);
        const width = Math.max(1, Math.round(canvas.clientWidth * ratio));
        const height = Math.max(1, Math.round(canvas.clientHeight * ratio));
        if (width === canvas.width && height === canvas.height) return;
        canvas.width = width;
        canvas.height = height;
        draw();
    }).observe(canvas);
    new IntersectionObserver(([entry]) => {
        onScreen = entry.isIntersecting;
        update();
    }).observe(canvas);
    motion.addEventListener('change', update);
    function refreshPalette() {
        updatePalette();
        draw();
    }
    scheme.addEventListener('change', refreshPalette);
    document.addEventListener('hostino:theme', refreshPalette);
    document.addEventListener('visibilitychange', update);
    update();
    function coastlines() {
        return [[-89,-180,180],
            [-87.75,-180,180],
            [-86.5,-180,180],
            [-85.25,-180,-160.1,-156.8,-151.9,-145.2,180],
            [-84,-171.9,-169.5,-150.7,171.7],
            [-82.75,-153,-58.9,-56.4,165.3],
            [-81.5,-155.1,-65.5,-41.4,161.4],
            [-80.25,-61.6,-59.7,-54,-44.4,-146.5,-75.4,-28.7,160.7],
            [-79,-162.9,-159.6,-50.1,-43.6,-155.4,-78,-35.9,164.5],
            [-77.75,-158.1,-73.9,-32.9,164.2],
            [-76.5,-146.4,-70.3,-27.5,163.5],
            [-75.25,-145.2,-144.8,-142.4,-101,-100.6,-64.3,-18.1,164.7],
            [-74,-121.7,-119.9,-114.8,-113.4,-102.7,-61.2,-15.9,167.7],
            [-72.75,-103.6,-102.9,-89.4,-88.9,-67.9,-61,-13.5,170.3],
            [-71.5,-74.6,-68.4,-67.4,-61.5,-10.9,-8.8,-7.4,-0.4,0.2,68.4,71.7,170.7],
            [-70.25,-71.7,-68.9,-68.4,-62.4,7.1,9.9,12.4,15,15.5,21.7,28.8,67.9,73.5,160.9],
            [-69,-71,-70.1,-68,-63.8,33.1,35.3,40.6,69.7,78.2,155.6],
            [-67.75,-67.6,-65.6,46,60.8,63.3,66.1,81.1,146.3],
            [-66.5,-66.6,-63.7,51,57.2,87.8,88.4,101.1,105.3,110.8,115.2,123,123.3,130.3,136.3],
            [-65.25,-64.2,-62.6],
            [-64,-60.2,-58.1],
            [-62.75],
            [-61.5],
            [-60.25],
            [-59],
            [-57.75],
            [-56.5],
            [-55.25,-69.8,-67.2,-66.4,-66.4],
            [-54,-73.2,-71.4,-71,-67.4],
            [-52.75,-69.9,-68.5,-73.9,-70.5],
            [-51.5,-60.5,-59.1,-59.1,-57.8,-75.2,-68.9],
            [-50.25,-75.5,-68.7],
            [-49,68.8,70,-75.6,-67.3],
            [-47.75,-75.2,-65.8],
            [-46.5,168.2,169.6,-75.5,-67.3],
            [-45.25,166.9,171,-74.6,-66.8],
            [-44,168.7,172,-73.1,-65.3],
            [-42.75,145.5,148,170.9,173.4,-74.2,-73.5,-72.8,-64],
            [-41.5,144.9,148.3,172,174.2,175.1,175.6,-74,-65.1],
            [-40.25,175.1,176.8,-73.7,-62.3],
            [-39,174.2,178.1,146.3,146.4,-73.3,-62.3],
            [-37.75,174.7,176.4,177.8,178.5,140.4,149.5,-73.5,-57.4],
            [-36.5,174.3,174.8,139.7,150.1,-72.9,-56.7],
            [-35.25,173.1,174.3,136.8,136.9,138.4,150.7,-72.4,-57.3],
            [-34,115,119.9,122.2,122.2,135.2,136.5,137.6,151.2,-71.9,-58.4,-58.3,-53.5,18.3,18.4,18.4,22.2],
            [-32.75,115.7,125,134.2,152.1,-71.5,-52.5,18,28.2],
            [-31.5,115.6,131.2,131.3,152.9,-71.6,-51.3,18.1,29.7],
            [-30.25,115.1,153.1,-71.4,-50.2,17.3,30.7],
            [-29,114.8,153.5,-71.5,-49.3,16.6,31.9],
            [-27.75,114.1,153.4,-71,-48.6,15.6,32.5],
            [-26.5,113.5,113.7,113.8,153.2,-70.8,-48.6,15.1,32.9],
            [-25.25,44.6,46.1,113.9,152.8,-70.7,-48,14.7,33.3],
            [-24,43.7,47.5,113.5,151.5,-70.5,-46.1,14.4,35.5],
            [-22.75,43.3,47.8,113.8,150.8,-70.3,-41.9,14.4,35.5],
            [-21.5,165.3,166.3,43.4,48.2,115.4,149.4,-70.1,-40.9,13.7,35.3],
            [-20.25,164.1,164.7,44.3,48.6,118.8,148.6,-70.1,-40.3,13.1,34.7],
            [-19,44.3,49.1,121.5,146.5,-70.3,-39.7,12.6,35.7],
            [-17.75,177.3,178.7,44,49.5,122.3,146.2,-71.4,-39.2,11.8,37.2],
            [-16.5,178.9,180,-180,-179.9,167.4,167.8,44.4,49.9,122.9,123.1,123.6,137.9,141.2,145.6,-73.2,-39,11.7,39.7],
            [-15.25,166.6,167.2,46.8,50.5,124.7,135.9,141.6,145.3,-75.3,-38.9,12,40.5],
            [-14,48,50.1,126.4,127.4,129.7,135.9,141.6,143.7,-76.3,-38.9,12.3,40.6],
            [-12.75,48.9,49.7,130.5,136.8,141.8,143.5,-76.8,-38.2,13.1,40.6],
            [-11.5,132.3,133.2,142.1,142.8,-77.5,-37.3,13.7,40.4],
            [-10.25,161.3,161.4,120.3,120.5,123.5,124,148.7,150.7,-78.2,-36.2,13.3,40.2],
            [-9,160.9,161.2,124.7,126.2,116.8,117.5,140.9,143.4,146.6,148.7,-78.7,-35.1,12.9,39.5],
            [-7.75,158.6,159.2,108.2,108.3,109.5,114.3,138,144.4,145.1,147.7,-79.5,-34.8,13,39.2],
            [-6.5,105.6,108.5,110.7,110.9,134.2,134.5,155.1,156,138.5,147.8,-80.6,-35,12.4,38.8],
            [-5.25,154.5,154.7,149.9,150.2,151,152.1,137.6,145.9,119.4,120.4,122.3,123.2,104.1,105.8,-81.2,-35.5,12,39],
            [-4,152.5,153,132.9,133.4,134.4,144.8,119.6,120.4,121.4,122.6,102.4,105.9,114.8,115.1,116.1,116.2,-81.1,-38.2,11.1,39.7],
            [-2.75,150.7,151.4,132.2,134.4,135.9,141.4,118.8,120.7,121,122.1,101.4,105.9,110.2,116.5,-79.8,-42.1,9.9,40.2],
            [-1.5,131.3,134.2,119.3,122.4,100.6,104.5,109.9,116.6,-80.9,-45,9,41.8],
            [-0.25,119.7,120.1,127.7,128,99.7,103.7,109.1,117.5,-80.4,-48.6,9.1,42.6],
            [1,120.5,121.8,124.2,124.9,127.4,128.7,99,102.8,109,118.9,-79.5,-50,9.5,44],
            [2.25,98,100.5,111.3,118,-78.7,-50.6,9.6,45.8,102.2,104],
            [3.5,96.9,99.3,113.4,117.5,-77.4,-51,9.5,47.1,101.1,103.4],
            [4.75,95.6,97.9,114.4,118.5,-77.3,-52.1,-8.8,-6.4,-2.1,-1.8,5.5,8.4,8.5,48.1,100.6,103.4],
            [6,116.1,117.7,124.5,125.7,80.3,80.5,-77.3,-57.2,-55.3,-54.9,-10.5,1.3,4.6,49,100.3,102.5],
            [7.25,121.9,122.6,124.2,125.8,125.8,126.5,79.8,81.7,-80.9,-80.6,-77.9,-58.5,-12.4,49.7,99.6,100.6],
            [8.5,123.2,123.6,124.6,126.4,79.8,81.3,117.3,117.4,-83.6,-79.9,-78.5,-60,-13.2,50.3,77,78.1,98.2,100.2],
            [9.75,125.4,125.4,80.1,80.2,122.4,123.5,118.4,118.8,-85.3,-84.9,-84.7,-82.7,-75.7,-72,-71.1,-61.4,-13.9,50.7,76.3,79,98.5,99.2,105,106.6],
            [11,123.9,124.1,119.3,119.6,122,122.9,124.4,125,-85.8,-83.7,-75,-71.6,-71.3,-68.4,-15.1,43.6,47.2,51,75.9,79.9,98.6,99.5,103.2,108.4],
            [12.25,124.5,125.4,121.2,121.3,-86.9,-83.6,-71.9,-71.3,-16.6,43.3,75.1,79.9,98.4,100,102.5,109.2],
            [13.5,122.3,122.9,123,123.9,-89.6,-83.5,-16.7,42.1,43.2,47,74.7,80.3,98.2,109.3],
            [14.75,120.3,120.7,120.7,121.6,-92.4,-83.3,-17.6,40.8,42.9,49.7,74.4,80.1,97.8,109],
            [16,119.9,121.8,-97.6,-95.5,-94.1,-88.9,-86,-86,-16.5,39.2,42.8,52.2,73.5,80.9,94.3,95.8,97.6,108.3],
            [17.25,120.4,122.4,-101,-88.3,-16.3,38.8,42.3,55.3,73.3,82.5,94.5,107],
            [18.5,120.7,121.3,-67.1,-66.2,-77.9,-77.6,-74.4,-73.2,-72.6,-68.4,108.7,110,-103.7,-94.8,-93,-88.3,-88.1,-87.8,-16.2,37.7,41.3,56.6,73,84.1,94.1,106.1],
            [19.75,-73.3,-71.9,-71.7,-70.5,109,111,-156.1,-155,-105.3,-96.5,-90.6,-87.6,-16.3,37.1,40.7,57.7,72.8,85.6,93.6,105.9],
            [21,-156.6,-156.6,-78.4,-75.6,-105.3,-97.3,-90.3,-86.8,-17.1,37.2,39.3,58.8,70.3,71.8,72.7,87,92.2,107.2,109.6,110.7],
            [22.25,-84.4,-83.4,-81.9,-78,120.6,120.9,-105.7,-97.8,-16.5,36.6,39,59.8,69.4,90.5,91.8,113.5,114.1,114.2],
            [23.5,120.1,121.4,-110.4,-109.5,-106.7,-97.7,-16.1,35.5,38.6,58.8,68.4,117.1],
            [24.75,-78.3,-77.7,120.9,121.9,-112.2,-110.7,-108.1,-97.6,-15,35,37.2,51.4,54.6,56.5,67.1,118.8],
            [26,-77.3,-77.1,-112.3,-111.4,-109.4,-97.2,-81.8,-80.1,-14.6,34.2,36.5,50.1,51,51.4,56,56.4,57.3,119.7],
            [27.25,-114.6,-112.3,-110.4,-97.4,-82.6,-80.2,-13.4,33.6,35.7,49.4,52.9,120.5],
            [28.5,-114.2,-113.2,-111.8,-96.2,-82.7,-80.6,-11.3,32.9,33.1,34.5,34.8,48.4,51.1,121.8],
            [29.75,-115.6,-114.3,-112.6,-93.5,-93.1,-89.4,-85.4,-84.9,-83.5,-81.2,-9.7,32.3,32.5,48.1,50.3,122.1],
            [31,-116.4,-114.8,-113.2,-81.4,-9.8,17.2,20,28.5,29.2,31.9,32,33.3,33.8,121.9],
            [32.25,130.4,131.6,-117,-80.6,-9.4,15.3,20.2,23.2,34.8,121.4],
            [33.5,132.4,133.7,133.8,134.5,130,131.5,135.7,135.8,-117.8,-79.1,-8.1,11,35.3,120.6],
            [34.75,32.5,33.4,131.9,139.2,-120.7,-76.6,-6.5,10.7,36,119.5,126.4,127.9],
            [36,136,140.7,-121.6,-75.8,-5.7,-5.3,0,10.6,36,120.4,126.4,129.5],
            [37.25,13.4,15.3,136.7,136.8,138,141,-122.4,-76.3,-76,-75.9,-8.8,-1.6,9.2,10.1,21.5,22.8,27.3,50.3,53.9,119.4,119.8,122.4,126.6,129.3],
            [38.5,139.6,141.3,-123.3,-76.5,-76.3,-75.1,-9.4,-0.2,15.8,16.4,21,23.5,26.5,48.9,53.8,117.7,125,128.4],
            [39.75,8.4,9.7,140,141.9,-123.9,-74.2,-9.1,-0.1,15.6,16.5,20,22.8,26.5,49.5,53.3,119.5,121.4,123.4,124.6,127.5],
            [41,8.9,9.4,140.2,141.5,-124.2,-73.5,-73.2,-72.1,-8.8,0.8,13.8,17.2,19.4,27.6,29.1,38.2,38.7,49.3,54.7,129.7],
            [42.25,8.5,9.5,139.9,141.4,142.6,143.4,-124.3,-70.8,-9,3,11.3,14.7,18.9,27.9,41.6,48.2,52.6,130.4,130.6,130.8],
            [43.5,141.4,145.5,-124.2,-70.3,-8.5,-4.9,-1.8,7.1,10.3,13.6,16,28.3,39.9,47.6,51.2,135],
            [44.75,141.7,142.9,-124,-67.1,-65.6,-63,-1.3,12.3,14.9,28.8,33.4,34.8,37.4,46.8,51.3,136.4],
            [46,-63,-62.7,142.1,142.1,-124,-63.9,-61.4,-59.9,-1.2,30.3,33.4,35,38,48.8,53.2,137.9],
            [47.25,-55.5,-54.9,-54.1,-52.8,142,143.1,-124.2,-122.7,-122.4,-70.6,-69.9,-64.9,-2.5,39,39.1,138.8],
            [48.5,-124.5,-123.5,-59.2,-53,141.9,142.8,-122.6,-69.1,-68.1,-64.5,-4.6,140.1],
            [49.75,-64.3,-63.1,-127,-125.2,-58,-55.7,142.1,144.2,-124.4,-67,-1.9,-1.9,0.2,140.4],
            [51,-57.1,-55.9,142.2,143.5,-4.6,1,-127.5,-58.9,1.9,140.6],
            [52.25,-131.7,-131.3,141.6,143.2,-9.6,-6.8,-4.4,1.6,-127.9,-81.5,-78.8,-55.7,4.2,141.4,156.3,158.3],
            [53.5,-133.1,-131.9,142.1,143,-9.5,-6.1,-3.1,0.1,-129.3,-82.2,-78.9,-56,6,6.4,6.9,140.8,155.9,160.1],
            [54.75,-8.2,-6,-4.6,-1.2,-164.5,-162.9,-130.5,-82.3,-79.5,-57.6,8.5,9.9,17.2,18.2,19.8,135.2,155.6,161.8],
            [56,11.9,12.4,-5.6,-3.1,-160.7,-158.4,-132.1,-87.3,-77,-61,8.1,10.2,12.7,14.5,21.1,137.2,155.6,162.1],
            [57.25,-154.6,-152.8,-6,-2.1,-158.4,-156.4,-133.6,-92.4,-91.1,-90.7,-76.7,-61.7,9.5,10.5,11.9,16.5,21.5,23.1,24.2,139.2,156.6,163.2],
            [58.5,-5.1,-3.1,-159.2,-158.9,-157.4,-153.8,-137.8,-93.1,-78,-68,-66.9,-62.8,5.9,8.7,11.2,16.8,23.6,141.3,159,162.3],
            [59.75,-162.1,-153.2,-151.9,-149.5,-140.9,-94.6,-77.5,-69.5,-65.3,-64.1,5.3,18.5,28.5,154.2,160.9,163.5,164.7,164.9],
            [61,-165.4,-151.3,-150.5,-94.1,-77.8,-69.6,5.1,17.5,21.4,156.1,159.8,161.2,163.4,172.3,-48.5,-42.9],
            [62.25,-80.1,-79.4,-83.8,-82.9,-165.5,-92.8,-78.1,-75.4,-74.5,-73.3,-68.3,-66.3,5.4,17.6,21.3,163.1,164.3,176.4,-49.8,-42.6],
            [63.5,-171.8,-169.9,-85.8,-84.3,-81.6,-80.7,-18.7,-18.6,-162.3,-161.9,-161.4,-90.7,-72.1,-68.4,-68,-64.7,8.6,19.5,22,178.7,-51.5,-41.2],
            [64.75,-86.2,-82.7,-23.3,-14.3,-175.2,-172.5,-166.5,-161.5,-160.9,-87.4,-78.4,-66,10.9,21.3,24.4,34.9,36.6,38.7,40.4,179.3,-52.2,-40.7],
            [66,-23.9,-21.2,-19.8,-17.8,-17.8,-14.7,-180,-179.3,-178.8,-169.9,-167,-86.1,-74.2,-68.1,-66.1,-62.4,12.5,23.9,23.9,34.6,38.4,38.4,41,180,-53.5,-36.3],
            [67.25,-77.1,-75.6,-180,-175,-163.9,-87.4,-87.3,-81.4,-72.7,-63.9,14.1,41.1,43.8,45.6,48,72.6,74.2,180,-53.9,-33.5],
            [68.5,-180,-178.5,-166.6,-114.2,-108.5,-105.2,-98.1,-97.3,-94.5,-90.6,-90.5,-88.1,-85.8,-81.5,-74.7,-68,16.3,38.4,43.5,44.1,52.3,54,57.4,59.5,60.3,67.2,69,73.5,74.6,180,-52.4,-27.6],
            [69.75,-98.9,-96.8,-163,-141.3,-132.1,-126.3,-125.2,-124.4,-122.8,-121.3,-95.5,-92.3,-85.5,-83.5,-117,-101,-81.4,-81.2,-77.3,-67.5,19,30.8,31.7,32.6,60.4,61.5,67.1,72.7,73.7,159.7,170.1,176.5,-54.7,-51.4,-50.9,-23.5],
            [71,178.8,180,-180,-178.2,-157.6,-154.8,-96.4,-92.5,-117.9,-104.5,-89,-71.3,-123.2,-122.6,53.5,56.9,24.5,25.8,26.5,29,66.7,72.5,73.8,130.5,131.5,152.4,156.3,157.4,-52.6,-25.3,-24.6,-21.9],
            [72.25,-118.6,-108.7,-107.8,-105.1,-90.2,-80.7,-79.5,-75.6,-101.7,-96.6,-95.5,-93.9,-125.5,-119.7,52.5,55.4,68.8,72.8,74.8,75.7,77.5,79.9,81,128.8,139.3,148.8,-55.1,-24.4,-22.6,-22.3],
            [73.5,-106.8,-104.8,-80.9,-77.6,-88.5,-86.2,-83.9,-81.9,-101.2,-97.1,140.2,143.4,-95.9,-91.1,-124.2,-115.6,54.1,57.2,80.5,113.4,113.8,118.8,123.2,127.2,-55.9,-20.7],
            [74.75,148.5,149.8,-96,-93.9,138.5,139.9,-113.7,-110.3,55.8,59.9,-91.7,-80.2,86.5,111.4,-57.5,-20.1],
            [76,137.9,142.1,-102.5,-97.7,-116.6,-112.2,-109.9,-108,-107,-106.6,59.9,66.5,-93.2,-90.6,-122.1,-120.5,93.2,96.4,97,113.8,-60.8,-19.8],
            [77.25,-119.9,-116.3,101.9,105.4,14.2,17.4,-87.8,-79.6,-69.4,-19],
            [78.5,-112.5,-110.3,-98.6,-95.8,-104.8,-100.3,100.2,105.2,12.1,19,-93.3,-88.5,-87.7,-75.5,-72.6,-19.7],
            [79.75,11.2,13.6,15.2,18.1,20,26.6,93,100.2,-96.1,-87.1,-86.5,-71.8,-65.3,-18.3],
            [81,93.7,96.9,-94.3,-91.8,-89.7,-67.5,-64.8,-13.9],
            [82.25,-87.3,-62.5,-51.3,-49.2,-46.9,-29.1],
            [83.5,-38.8,-26.9],
            [84.75],
            [86],
            [87.25],
            [88.5],
            [89.75]];
    }
})();

/*
MIT License

Copyright (c) 2026 Lucas Marques

Permission is hereby granted, free of charge, to any person obtaining a copy
of this software and associated documentation files (the "Software"), to deal
in the Software without restriction, including without limitation the rights
to use, copy, modify, merge, publish, distribute, sublicense, and/or sell
copies of the Software, and to permit persons to whom the Software is
furnished to do so, subject to the following conditions:

The above copyright notice and this permission notice shall be included in all
copies or substantial portions of the Software.

THE SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND, EXPRESS OR
IMPLIED, INCLUDING BUT NOT LIMITED TO THE WARRANTIES OF MERCHANTABILITY,
FITNESS FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT. IN NO EVENT SHALL THE
AUTHORS OR COPYRIGHT HOLDERS BE LIABLE FOR ANY CLAIM, DAMAGES OR OTHER
LIABILITY, WHETHER IN AN ACTION OF CONTRACT, TORT OR OTHERWISE, ARISING FROM,
OUT OF OR IN CONNECTION WITH THE SOFTWARE OR THE USE OR OTHER DEALINGS IN THE
SOFTWARE.
*/
