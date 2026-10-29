/* 球面渲染器：截角二十面体拼片、等距圆柱投影海岸线与压纹表面，共用同一组球面坐标。 */
(() => {
    'use strict';

    const dot = (a, b) => a[0] * b[0] + a[1] * b[1] + a[2] * b[2];
    const cross = (a, b) => [
        a[1] * b[2] - a[2] * b[1], a[2] * b[0] - a[0] * b[2], a[0] * b[1] - a[1] * b[0]
    ];
    const unit = v => v.map(n => n / Math.hypot(...v));
    const distance = (a, b) => Math.hypot(...a.map((v, i) => v - b[i]));
    const trimCorner = (a, b) => unit(a.map((v, i) => 2 * v + b[i]));

    // Each face carries distances to its own geodesic edges. The leather grooves
    // remain continuous across the curved panels, independently of triangulation.
    function ballVertices() {
        const phi = (1 + Math.sqrt(5)) / 2;
        const ico = [];
        for (const a of [-1, 1]) {
            for (const b of [-phi, phi]) ico.push([0, a, b], [a, b, 0], [b, 0, a]);
        }
        const adjacent = (a, b) => Math.abs(distance(a, b) - 2) < 0.00001;
        const panels = [];
        for (let i = 0; i < ico.length; i++) {
            const a = ico[i];
            const axis = unit(a);
            const tangent = unit(cross(axis, [0, 1, 0]));
            const bitangent = cross(axis, tangent);
            const pentagon = ico.filter(b => adjacent(a, b)).map(b => trimCorner(a, b));
            const angle = v => Math.atan2(dot(v, bitangent), dot(v, tangent));
            panels.push(pentagon.sort((p, q) => angle(p) - angle(q)));
            for (let j = i + 1; j < ico.length; j++) {
                const b = ico[j];
                if (!adjacent(a, b)) continue;
                for (let k = j + 1; k < ico.length; k++) {
                    const c = ico[k];
                    if (adjacent(a, c) && adjacent(b, c)) {
                        panels.push([trimCorner(a, b), trimCorner(b, a), trimCorner(b, c),
                            trimCorner(c, b), trimCorner(c, a), trimCorner(a, c)]);
                    }
                }
            }
        }
        const data = [];
        const steps = 7;
        for (const corners of panels) {
            const centre = unit(corners.reduce((s, p) => s.map((n, i) => n + p[i]), [0, 0, 0]));
            const planes = corners.map((p, i) => {
                const plane = unit(cross(p, corners[(i + 1) % corners.length]));
                return dot(plane, centre) < 0 ? plane.map(n => -n) : plane;
            });
            function emit(v) {
                const ds = planes.map(p => dot(v, p));
                if (ds.length === 5) ds.push(1);
                data.push(...v, ...ds, corners.length === 5 ? 1 : 0);
            }
            corners.forEach((a, side) => {
                const b = corners[(side + 1) % corners.length];
                const point = (i, j) => unit(centre.map((n, k) =>
                    n * (steps - i - j) + a[k] * i + b[k] * j));
                for (let i = 0; i < steps; i++) {
                    for (let j = 0; i + j < steps; j++) {
                        emit(point(i, j)); emit(point(i + 1, j)); emit(point(i, j + 1));
                        if (i + j + 1 < steps) {
                            emit(point(i + 1, j)); emit(point(i + 1, j + 1)); emit(point(i, j + 1));
                        }
                    }
                }
            });
        }
        return new Float32Array(data);
    }

    const vertex = `
        attribute vec3 position, edgesA, edgesB;
        attribute float pentagon;
        uniform mat3 camera;
        uniform vec2 scale;
        varying vec3 world, normal, edgeA, edgeB;
        varying float pent;
        void main() {
            world = position;
            normal = camera * position;
            edgeA = edgesA; edgeB = edgesB; pent = pentagon;
            gl_Position = vec4(normal.xy * scale, -normal.z * 0.98, 1.0);
        }`;
    const fragment = `
        precision highp float;
        uniform sampler2D coastline, leather;
        uniform vec2 texel, pointer;
        uniform float accent;
        varying vec3 world, normal, edgeA, edgeB;
        varying float pent;
        const float PI = 3.14159265;
        float inkLine(float a, float b, float d) { return 1.0 - smoothstep(a, b, d); }
        void main() {
            vec3 p = normalize(world), n = normalize(normal);
            vec2 geo = vec2(atan(p.x, p.z) / (2.0 * PI) + 0.5, 0.5 - asin(clamp(p.y,-1.0,1.0)) / PI);
            float land = texture2D(coastline, geo).r;
            float coastNW = texture2D(coastline, geo - texel * 1.8).r;
            float coastSE = texture2D(coastline, geo + texel * 1.8).r;
            vec3 grain = texture2D(leather, geo * vec2(13.0, 6.5)).rgb;
            vec3 ocean = mix(vec3(0.11,0.34,0.35), vec3(0.036,0.12,0.14), pent);
            vec3 brass = mix(vec3(0.80,0.69,0.46), vec3(0.55,0.42,0.25), pent);
            if (accent > 0.5 && accent < 1.5) brass *= vec3(1.09,0.89,0.84);
            if (accent >= 1.5) ocean *= vec3(0.85,1.13,1.01);
            vec3 pigment = mix(ocean, brass, land);
            vec2 gridDist = abs(fract(geo * vec2(24.0,12.0) + 0.5) - 0.5);
            float grid = inkLine(0.002,0.020,min(gridDist.x,gridDist.y));
            pigment = mix(pigment, vec3(0.78,0.72,0.53), grid * mix(0.28,0.14,land));
            pigment += (coastNW - coastSE) * vec3(0.145,0.13,0.085);
            pigment *= 0.95 + 0.095 * grain.r;
            float gap = min(min(min(edgeA.x,edgeA.y),edgeA.z),min(min(edgeB.x,edgeB.y),edgeB.z));
            float joint = inkLine(0.0017,0.009,gap);
            float welt = inkLine(0.008,0.023,gap) * (1.0 - joint);
            pigment = mix(pigment,vec3(0.81,0.66,0.41),0.43 * welt);
            pigment = mix(pigment,vec3(0.035,0.045,0.041),0.88 * joint);
            vec3 light = normalize(vec3(-0.48 + pointer.x * 0.16,0.62 - pointer.y * 0.12,0.66));
            float diffuse = max(dot(n,light),0.0);
            vec3 halfVector = normalize(light + vec3(0.0,0.0,1.0));
            float gloss = pow(max(dot(n,halfVector),0.0),21.0) * (0.60 + 0.40 * grain.g);
            float rim = pow(1.0 - max(n.z,0.0),3.8);
            vec3 colour = pigment * (0.32 + 0.84 * diffuse) +
                vec3(0.99,0.86,0.66) * gloss * (0.16 + 0.11 * land) * (1.0 - joint);
            colour += vec3(0.31,0.53,0.48) * rim * 0.41;
            colour += vec3(0.98,0.78,0.49) * rim * max(dot(light.xy,n.xy),0.0) * 0.52;
            gl_FragColor = vec4(colour, 1.0);
        }`;

    function uploadGrain(gl) {
        const size = 128;
        const pixels = new Uint8Array(size * size * 4);
        let seed = 6289;
        for (let i = 0; i < pixels.length; i += 4) {
            seed = (Math.imul(1664525, seed) + 1013904223) >>> 0;
            pixels[i] = seed >>> 24; pixels[i + 1] = (seed >>> 12) & 255;
            pixels[i + 2] = 0; pixels[i + 3] = 255;
        }
        gl.texImage2D(gl.TEXTURE_2D,0,gl.RGBA,size,size,0,gl.RGBA,gl.UNSIGNED_BYTE,pixels);
        gl.generateMipmap(gl.TEXTURE_2D);
        gl.texParameteri(gl.TEXTURE_2D,gl.TEXTURE_MIN_FILTER,gl.LINEAR_MIPMAP_LINEAR);
    }

    window.createAtlasRenderer = function (canvas, mapImage) {
        const gl = canvas.getContext('webgl', {alpha:true, antialias:true, depth:true, powerPreference:'low-power'});
        if (!gl) throw new Error('WebGL is unavailable.');
        const shaders = [];
        const textures = [];
        const program = gl.createProgram(), mesh = gl.createBuffer();
        function dispose() {
            textures.forEach(t => gl.deleteTexture(t));
            shaders.forEach(s => gl.deleteShader(s));
            gl.deleteBuffer(mesh); gl.deleteProgram(program);
        }
        try {
            for (const [type, source] of [[gl.VERTEX_SHADER, vertex], [gl.FRAGMENT_SHADER, fragment]]) {
                const shader = gl.createShader(type);
                shaders.push(shader);
                gl.shaderSource(shader, source); gl.compileShader(shader);
                if (!gl.getShaderParameter(shader,gl.COMPILE_STATUS)) throw new Error(gl.getShaderInfoLog(shader));
                gl.attachShader(program,shader);
            }
            gl.linkProgram(program);
            if (!gl.getProgramParameter(program,gl.LINK_STATUS)) throw new Error(gl.getProgramInfoLog(program));
            gl.useProgram(program);
            const data = ballVertices();
            const count = data.length / 10;
            gl.bindBuffer(gl.ARRAY_BUFFER,mesh);
            gl.bufferData(gl.ARRAY_BUFFER,data,gl.STATIC_DRAW);
            for (const [key,size,offset] of [['position',3,0],['edgesA',3,3],['edgesB',3,6],['pentagon',1,9]]) {
                const loc = gl.getAttribLocation(program,key);
                gl.enableVertexAttribArray(loc);
                gl.vertexAttribPointer(loc,size,gl.FLOAT,false,40,offset*4);
            }
            const loc = {};
            for (const key of ['camera','scale','coastline','leather','texel','pointer','accent']) {
                loc[key] = gl.getUniformLocation(program,key);
            }
            for (const [i,key] of ['coastline','leather'].entries()) {
                const texture = gl.createTexture(); textures.push(texture);
                gl.activeTexture(gl.TEXTURE0+i); gl.bindTexture(gl.TEXTURE_2D,texture);
                gl.uniform1i(loc[key],i);
                gl.texParameteri(gl.TEXTURE_2D,gl.TEXTURE_MAG_FILTER,gl.LINEAR);
                if (key === 'leather') {
                    uploadGrain(gl);
                } else {
                    gl.texParameteri(gl.TEXTURE_2D,gl.TEXTURE_WRAP_S,gl.CLAMP_TO_EDGE);
                    gl.texParameteri(gl.TEXTURE_2D,gl.TEXTURE_WRAP_T,gl.CLAMP_TO_EDGE);
                    gl.texParameteri(gl.TEXTURE_2D,gl.TEXTURE_MIN_FILTER,gl.LINEAR);
                    gl.texImage2D(gl.TEXTURE_2D,0,gl.RGBA,gl.RGBA,gl.UNSIGNED_BYTE,mapImage);
                    const w = mapImage.naturalWidth || mapImage.width, h = mapImage.naturalHeight || mapImage.height;
                    gl.uniform2f(loc.texel,1/w,1/h);
                }
            }
            gl.enable(gl.DEPTH_TEST);
            gl.clearColor(0,0,0,0);
            function draw({yaw = -1.60, pitch = 0.38, x = 0, y = 0, accent = 0} = {}) {
                const w = canvas.width, h = canvas.height;
                const sy = Math.sin(yaw), cy = Math.cos(yaw), sp = Math.sin(pitch), cp = Math.cos(pitch);
                // Right, north and camera-facing axes are rows of the view matrix.
                gl.viewport(0,0,w,h);
                gl.uniformMatrix3fv(loc.camera,false,[
                    cy,-sy*sp,sy*cp, 0,cp,sp, -sy,-cy*sp,cy*cp
                ]);
                gl.uniform2f(loc.scale,0.94*Math.min(w,h)/w,0.94*Math.min(w,h)/h);
                gl.uniform2f(loc.pointer,x,y);
                gl.uniform1f(loc.accent, typeof accent === 'number' ? accent : ['final','bronze','opening'].indexOf(accent));
                gl.clear(gl.COLOR_BUFFER_BIT | gl.DEPTH_BUFFER_BIT);
                gl.drawArrays(gl.TRIANGLES,0,count);
            }
            return {draw, dispose};
        } catch (error) {
            dispose();
            throw error;
        }
    };
})();
