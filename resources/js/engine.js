import * as THREE from 'three';
import { mergeGeometries } from 'three/addons/utils/BufferGeometryUtils.js';

const stage = document.querySelector('.engine');
const motion = matchMedia('(prefers-reduced-motion: reduce)');
if (stage && !motion.matches && !navigator.connection?.saveData) {
    const canvas = document.createElement('canvas');
    const context = canvas.getContext('webgl2', { alpha: true, antialias: true });
    if (context) mount(canvas, context);
}

function mount(canvas, context) {
    const renderer = new THREE.WebGLRenderer({ canvas, context, alpha: true, antialias: true });
    const camera = new THREE.OrthographicCamera(-4, 4, 3, -3, .1, 50);
    camera.position.z = 14;
    const scene = new THREE.Scene();
    const engine = new THREE.Group();
    scene.add(engine);
    const cut = { value: 0 };
    // The resting cut falls between the bosses at 90° and the fasteners at 96°.
    const opening = { value: 0 };
    const maxOpening = THREE.MathUtils.degToRad(94);
    const endFaces = [];

    // View-space studio reflections with fine brushed grain in object space.
    function metal(color, polish = 1, blade = false) {
        return new THREE.ShaderMaterial({
            side: THREE.DoubleSide,
            uniforms: { tint: { value: new THREE.Color(color) }, polish: { value: polish }, cut, opening },
            defines: blade ? { BLADE: 1 } : {},
            vertexShader: `
                varying vec3 n, p;
                #ifdef CASING
                    attribute float sweep;
                    attribute float attachmentAngle;
                    uniform float opening;
                #endif
                void main() {
                    p = position;
                    vec3 surfaceNormal = normal;
                    #ifdef CASING
                        // Sweep the wall to the two section planes. Attached hardware
                        // leaves as a whole instead of exposing sliced, hollow bolts.
                        if (attachmentAngle < opening) {
                            gl_Position = vec4(2., 2., 2., 1.);
                            return;
                        }
                        float angle = opening * sweep;
                        mat2 turn = mat2(cos(angle), sin(angle), -sin(angle), cos(angle));
                        p.xy = turn * p.xy;
                        surfaceNormal.xy = turn * surfaceNormal.xy;
                    #endif
                    n = normalMatrix * surfaceNormal;
                    gl_Position = projectionMatrix * modelViewMatrix * vec4(p, 1.);
                }`,
            fragmentShader: `
                uniform vec3 tint;
                uniform float polish, cut;
                varying vec3 n, p;
                float band(float x, float width) {return exp(-x*x/width);}
                void main() {
                    float radius = length(p.xy);
                    vec3 N = normalize(n);
                    vec3 R = reflect(vec3(0.,0.,-1.),N);
                    float side = R.x + .32*R.y;
                    float up = R.y - .24*R.x;
                    float light = .035 + .24*max(0.,N.y+.42*N.z)
                        + .78*band(up-.58,.048) + .54*band(side+.56,.045)
                        + .38*band(up+.84,.021) + .16*band(side-.85,.03);
                    float spec = band(up-.63,.003) + band(side+.64,.002)
                        + band(up+.92,.001) + .8*band(side-.74,.0008);
                    float edge = pow(1.-abs(N.z),4.);
                    float grain = fract(sin(dot(floor(vec2(radius,p.z)*900.),vec2(12.9898,78.233)))*43758.5453);
                    vec3 c = tint*light + polish*(.27*spec+.32*edge)*(tint+.22);
                    c *= .92+.16*grain;
                    #ifdef BLADE
                        c *= (.13+.87*smoothstep(-.20,.28,p.z)) * (.38+.62*smoothstep(.54,1.12,radius));
                        c *= 1.-.6*smoothstep(1.73,1.94,radius);
                    #endif
                    #ifdef ROTOR_BLADE
                        // Inspection color is only applied when the casing opens.
                        c = mix(c,c*vec3(.12,.44,1.27)+vec3(.006,.036,.15),cut);
                    #endif
                    #ifdef SHAFT
                        // A single longitudinal index mark tracks the common shaft.
                        float stripe = smoothstep(.994,.999,cos(atan(p.y,p.x)));
                        c = mix(c,vec3(.045,.16,.82),stripe*cut);
                    #endif
                    #ifdef SPINNER
                        float spiral = cos(atan(p.y,p.x) - radius*18.);
                        float paint = smoothstep(.90,.98,spiral)*(1.-smoothstep(.36,.39,radius));
                        c = mix(c,vec3(.54+.33*light),paint);
                    #endif
                    gl_FragColor = vec4(c,1.);
                    #include <colorspace_fragment>
                }`
        });
    }
    const silver = metal(0xe1e8f4);
    const titanium = metal(0x9caabc);
    const airfoil = metal(0xabbacc,1.2,true);
    const rotorBlade = metal(0xabbacc,1.2,true);
    rotorBlade.defines.ROTOR_BLADE = 1;
    const shaft = metal(0x9caabc);
    shaft.defines.SHAFT = 1;
    const spinner = metal(0x303a48,.46);
    spinner.defines.SPINNER = 1;
    const dark = metal(0x3a4658,.48);
    const black = metal(0x0e1827,.09);
    const blue = metal(0x194dce,.7);
    // One rigid spool drives the spinner, shaft and all three rotor disks.
    // Static rows and casings stay on the engine frame during rotation.
    const spool = new THREE.Group();
    engine.add(spool);
    const parts = [];
    const casingMaterials = new Map();
    const sectionMetal = new THREE.MeshStandardMaterial({color:0xb7c6d8,side:THREE.DoubleSide});
    scene.add(new THREE.HemisphereLight(0xffffff,0x8997b0,3.1));

    // Each module is batched by finish, keeping draw calls independent of blade count.
    function section(z, offset, kind, build) {
        const group = new THREE.Group();
        const batches = new Map();
        const faceVertices = [];
        function add(geo, mat, wall = false) {
            if (kind === 'case') {
                const count = geo.attributes.position.count;
                const sweep = new Float32Array(count);
                let attachmentAngle = Math.PI;
                if (wall) {
                    for (let i=0; i<count; i++) sweep[i] = 1-2*geo.attributes.uv.getX(i);
                } else {
                    geo.computeBoundingSphere();
                    const {x,y} = geo.boundingSphere.center;
                    attachmentAngle = Math.abs(Math.atan2(y,x));
                }
                geo.setAttribute('sweep',new THREE.BufferAttribute(sweep,1));
                geo.setAttribute('attachmentAngle',new THREE.BufferAttribute(new Float32Array(count).fill(attachmentAngle),1));
            }
            geo.deleteAttribute('uv');
            if (!batches.has(mat)) batches.set(mat, []);
            batches.get(mat).push(geo.index ? geo.toNonIndexed() : geo);
        }
        function ring(inner, outer, depth, at, mat, bevel = .018) {
            const b = Math.min(bevel, depth*.35, (outer-inner)*.4);
            const front = at + depth/2, back = at - depth/2;
            const points = [[inner,back],[outer-b,back],[outer,back+b],[outer,front-b],
                [outer-b,front],[inner+b,front],[inner,front-b],[inner,back]];
            const profile = points.map(([r,h]) => new THREE.Vector2(r,h));
            // Start the lathe seam on +X so both edges coincide with the cut faces.
            for (let i = 1; i < profile.length; i++) {
                add(new THREE.LatheGeometry(profile.slice(i-1,i+1),96,Math.PI/2)
                    .rotateX(Math.PI/2),mat,true);
            }
            if (kind === 'case') {
                for (const triangle of THREE.ShapeUtils.triangulateShape(profile,[])) {
                    for (const index of triangle) faceVertices.push(profile[index].x,0,profile[index].y);
                }
            }
        }
        function bolts(count, radius, size, at, mat) {
            for (let i=0; i<count; i++) {
                add(new THREE.CylinderGeometry(size,size,.034,6).rotateX(Math.PI/2)
                    .translate(radius,0,at).rotateZ(i*Math.PI*2/count),mat);
            }
        }
        function blades(count, root, tip, depth) {
            const stationary = kind === 'stator';
            // Closed, twisted sections. The guide vanes turn the flow back between rotors.
            const v = [], indices = [], leading = [];
            const spans = 14, steps = 16;
            for (let i=0; i<=spans; i++) {
                const t = i/spans, r = root + t*(tip-root);
                for (let j=0; j<steps; j++) {
                    const u = j*2*Math.PI/steps;
                    const s = (1-Math.cos(u))*.5;
                    const thickness = Math.sin(u)*(.08-.05*s)*(1-.56*t);
                    const camber = .155*Math.sin(s*Math.PI);
                    const pitch = (s-.5)*(.72+.61*t) + camber + thickness;
                    const twist = stationary ? -.08*t : .34*t*t-.15*t;
                    const a = twist + (stationary ? -1 : 1)*pitch*2*Math.PI/count;
                    const h = depth*((.5-s)*(1-.24*t)-.11*t*t);
                    v.push(r*Math.cos(a),r*Math.sin(a),h);
                    if (!j) leading.push(new THREE.Vector3().fromArray(v,v.length-3));
                    if (i) {
                        const k=i*steps+j, next=i*steps+(j+1)%steps;
                        indices.push(k-steps,k,next,next,next-steps,k-steps);
                    }
                }
            }
            for (const start of [0,spans*steps]) {
                for (let j=1; j<steps/2; j++) {
                    indices.push(start+j,start+steps-j,start+j+1);
                    if (j===1) indices.push(start,start+steps-1,start+1);
                    if (j<steps/2-1) indices.push(start+steps-j,start+steps-j-1,start+j+1);
                }
            }
            const blade = new THREE.BufferGeometry();
            blade.setAttribute('position',new THREE.Float32BufferAttribute(v,3));
            blade.setIndex(indices);
            blade.computeVertexNormals();
            const edge = new THREE.TubeGeometry(new THREE.CatmullRomCurve3(leading),spans,.006,5);
            for (let i=0; i<count; i++) {
                const angle = i*2*Math.PI/count;
                add(blade.clone().rotateZ(angle),stationary ? airfoil : rotorBlade);
                add(edge.clone().rotateZ(angle),silver);
            }
        }
        build(ring, bolts, blades, add);
        if (faceVertices.length) {
            const geometry = new THREE.BufferGeometry();
            geometry.setAttribute('position',new THREE.Float32BufferAttribute(faceVertices,3));
            geometry.computeVertexNormals();
            for (const direction of [-1,1]) {
                const face = new THREE.Mesh(geometry,sectionMetal);
                group.add(face);
                endFaces.push({face,direction});
            }
        }
        for (const [material, geometries] of batches) {
            let finish = material;
            if (kind === 'case') {
                if (!casingMaterials.has(material)) {
                    const shell = material.clone();
                    shell.defines.CASING = 1;
                    shell.uniforms.opening = opening;
                    casingMaterials.set(material,shell);
                }
                finish = casingMaterials.get(material);
            }
            group.add(new THREE.Mesh(mergeGeometries(geometries), finish));
        }
        const parent = kind === 'rotor' ? spool : engine;
        parent.add(group);
        parts.push({group,z,offset});
    }

    // Single spool. The shaft is rigid and all disks share one angular position.
    section(0,0,'rotor',ring=>ring(.084,.22,3.4,-.17,shaft));
    // Explode complete stages. Keep both end hubs engaged with the rigid shaft.
    const stageTravel = .94;
    section(1.57,stageTravel,'rotor',(ring,bolts,blades,add)=>{
        const profile = [[0,.645],[.08,.638],[.18,.593],[.29,.49],[.4,.32],[.49,.12],[.52,0]];
        add(new THREE.LatheGeometry(profile.map(p=>new THREE.Vector2(...p)),80).rotateX(Math.PI/2),spinner);
        ring(.225,.538,.052,-.026,silver);
        ring(.47,.515,.026,.052,blue);
    });

    // The flow passage narrows as the hub diameter grows downstream.
    const rows = [
        { z:1.18, hub:.56, count:22, depth:.63 },
        { z:.03, hub:.76, count:28, depth:.45 },
        { z:-1.01, hub:.96, count:32, depth:.45 }
    ];
    rows.forEach(({z,hub,count,depth},i)=>{
        const front = i===0 ? .338 : .27;
        const rear = i===0 ? .879 : .769;
        const shift = (1-i)*stageTravel;
        section(z,shift,'rotor',(ring,bolts,blades)=>{
            blades(count,hub-.008,1.913,depth);
            ring(.22,hub,front+rear,(front-rear)/2,dark);
            ring(hub-.08,hub+.003,.055,front-.04,titanium);
            ring(.23,hub-.065,.04,front-.02,titanium);
            if (i) bolts(count,hub-.12,.023,front+.008,black);
            for (let k=0;k<4;k++) ring(hub-.02,hub+.012,.025,-rear+.075+k*.063,titanium);
        });
        const statorZ = z-(i===0 ? .63 : .52);
        section(statorZ,shift,'stator',(ring,bolts,blades)=>{
            blades(count+7,hub+.068,1.94,.38);
            ring(hub+.03,hub+.08,.39,0,titanium);
        });
        // Two bolted flanges at each joint, stiffening ribs and inspection bosses.
        const start = i===0 ? 1.64 : z+.26;
        const end = statorZ-.26;
        const length = start-end;
        section((start+end)/2,shift,'case',(ring,bolts,blades,add)=>{
            const f = length/2;
            // End the barrel at the flange shoulders to avoid coplanar end faces.
            ring(1.97,2.045,length-.18,0,i===1 ? blue : titanium);
            const lip = i === 0 ? .09 : 0;
            ring(1.932,1.97,length-.47-lip,.235-lip/2,black);
            ring(1.932,1.97,.05,-f+.025,black);
            ring(1.928,1.97,.42,-f+.26,dark);
            ring(i === 0 ? 1.926 : 1.97,2.17,.09,f-.045,silver);
            ring(1.97,2.17,.09,-f+.045,titanium);
            bolts(52,2.108,.038,f-.096,dark);
            bolts(52,2.108,.038,-f+.096,silver);
            if (!i) {
                bolts(60,2.114,.028,f+.004,dark);
                ring(2.042,2.06,.125,f-.2,blue);
            }
            for(let k=0;k<3;k++) ring(2.04,2.082,.043,-f+.16+k*.092,silver);
            for(let k=0;k<18;k++) {
                const a=k*Math.PI/9;
                add(new THREE.BoxGeometry(.078,.052,length-.47)
                    .translate(2.07,0,.125).rotateZ(a),i===1 ? blue : titanium);
                if(k%3===0) {
                    add(new THREE.CylinderGeometry(.102,.117,.11,24).translate(0,2.08,0).rotateZ(a),silver);
                    add(new THREE.CylinderGeometry(.068,.068,.06,6).translate(0,2.16,0).rotateZ(a),dark);
                }
            }
        });
    });

    const controls = stage.querySelector('.engine-controls');
    const legend = stage.querySelector('.engine-key');
    const spinButton = controls.querySelector('[data-action="spin"]');
    const splitButton = controls.querySelector('[data-action="split"]');
    const cutButton = controls.querySelector('[data-action="cut"]');
    canvas.tabIndex = 0;
    canvas.title = 'Drag to rotate';
    canvas.setAttribute('aria-label','Axial compressor. Drag or use the arrow keys to rotate. Press Home to reset.');
    let spinning = true, exploded = false, open = false;
    let speed = 0, split = 0, yaw = -.79, pitch = 0, roll = .30;
    let aim = yaw, tilt = 0, manual = false, scroll = 0;
    // A user-controlled orbit takes priority over the automatic inspection views.
    function targetYaw() {
        if (manual) return aim;
        if (open) return -1.28;
        if (exploded) return -1.17;
        return -.79-scroll*.75;
    }
    let pointer = null, active = true, frame, last = 0;

    function play() {
        if (!frame) {
            frame = requestAnimationFrame(draw);
        }
    }
    function draw(time) {
        frame = null;
        if (!active || document.hidden || motion.matches || context.isContextLost()) return;
        if (time-last < 30) return play();
        const dt = Math.min(.16,(time-last)/1000);
        last = time;
        let moving = false;
        function ease(value,target,speed=7) {
            if (Math.abs(target-value)<.001) return target;
            moving = true;
            return value+(target-value)*(1-Math.exp(-speed*dt));
        }
        split = ease(split,Number(exploded),5);
        cut.value = ease(cut.value,Number(open));
        opening.value = cut.value*maxOpening;
        for (const {face,direction} of endFaces) {
            face.visible = open || cut.value > 0;
            face.rotation.z = direction*opening.value;
        }
        const target = targetYaw();
        // Take the short way back even after several complete turns.
        yaw = target + THREE.MathUtils.euclideanModulo(yaw-target+Math.PI,2*Math.PI)-Math.PI;
        yaw = ease(yaw,target,pointer ? 25 : 8);
        pitch = ease(pitch,tilt,18);
        roll = ease(roll,manual || open || exploded ? 0 : .30*(1-scroll));
        // Slow motion keeps successive blades readable, even on slower displays.
        speed = spinning ? ease(speed,.58,3) : 0;
        spool.rotation.z = (spool.rotation.z + speed*Math.min(dt,.065))%(Math.PI*2);
        engine.rotation.set(pitch,yaw,roll,'ZXY');
        // Fit the projected axial and radial extents at steep viewing angles.
        const axisY = Math.abs(Math.sin(roll)*Math.sin(yaw)-Math.cos(roll)*Math.sin(pitch)*Math.cos(yaw));
        const radialY = Math.sqrt(Math.max(0,1-axisY*axisY));
        const travel = stageTravel*split;
        const extent = Math.max(
            (1.79+travel)*axisY + 2.19*radialY,
            (2.215+travel)*axisY + .54*radialY
        );
        engine.scale.setScalar(Math.min(1.025-.13*split, 2.72/extent));
        for(const {group,z,offset} of parts) {
            group.position.z = z + offset*split;
        }
        renderer.render(scene,camera);
        if (!canvas.isConnected) {
            stage.prepend(canvas);
            controls.hidden = false;
        }
        if (moving || spinning) play();
    }
    function updateControls() {
        spinButton.setAttribute('aria-label',spinning ? 'Pause rotor' : 'Start rotor');
        spinButton.title = spinButton.getAttribute('aria-label');
        spinButton.classList.toggle('paused',!spinning);
        splitButton.querySelector('span').textContent = exploded ? 'Assemble' : 'Explode';
        cutButton.setAttribute('aria-pressed',open);
        legend.hidden = !open;
        legend.querySelector('.rotor-key').textContent = spinning ? 'Rotor · turning' : 'Rotor · paused';
        play();
    }
    function reset() {
        manual = exploded = open = false;
        spinning = true;
        tilt = 0;
        updateControls();
    }
    controls.addEventListener('click',e=>{
        switch(e.target.closest('button')?.dataset.action) {
            case 'spin': spinning = !spinning; break;
            case 'split':
                exploded = !exploded;
                break;
            case 'cut':
                open = !open;
                if (open) { manual = false; tilt = 0; }
                break;
            case 'reset': reset(); return;
            default: return;
        }
        updateControls();
    });
    function orbit(dx,dy) {
        if (!manual) aim = yaw;
        manual = true;
        aim += dx;
        tilt = THREE.MathUtils.clamp(tilt+dy,-1.1,1.1);
        play();
    }
    canvas.addEventListener('pointerdown',e=>{
        if (!e.isPrimary || e.button!==0) return;
        pointer = e;
        canvas.setPointerCapture(e.pointerId);
    });
    canvas.addEventListener('lostpointercapture',()=>{pointer = null;});
    canvas.addEventListener('pointermove',e=>{
        if (!pointer || pointer.pointerId!==e.pointerId) return;
        const sensitivity = Math.PI/canvas.clientWidth;
        orbit((e.clientX-pointer.clientX)*sensitivity,(e.clientY-pointer.clientY)*sensitivity);
        pointer = e;
    });
    canvas.addEventListener('keydown',e=>{
        switch(e.key) {
            case 'ArrowLeft': orbit(-.25,0); break;
            case 'ArrowRight': orbit(.25,0); break;
            case 'ArrowUp': orbit(0,-.2); break;
            case 'ArrowDown': orbit(0,.2); break;
            case 'Home': reset(); break;
            default: return;
        }
        e.preventDefault();
    });
    function updateScroll() {
        scroll = THREE.MathUtils.clamp(-stage.getBoundingClientRect().top/(stage.clientHeight*.65),0,1);
        if (!manual) play();
    }
    new ResizeObserver(()=>{
        const w=stage.clientWidth, h=stage.clientHeight;
        if (!w || !h) return;
        renderer.setPixelRatio(Math.min(devicePixelRatio,1.65,1400/w));
        renderer.setSize(w,h,false);
        camera.right = Math.max(3.88,2.9*w/h);
        camera.left = -camera.right;
        camera.top = camera.right*h/w;
        camera.bottom = -camera.top;
        camera.updateProjectionMatrix();
        updateScroll();
        play();
    }).observe(stage);
    new IntersectionObserver(([entry])=>{
        active = entry.isIntersecting;
        play();
    }).observe(stage);
    document.addEventListener('visibilitychange',play);
    motion.addEventListener('change',()=>{
        controls.hidden = motion.matches || context.isContextLost();
        play();
    });
    window.addEventListener('scroll',updateScroll,{passive:true});
    canvas.addEventListener('webglcontextrestored',play);
    canvas.addEventListener('webglcontextlost',()=>{
        canvas.remove();
        controls.hidden = true;
    });
    updateControls();
}
