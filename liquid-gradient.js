(() => {
    "use strict";

    if (!window.THREE) {
        console.warn("Three.js ist nicht geladen.");
        return;
    }

    let liquidApp = null;
    const isAndroid = navigator.userAgentData?.platform === "Android" || /\bAndroid\b/i.test(navigator.userAgent);
    let androidStarted = false;

    function initLiquidGradient() {
        if (isAndroid && androidStarted) {
            return;
        }
        const existingCanvas = document.getElementById("webGLApp");
        if (existingCanvas) {
            existingCanvas.remove();
        }

        try {
            liquidApp = new LiquidGradientApp();
        } catch (error) {
            if (!isAndroid || !/^Error creating WebGL context/i.test(error?.message || "")) {
                throw error;
            }
        }
        androidStarted = isAndroid;
    }

    class TouchTexture {
        constructor() {
            this.size = 64;
            this.width = this.height = this.size;
            this.maxAge = 64;
            this.radius = 0.25 * this.size;
            this.speed = 1 / this.maxAge;
            this.trail = [];
            this.last = null;
            this.initTexture();
        }

        initTexture() {
            this.canvas = document.createElement("canvas");
            this.canvas.width = this.width;
            this.canvas.height = this.height;
            this.ctx = this.canvas.getContext("2d");
            this.ctx.fillStyle = "black";
            this.ctx.fillRect(0, 0, this.canvas.width, this.canvas.height);
            this.texture = new THREE.Texture(this.canvas);
        }

        update() {
            this.clear();

            for (let i = this.trail.length - 1; i >= 0; i--) {
                const point = this.trail[i];
                const f = point.force * this.speed * (1 - point.age / this.maxAge);

                point.x += point.vx * f;
                point.y += point.vy * f;
                point.age++;

                if (point.age > this.maxAge) {
                    this.trail.splice(i, 1);
                } else {
                    this.drawPoint(point);
                }
            }

            this.texture.needsUpdate = true;
        }

        clear() {
            this.ctx.fillStyle = "black";
            this.ctx.fillRect(0, 0, this.canvas.width, this.canvas.height);
        }

        addTouch(point) {
            let force = 0;
            let vx = 0;
            let vy = 0;

            if (this.last) {
                const dx = point.x - this.last.x;
                const dy = point.y - this.last.y;

                if (dx === 0 && dy === 0) return;

                const dd = dx * dx + dy * dy;
                const d = Math.sqrt(dd);

                vx = dx / d;
                vy = dy / d;
                force = Math.min(dd * 20000, 2.0);
            }

            this.last = { x: point.x, y: point.y };
            this.trail.push({ x: point.x, y: point.y, age: 0, force, vx, vy });
        }

        drawPoint(point) {
            const pos = {
                x: point.x * this.width,
                y: (1 - point.y) * this.height
            };

            let intensity = 1;

            if (point.age < this.maxAge * 0.3) {
                intensity = Math.sin((point.age / (this.maxAge * 0.3)) * (Math.PI / 2));
            } else {
                const t = 1 - (point.age - this.maxAge * 0.3) / (this.maxAge * 0.7);
                intensity = -t * (t - 2);
            }

            intensity *= point.force;

            const radius = this.radius;
            const color = `${((point.vx + 1) / 2) * 255}, ${((point.vy + 1) / 2) * 255}, ${intensity * 255}`;
            const offset = this.size * 5;

            this.ctx.shadowOffsetX = offset;
            this.ctx.shadowOffsetY = offset;
            this.ctx.shadowBlur = radius;
            this.ctx.shadowColor = `rgba(${color}, ${0.2 * intensity})`;

            this.ctx.beginPath();
            this.ctx.fillStyle = "rgba(255,0,0,1)";
            this.ctx.arc(pos.x - offset, pos.y - offset, radius, 0, Math.PI * 2);
            this.ctx.fill();
        }
    }

    class GradientBackground {
        constructor(app) {
            this.app = app;
            this.mesh = null;

            this.uniforms = {
                uTime: { value: 0 },
                uResolution: { value: new THREE.Vector2(window.innerWidth, window.innerHeight) },
                uColor1: { value: new THREE.Vector3(1.0, 0.796, 0.016) },
                uColor2: { value: new THREE.Vector3(0.0, 0.0, 0.0) },
                uColor3: { value: new THREE.Vector3(1.0, 0.898, 0.42) },
                uColor4: { value: new THREE.Vector3(0.122, 0.122, 0.122) },
                uColor5: { value: new THREE.Vector3(1.0, 0.796, 0.016) },
                uColor6: { value: new THREE.Vector3(0.0, 0.0, 0.0) },
                uSpeed: { value: 0.5 },
                uIntensity: { value: 0.85 },
                uTouchTexture: { value: null },
                uGrainIntensity: { value: 0.02 },
                uDarkNavy: { value: new THREE.Vector3(0.0, 0.0, 0.0) },
                uGradientSize: { value: 0.6 },
                uGradientCount: { value: 12.0 },
                uColor1Weight: { value: 0.9 },
                uColor2Weight: { value: 1.4 },
                uDistortionStrength: { value: 0.2 },
                uSoft: { value: 0.0 }
            };

            const tune = window.cineluukGradient;
            if (tune) {
                const setColor = (key, value) => {
                    if (Array.isArray(value) && value.length === 3) {
                        this.uniforms[key].value.set(value[0], value[1], value[2]);
                    }
                };
                if (typeof tune.intensity === "number") this.uniforms.uIntensity.value = tune.intensity;
                if (typeof tune.gradientSize === "number") this.uniforms.uGradientSize.value = tune.gradientSize;
                if (typeof tune.color1Weight === "number") this.uniforms.uColor1Weight.value = tune.color1Weight;
                if (typeof tune.color2Weight === "number") this.uniforms.uColor2Weight.value = tune.color2Weight;
                if (typeof tune.speed === "number") this.uniforms.uSpeed.value = tune.speed;
                if (typeof tune.soft === "number") this.uniforms.uSoft.value = tune.soft;
                setColor("uColor1", tune.color1);
                setColor("uColor3", tune.color3);
                setColor("uColor5", tune.color5);
            }
        }

        init() {
            const viewSize = this.app.getViewSize();
            const geometry = new THREE.PlaneGeometry(viewSize.width, viewSize.height, 1, 1);

            const material = new THREE.ShaderMaterial({
                uniforms: this.uniforms,
                vertexShader: `
          varying vec2 vUv;
          void main() {
            gl_Position = projectionMatrix * modelViewMatrix * vec4(position, 1.0);
            vUv = uv;
          }
        `,
                fragmentShader: `
          #ifdef GL_ES
          #ifdef GL_FRAGMENT_PRECISION_HIGH
          precision highp float;
          #else
          precision mediump float;
          #endif
          #endif

          uniform float uTime;
          uniform vec2 uResolution;
          uniform vec3 uColor1;
          uniform vec3 uColor2;
          uniform vec3 uColor3;
          uniform vec3 uColor4;
          uniform vec3 uColor5;
          uniform vec3 uColor6;
          uniform float uSpeed;
          uniform float uIntensity;
          uniform sampler2D uTouchTexture;
          uniform float uGrainIntensity;
          uniform vec3 uDarkNavy;
          uniform float uGradientSize;
          uniform float uGradientCount;
          uniform float uColor1Weight;
          uniform float uColor2Weight;
          uniform float uDistortionStrength;
          uniform float uSoft;

          varying vec2 vUv;

          float grain(vec2 uv, float time) {
            vec2 grainUv = uv * uResolution * 0.5;
            float g = fract(sin(dot(grainUv + time, vec2(12.9898, 78.233))) * 43758.5453);
            return g * 2.0 - 1.0;
          }

          float dither(vec2 fragCoord) {
            return fract(52.9829189 * fract(dot(fragCoord, vec2(0.06711056, 0.00583715)))) - 0.5;
          }

          vec3 getGradientColor(vec2 uv, float time) {
            float gradientRadius = uGradientSize * 1.18;

            vec2 center1 = vec2(0.5 + sin(time * uSpeed * 0.4) * 0.4, 0.5 + cos(time * uSpeed * 0.5) * 0.4);
            vec2 center2 = vec2(0.5 + cos(time * uSpeed * 0.6) * 0.5, 0.5 + sin(time * uSpeed * 0.45) * 0.5);
            vec2 center3 = vec2(0.5 + sin(time * uSpeed * 0.35) * 0.45, 0.5 + cos(time * uSpeed * 0.55) * 0.45);
            vec2 center4 = vec2(0.5 + cos(time * uSpeed * 0.5) * 0.4, 0.5 + sin(time * uSpeed * 0.4) * 0.4);
            vec2 center5 = vec2(0.5 + sin(time * uSpeed * 0.7) * 0.35, 0.5 + cos(time * uSpeed * 0.6) * 0.35);
            vec2 center6 = vec2(0.5 + cos(time * uSpeed * 0.45) * 0.5, 0.5 + sin(time * uSpeed * 0.65) * 0.5);
            vec2 center7 = vec2(0.5 + sin(time * uSpeed * 0.55) * 0.38, 0.5 + cos(time * uSpeed * 0.48) * 0.42);
            vec2 center8 = vec2(0.5 + cos(time * uSpeed * 0.65) * 0.36, 0.5 + sin(time * uSpeed * 0.52) * 0.44);
            vec2 center9 = vec2(0.5 + sin(time * uSpeed * 0.42) * 0.41, 0.5 + cos(time * uSpeed * 0.58) * 0.39);
            vec2 center10 = vec2(0.5 + cos(time * uSpeed * 0.48) * 0.37, 0.5 + sin(time * uSpeed * 0.62) * 0.43);
            vec2 center11 = vec2(0.5 + sin(time * uSpeed * 0.68) * 0.33, 0.5 + cos(time * uSpeed * 0.44) * 0.46);
            vec2 center12 = vec2(0.5 + cos(time * uSpeed * 0.38) * 0.39, 0.5 + sin(time * uSpeed * 0.56) * 0.41);

            float influence1 = 1.0 - smoothstep(0.0, gradientRadius, length(uv - center1));
            float influence2 = 1.0 - smoothstep(0.0, gradientRadius, length(uv - center2));
            float influence3 = 1.0 - smoothstep(0.0, gradientRadius, length(uv - center3));
            float influence4 = 1.0 - smoothstep(0.0, gradientRadius, length(uv - center4));
            float influence5 = 1.0 - smoothstep(0.0, gradientRadius, length(uv - center5));
            float influence6 = 1.0 - smoothstep(0.0, gradientRadius, length(uv - center6));
            float influence7 = 1.0 - smoothstep(0.0, gradientRadius, length(uv - center7));
            float influence8 = 1.0 - smoothstep(0.0, gradientRadius, length(uv - center8));
            float influence9 = 1.0 - smoothstep(0.0, gradientRadius, length(uv - center9));
            float influence10 = 1.0 - smoothstep(0.0, gradientRadius, length(uv - center10));
            float influence11 = 1.0 - smoothstep(0.0, gradientRadius, length(uv - center11));
            float influence12 = 1.0 - smoothstep(0.0, gradientRadius, length(uv - center12));

            vec2 accentAnchor = vec2(0.50, 0.08);
            center1 = mix(center1, accentAnchor, 0.20);
            center3 = mix(center3, accentAnchor, 0.20);
            center5 = mix(center5, accentAnchor, 0.20);
            center7 = mix(center7, accentAnchor, 0.20);
            center9 = mix(center9, accentAnchor, 0.20);
            center11 = mix(center11, accentAnchor, 0.20);
            influence1 = 1.0 - smoothstep(0.0, gradientRadius, length(uv - center1));
            influence3 = 1.0 - smoothstep(0.0, gradientRadius, length(uv - center3));
            influence5 = 1.0 - smoothstep(0.0, gradientRadius, length(uv - center5));
            influence7 = 1.0 - smoothstep(0.0, gradientRadius, length(uv - center7));
            influence9 = 1.0 - smoothstep(0.0, gradientRadius, length(uv - center9));
            influence11 = 1.0 - smoothstep(0.0, gradientRadius, length(uv - center11));

            vec3 color = vec3(0.0);
            float totalInfluence = 0.0;

            color += uColor1 * influence1 * uColor1Weight;
            totalInfluence += influence1 * uColor1Weight;
            color += uColor2 * influence2 * uColor2Weight;
            totalInfluence += influence2 * uColor2Weight;
            color += uColor3 * influence3 * uColor1Weight;
            totalInfluence += influence3 * uColor1Weight;
            color += uColor4 * influence4 * uColor2Weight;
            totalInfluence += influence4 * uColor2Weight;
            color += uColor5 * influence5 * uColor1Weight;
            totalInfluence += influence5 * uColor1Weight;
            color += uColor6 * influence6 * uColor2Weight;
            totalInfluence += influence6 * uColor2Weight;
            color += uColor1 * influence7 * uColor1Weight;
            totalInfluence += influence7 * uColor1Weight;
            color += uColor2 * influence8 * uColor2Weight;
            totalInfluence += influence8 * uColor2Weight;
            color += uColor3 * influence9 * uColor1Weight;
            totalInfluence += influence9 * uColor1Weight;
            color += uColor4 * influence10 * uColor2Weight;
            totalInfluence += influence10 * uColor2Weight;
            color += uColor5 * influence11 * uColor1Weight;
            totalInfluence += influence11 * uColor1Weight;
            color += uColor6 * influence12 * uColor2Weight;
            totalInfluence += influence12 * uColor2Weight;

            float bottomBand = 1.0 - smoothstep(0.0, 0.58, uv.y);
            float bottomPulse = 0.62 + 0.38 * (0.5 + 0.5 * sin(time * uSpeed * 1.35));
            color += uColor1 * bottomBand * uColor1Weight * 0.28 * bottomPulse;
            totalInfluence += bottomBand * uColor1Weight * 0.28 * bottomPulse;

            color = mix(uDarkNavy, color / max(totalInfluence, 0.001), smoothstep(0.0, 1.8, totalInfluence));
            color *= uIntensity;

            float luminance = dot(color, vec3(0.299, 0.587, 0.114));
            color = mix(vec3(luminance), color, mix(1.15, 0.95, uSoft));
            color = pow(color, vec3(0.94));

            float brightness = length(color);
            float mixFactor = smoothstep(0.04, 0.95, brightness);
            color = mix(uDarkNavy, color, mixFactor);

            float topCenter = 1.0 - smoothstep(0.08, 0.62, length((uv - vec2(0.50, 0.84)) * vec2(0.92, 1.18)));
            color *= mix(1.0, 0.28, topCenter);
            float lowerLift = (1.0 - smoothstep(0.0, 0.42, uv.y)) * 0.055 * bottomPulse;
            color = max(color, uColor1 * lowerLift);

            return clamp(color, vec3(0.0), vec3(1.0));
          }

          void main() {
            vec2 uv = vUv;

            vec4 touchTex = texture2D(uTouchTexture, uv);
            float vx = -(touchTex.r * 2.0 - 1.0);
            float vy = -(touchTex.g * 2.0 - 1.0);
            float intensity = touchTex.b;

            uv.x += vx * uDistortionStrength * intensity;
            uv.y += vy * uDistortionStrength * intensity;

            vec2 center = vec2(0.5);
            float dist = length(uv - center);
            float ripple = sin(dist * 20.0 - uTime * 3.0) * 0.025 * intensity;
            float wave = sin(dist * 15.0 - uTime * 2.0) * 0.02 * intensity;
            uv += vec2(ripple + wave);

            vec3 color = getGradientColor(uv, uTime);

            float grainValue = grain(uv, uTime);
            color += grainValue * uGrainIntensity;
            color += dither(gl_FragCoord.xy) / 255.0;

            gl_FragColor = vec4(clamp(color, vec3(0.0), vec3(1.0)), 1.0);
          }
        `
            });

            this.mesh = new THREE.Mesh(geometry, material);
            this.mesh.position.z = 0;
            this.app.scene.add(this.mesh);
        }

        update(delta) {
            this.uniforms.uTime.value += delta;
            const tune = window.cineluukGradient;
            if (!tune) {
                return;
            }
            const reduce = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
            const ease = reduce ? 1 : 1 - Math.exp(-delta / 0.95);
            const pull = (key, value) => {
                if (!Array.isArray(value) || value.length !== 3) {
                    return;
                }
                const color = this.uniforms[key].value;
                color.x += (value[0] - color.x) * ease;
                color.y += (value[1] - color.y) * ease;
                color.z += (value[2] - color.z) * ease;
            };
            pull("uColor1", tune.color1);
            pull("uColor3", tune.color3);
            pull("uColor5", tune.color5);
        }

        onResize(width, height) {
            const viewSize = this.app.getViewSize();

            if (this.mesh) {
                this.mesh.geometry.dispose();
                this.mesh.geometry = new THREE.PlaneGeometry(viewSize.width, viewSize.height, 1, 1);
            }

            this.uniforms.uResolution.value.set(width, height);
        }
    }

    class LiquidGradientApp {
        constructor() {
            this.renderer = new THREE.WebGLRenderer({
                antialias: true,
                powerPreference: "high-performance",
                alpha: false,
                stencil: false,
                depth: false
            });

            this.renderer.setSize(window.innerWidth, window.innerHeight);
            this.renderer.setPixelRatio(Math.min(window.devicePixelRatio, 2));
            this.renderer.domElement.id = "webGLApp";
            document.body.prepend(this.renderer.domElement);

            this.camera = new THREE.PerspectiveCamera(
                45,
                window.innerWidth / window.innerHeight,
                0.1,
                10000
            );
            this.camera.position.z = 50;

            this.scene = new THREE.Scene();
            this.scene.background = new THREE.Color(0x000000);

            this.clock = new THREE.Clock();
            this.touchTexture = new TouchTexture();
            this.gradientBackground = new GradientBackground(this);
            this.gradientBackground.uniforms.uTouchTexture.value = this.touchTexture.texture;

            this.init();
        }

        init() {
            this.gradientBackground.init();
            this.render();
            this.tick();

            window.addEventListener("resize", () => this.onResize());
            window.addEventListener("mousemove", ev => this.onMouseMove(ev), { passive: true });
            window.addEventListener("touchmove", ev => this.onTouchMove(ev), { passive: true });
        }

        onTouchMove(ev) {
            const touch = ev.touches[0];
            if (!touch) return;
            this.onMouseMove({ clientX: touch.clientX, clientY: touch.clientY });
        }

        onMouseMove(ev) {
            const mouse = {
                x: ev.clientX / window.innerWidth,
                y: 1 - ev.clientY / window.innerHeight
            };
            this.touchTexture.addTouch(mouse);
        }

        getViewSize() {
            const fovInRadians = (this.camera.fov * Math.PI) / 180;
            const height = Math.abs(this.camera.position.z * Math.tan(fovInRadians / 2) * 2);
            return {
                width: height * this.camera.aspect,
                height
            };
        }

        update(delta) {
            this.touchTexture.update();
            this.gradientBackground.update(delta);
        }

        render() {
            const delta = Math.min(this.clock.getDelta(), 0.1);
            this.renderer.render(this.scene, this.camera);
            this.update(delta);
        }

        tick() {
            this.render();
            requestAnimationFrame(() => this.tick());
        }

        onResize() {
            this.camera.aspect = window.innerWidth / window.innerHeight;
            this.camera.updateProjectionMatrix();
            this.renderer.setSize(window.innerWidth, window.innerHeight);
            this.gradientBackground.onResize(window.innerWidth, window.innerHeight);
        }
    }

    if (document.readyState === "loading") {
        document.addEventListener("DOMContentLoaded", initLiquidGradient, { once: true });
    } else {
        initLiquidGradient();
    }

    window.addEventListener("pageshow", () => {
        initLiquidGradient();
    });

    function restartLiquidGradient() {
        const oldCanvas = document.getElementById("webGLApp");
        if (oldCanvas) oldCanvas.remove();
        new LiquidGradientApp();
    }

    if (!isAndroid) {
        window.addEventListener("pageshow", restartLiquidGradient);
    }
})();
