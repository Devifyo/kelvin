import * as T from 'three';
import { RoundedBoxGeometry } from 'three/addons/geometries/RoundedBoxGeometry.js';
import { RoomEnvironment } from 'three/addons/environments/RoomEnvironment.js';
import { mergeGeometries } from 'three/addons/utils/BufferGeometryUtils.js';

const stage = document.querySelector('.vision');
const canvas = document.createElement('canvas');
const context = canvas.getContext('webgl2', {alpha:true, antialias:true});
if (context) mount();

function mount() {
    const renderer = new T.WebGLRenderer({canvas, context, alpha:true, antialias:true});
    const scene = new T.Scene();
    const camera = new T.OrthographicCamera(-5,5,4,-4,.1,50);
    camera.position.z = 15;
    const room = new RoomEnvironment();
    const pmrem = new T.PMREMGenerator(renderer);
    scene.environment = pmrem.fromScene(room,.02).texture;
    room.dispose();
    pmrem.dispose();
    function light(color, power, x,y,z) {
        const lamp = new T.DirectionalLight(color,power);
        lamp.position.set(x,y,z);
        scene.add(lamp);
    }
    light(0xffedd6,3, -4,6,5);
    light(0x91caff,4, 1,4,-4);
    light(0xffbd72,2, 4,-2,1);
    const body = new T.Group();
    scene.add(body);
    const parts = [];
    function section(center, offset) {
        const group = new T.Group();
        body.add(group);
        parts.push({group,center,offset});
        return group;
    }
    const metal = (color,roughness=.28,metalness=.88) => new T.MeshStandardMaterial({color,roughness,metalness});
    const navy = metal(0x314358), black = metal(0x151b24,.38,.7), steel = metal(0xb7c6d4,.21);
    const brass = metal(0xffae4c,.24), board = metal(0x095461,.4,.36), ceramic = metal(0x15171b,.52,.24);
    const tau = Math.PI*2;
    function add(parent,geo,mat,x,y,z) {
        const mesh = new T.Mesh(geo,mat);
        mesh.position.set(x,y,z);
        parent.add(mesh);
        return mesh;
    }
    function box(parent,mat,w,h,d,x,y,z,r=.01) {
        return add(parent,new RoundedBoxGeometry(w,h,d,2,r),mat,x,y,z);
    }
    function ring(parent,mat,r,h,z,bore=.001,x=0,y=0) {
        const s=Math.min(.018,h*.24,(r-bore)*.25);
        const profile=[[bore,-h/2],[r-s,-h/2],[r,-h/2+s],[r,h/2-s],[r-s,h/2],[bore,h/2],[bore,-h/2]];
        const geo = new T.LatheGeometry(profile.map(([x,y])=>new T.Vector2(x,y)),r>.5?128:32);
        geo.rotateX(Math.PI/2);
        return add(parent,geo,mat,x,y,z);
    }
    function screws(parent,span,z) {
        for(const x of [-span,span]) for(const y of [-span,span]) {
            ring(parent,steel,.085,.035,z,.039,x,y);
            ring(parent,black,.04,.01,z,0,x,y);
        }
    }
    const housing = section(-1.24,-1.55);
    box(housing,navy,2.66,2.66,1.22,0,0,0,.15);
    for(let i=0;i<8;i++) box(housing,navy,2.8,2.8,.082,0,0,-.53+i*.14,.04);
    box(housing,steel,2.76,2.76,.1,0,0,-.65,.05);
    box(housing,black,2.76,2.76,.21,0,0,.68,.09);
    box(housing,navy,2.52,2.52,.03,0,0,.79);
    screws(housing,1.19,.8);
    for(const x of [-1.05,1.05]) for(const y of [-1.05,1.05]) ring(housing,brass,.095,.26,.935,.045,x,y);
    for(const x of [-.55,.55]) {
        ring(housing,steel,.36,.38,-.87,.26,x,0);
        ring(housing,black,.26,.3,-.87,0,x,0);
        for(let i=0;i<5;i++) ring(housing,brass,.025,.18,-.96,0,x+.15*Math.cos(i*tau/5),.15*Math.sin(i*tau/5));
    }
    const pcb = section(-.12,-.42);
    box(pcb,board,2.44,2.44,.11,0,0,0,.05);
    for(let side=0;side<4;side++){
        const edge=new T.Group();
        edge.rotation.z=side*Math.PI/2;
        pcb.add(edge);
        for(let i=0;i<18;i++){
            const x=(i-8.5)*.096;
            box(edge,brass,.049,.13,.012,x,1.1,.06);
            box(edge,steel,.035,.18,.014,x,.76,.06);
            box(edge,ceramic,.067,.106,.056,x,.76,.08);
        }
        for(let i=0;i<4;i++) box(edge,black,.32,.13,.07,(i-1.5)*.43,.936,.08);
    }
    screws(pcb,1.05,.063);
    box(pcb,black,1.32,1.24,.13,0,0,.12);
    box(pcb,brass,1.19,1.07,.035,0,0,.19);
    box(pcb,metal(0x386da4,.08,.66),1.1,.98,.042,0,0,.215);
    const mountPlate=section(.23,.58);
    // Leave an optical path through the mount to the sensor.
    const outline = new T.Shape();
    outline.moveTo(-1.2,-1.35);
    outline.lineTo(1.2,-1.35).quadraticCurveTo(1.35,-1.35,1.35,-1.2);
    outline.lineTo(1.35,1.2).quadraticCurveTo(1.35,1.35,1.2,1.35);
    outline.lineTo(-1.2,1.35).quadraticCurveTo(-1.35,1.35,-1.35,1.2);
    outline.lineTo(-1.35,-1.2).quadraticCurveTo(-1.35,-1.35,-1.2,-1.35);
    const aperture = new T.Path();
    aperture.absarc(0,0,.85,0,tau,true);
    outline.holes.push(aperture);
    add(mountPlate,new T.ExtrudeGeometry(outline,{depth:.26,bevelSize:.02,bevelThickness:.02,curveSegments:48}),navy,0,0,-.13);
    for(const sign of [-1,1]) {
        box(housing,navy,2.66,.085,.52,0,sign*1.285,1.045);
        box(housing,navy,.085,2.5,.52,sign*1.285,0,1.045);
    }
    screws(mountPlate,1.19,.155);
    ring(mountPlate,brass,1.22,.09,.19,.88);
    ring(mountPlate,black,1.17,.15,.305,.87);
    ring(mountPlate,steel,1.14,.08,.41,.9);
    ring(mountPlate,black,.91,.33,.32,.79);
    for(let i=0;i<10;i++) ring(mountPlate,black,.04,.02,.45,0,1.03*Math.cos(i*tau/10),1.03*Math.sin(i*tau/10));
    const lens=section(.72,1.55);
    ring(lens,black,.89,.24,.08,.68);
    ring(lens,steel,1.03,.13,.23,.71);
    ring(lens,black,1.105,.95,.755,.72);
    ring(lens,brass,1.126,.09,.37,.87);
    ring(lens,brass,1.126,.038,.47,.87);
    for(let i=0;i<112;i++){
        const a=tau*i/112;
        box(lens,navy,.038,.043,.49,1.11*Math.sin(a),1.11*Math.cos(a),.8).rotation.z=-a;
    }
    ring(lens,steel,1.115,.035,1.105,.96);
    ring(lens,navy,1.145,.155,1.206,.94);
    for(let i=0;i<6;i++) ring(lens,i===1?steel:black,.99-i*.043,.06,1.247-i*.036,.932-i*.043);
    const glass=new T.ShaderMaterial({
        vertexShader:`varying vec3 n; varying vec2 p;
        void main(){ n=normalMatrix*normal;p=position.xy;gl_Position=projectionMatrix*modelViewMatrix*vec4(position,1.); }`,
        fragmentShader:`varying vec3 n; varying vec2 p;
        void main(){
            vec2 v=reflect(vec3(0.,0.,-1.),normalize(n)).xy;
            float r=length(p);
            vec3 c=vec3(.003,.006,.017)+vec3(.025,.13,.28)*pow(r,3.);
            c+=vec3(.025,.06,.13)*exp(-180.*pow(abs(r-.49),2.));
            c+=vec3(.28,.15,.045)*exp(-2400.*pow(abs(r-.64),2.));
            c+=vec3(.25,.45,.72)*exp(-16.*length(p-vec2(.18,.25)));
            c+=vec3(.65,.85,1.)*(1.-smoothstep(.055,.06,length(p-vec2(.18,.25))));
            c+=vec3(.25,.46,.75)*exp(-1300.*pow(abs(r-.33),2.));
            c+=vec3(.1,.26,.49)*exp(-4000.*pow(abs(r-.44),2.));
            c+=vec3(.3,.5,.75)*smoothstep(.48,.92,v.y)*(.5+.5*v.x);
            c+=vec3(.9,.75,.52)*exp(-90.*pow(abs(v.y-.78+.3*v.x),2.))*smoothstep(.22,.72,-p.x);
            gl_FragColor=vec4(c,1.);
            #include <colorspace_fragment>
        }`
    });
    const optic=add(lens,new T.SphereGeometry(.76,96,48),glass,0,0,1.01);
    optic.scale.z=.29;
    // Batch static detail by material within each independently moving section.
    for(const {group} of parts) {
        const batches=new Map();
        group.updateMatrixWorld();
        group.traverse(mesh=>{
            if(!mesh.isMesh) return;
            if(!batches.has(mesh.material)) batches.set(mesh.material,[]);
            batches.get(mesh.material).push((mesh.geometry.index ? mesh.geometry.toNonIndexed() : mesh.geometry).applyMatrix4(mesh.matrixWorld));
        });
        group.clear();
        for(const [mat,geometries] of batches) {
            group.add(new T.Mesh(mergeGeometries(geometries),mat));
            geometries.forEach(geo=>geo.dispose());
        }
    }

    const view=stage.querySelector('.viewport');
    const reduced=matchMedia('(prefers-reduced-motion: reduce)');
    let pitch=.38,yaw=-.88,spread=reduced.matches?1:.32,target=1,drag,visible=false,frame=0,last=0;
    const buttons=stage.querySelectorAll('[data-spread]');
    function render(time) {
        frame=0;
        const dt=Math.min(.08,(time-last)/1000);
        last=time;
        spread=reduced.matches?target:T.MathUtils.damp(spread,target,7,dt);
        if(Math.abs(spread-target)<.001) spread=target;
        for(const {group,center,offset} of parts) group.position.z=center+offset*spread;
        body.rotation.set(pitch,yaw+.23*(1-spread),-.12,'YXZ');
        // Allow room for the rear corners as the camera tilts upright.
        const tilt = T.MathUtils.smoothstep(Math.abs(pitch),.4,1);
        body.scale.setScalar((1.25-.25*spread)*(1-.13*tilt));
        renderer.render(scene,camera);
        if(spread!==target) draw();
    }
    function draw(){ if(visible&&!frame) frame=requestAnimationFrame(render); }
    buttons.forEach(button=>button.onclick=()=>{
        target=Number(button.dataset.spread);
        buttons.forEach(b=>b.setAttribute('aria-pressed',b===button));
        draw();
    });
    function turn(dx,dy) {
        yaw+=dx;
        pitch=T.MathUtils.clamp(pitch+dy,-1.45,1.45);
        draw();
    }
    canvas.tabIndex=0;
    canvas.setAttribute('aria-label','Machine vision camera. Drag or use arrow keys to rotate. Home resets the angle.');
    canvas.onkeydown=e=>{
        if(e.key==='Home'){yaw=-.88;pitch=.38;draw();}
        else if(e.key.startsWith('Arrow')) turn(({ArrowLeft:-.13,ArrowRight:.13})[e.key]||0,({ArrowUp:-.13,ArrowDown:.13})[e.key]||0);
        else return;
        e.preventDefault();
    };
    canvas.onpointerdown=e=>{
        if(!e.isPrimary) return;
        drag=e;
        canvas.setPointerCapture(e.pointerId);
    };
    canvas.onpointermove=e=>{
        if(drag?.pointerId!==e.pointerId) return;
        turn((e.clientX-drag.clientX)*.009,(e.clientY-drag.clientY)*.009);
        drag=e;
    };
    canvas.onlostpointercapture=()=>drag=null;
    stage.querySelector('.reset-view').onclick=()=>{yaw=-.88; pitch=.38; draw();};
    new ResizeObserver(()=>{
        const {clientWidth:w,clientHeight:h}=view;
        if(!w||!h) return;
        renderer.setPixelRatio(Math.min(devicePixelRatio,2));
        renderer.setSize(w,h,false);
        const width=Math.max(8.5,6.8*w/h);
        camera.left=-width/2;
        camera.right=width/2;
        camera.top=width*h/w/2;
        camera.bottom=-camera.top;
        camera.updateProjectionMatrix();
        draw();
    }).observe(view);
    new IntersectionObserver(([entry])=>{visible=entry.isIntersecting;draw();}).observe(view);
    view.append(canvas);
    stage.classList.add('ready');
    canvas.onwebglcontextlost=()=>stage.classList.remove('ready');
    canvas.onwebglcontextrestored=()=>{stage.classList.add('ready');draw();};
}
