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
    light(0xffedd6,1.65, -4,6,5);
    light(0x91caff,4, 1,4,-4);
    light(0xffbd72,.68, 4,-2,1);
    const body = new T.Group();
    scene.add(body);
    const metal = (color,roughness=.28,metalness=.88) => new T.MeshStandardMaterial({color,roughness,metalness});
    const navy=metal(0x293a52), black=metal(0x121922,.44,.63), steel=metal(0xb7c6d4,.21);
    const gold=metal(0xffb14d,.25,.74), pearl=metal(0xc0cddc,.28,.55);
    const led=new T.MeshBasicMaterial({color:0xffcb77});
    const tau=Math.PI*2;
    function add(parent,geo,mat,x,y,z) {
        const mesh = new T.Mesh(geo,mat);
        mesh.position.set(x,y,z);
        parent.add(mesh);
        return mesh;
    }
    function group(parent,x=0,y=0,z=0) {
        const g=new T.Group();
        parent.add(g);
        g.position.set(x,y,z);
        return g;
    }
    function box(parent,mat,w,h,d,x,y,z,r=.025) {
        return add(parent,new RoundedBoxGeometry(w,h,d,3,r),mat,x,y,z);
    }
    function drum(parent,mat,r,h,y,top=r) {
        return add(parent,new T.CylinderGeometry(top,r,h,80),mat,0,y,0);
    }
    function bolts(parent,r,y,n,size=.043) {
        for(let i=0;i<n;i++){
            const x=r*Math.cos(tau*i/n), z=r*Math.sin(tau*i/n);
            add(parent,new T.CylinderGeometry(size,size,.025,16),steel,x,y,z);
            add(parent,new T.CylinderGeometry(size*.57,size*.57,.01,6),black,x,y+.012,z);
        }
    }
    function bearing(parent,x,r,width) {
        const hub=group(parent,x);
        hub.rotation.x=Math.PI/2;
        drum(hub,pearl,r,width,0);
        for(const sign of [-1,1]){
            const face=group(hub,0,sign*width/2);
            if(sign<0) face.rotation.x=Math.PI;
            drum(face,black,r*.92,.05,.02);
            drum(face,steel,r*.87,.05,.06);
            drum(face,navy,r*.82,.08,.12);
            drum(face,gold,r*.64,.045,.17);
            drum(face,black,r*.57,.06,.19);
            drum(face,navy,r*.49,.035,.23);
            bolts(face,r*.74,.164,10,r*.044);
        }
    }
    // Individual cast links with rounded, tapered shells and inset panels.
    function shell(parent,length,a,b,depth,z,mat) {
        const shape=new T.Shape();
        shape.absarc(0,0,a,Math.PI/2,1.5*Math.PI);
        shape.absarc(length,0,b,-Math.PI/2,Math.PI/2);
        shape.closePath();
        const bevel=Math.min(.075,depth*.36);
        add(parent,new T.ExtrudeGeometry(shape,{depth:depth-2*bevel,bevelSize:bevel,bevelThickness:bevel,bevelSegments:5,curveSegments:32}),mat,0,0,z-depth/2+bevel);
    }
    function cable(parent,points,r,mat) {
        const path=new T.CatmullRomCurve3(points.map(p=>new T.Vector3(...p)));
        add(parent,new T.TubeGeometry(path,56,r,12,false),mat,0,0,0);
    }
    const baseX=1.48, baseY=-1.46, upperLength=3.38, reach=4.14;
    const foot=group(body,baseX,baseY);
    drum(foot,black,1.19,.13,-1.25);
    drum(foot,steel,1.16,.08,-1.15);
    drum(foot,navy,1.12,.13,-1.06);
    bolts(foot,1,-.984,14,.062);
    drum(foot,pearl,.91,.44,-.78,.77);
    drum(foot,black,.79,.14,-.5);
    drum(foot,gold,.795,.07,-.49);
    const swivel=group(foot);
    drum(swivel,navy,.77,.27,-.32,.71);
    const shoulder=group(swivel);
    shell(shoulder,upperLength,.59,.43,.95,0,pearl);
    bearing(shoulder,0,.74,1.29);
    for(const side of [-1,1]){
        const panel=group(shoulder,.96,0,side*.476);
        shell(panel,1.64,.26,.17,.045,0,navy);
        for(let i=0;i<8;i++) box(panel,black,.07,.28-i*.013,.045,.13*i,0,side*.03).rotation.z=.27;
        box(panel,gold,.36,.055,.04,1.4,0,side*.032);
        cable(shoulder,[[.06,-.58,side*.25],[.55,-.9,side*.25],[1.38,-.79,side*.25],[2.64,-.66,side*.25],[3.33,-.42,side*.25]],.081,black);
    }
    const forearm=group(shoulder,upperLength);
    // Offset the forearm along the elbow axis so it can fold past the upper link.
    const link=group(forearm,0,0,.84);
    shell(link,reach,.45,.265,.72,0,pearl);
    bearing(forearm,0,.605,1.37);
    bearing(link,0,.57,.84);
    const stripe=group(link,.81,0,.368);
    shell(stripe,2.47,.17,.1,.035,0,navy);
    for(let i=0;i<3;i++) box(stripe,gold,.075,.22,.022,.04+i*.134,0,.026).rotation.z=-.36;
    box(stripe,led,.63,.032,.02,1.99,0,.023);
    cable(link,[[.02,-.44,0],[.4,-.79,0],[1.48,-.68,0],[3.35,-.51,0],[3.91,-.24,0]],.067,black);
    cable(link,[[.13,-.41,.15],[.62,-.687,.15],[1.42,-.59,.15],[3.47,-.435,.15],[3.91,-.24,.15]],.038,gold);
    for(const x of [1.23,3.1]) box(link,navy,.115,.31,.43,x,x<2?-.57:-.43,.04);
    const wrist=group(link,reach);
    bearing(wrist,0,.395,.79);
    drum(wrist,black,.29,.31,-.415);
    drum(wrist,steel,.34,.085,-.56);
    drum(wrist,gold,.32,.08,-.64);
    drum(wrist,navy,.305,.18,-.76);
    const tool=group(wrist,0,-.87);
    box(tool,steel,1.18,.2,.51,0,0,0);
    box(tool,black,1.22,.145,.52,0,-.115,0);
    const fingers=[-1,1].map(side=>{
        const jaw=group(tool);
        box(jaw,navy,.245,.215,.46,0,-.21,0);
        box(jaw,steel,.12,.5,.3,0,-.48,0);
        box(jaw,black,.045,.32,.29,-side*.075,-.56,0);
        box(jaw,gold,.067,.15,.308,0,-.57,0);
        return jaw;
    });
    // Two docking positions on the same arc about the base.
    const radius=3.65, stations=[-.47,.19], floor=-2.775;
    function position(angle){
        return [baseX-radius*Math.cos(angle)+.84*Math.sin(angle),radius*Math.sin(angle)+.84*Math.cos(angle)];
    }
    for(const angle of stations){
        const [x,z]=position(angle);
        const pad=group(body,x,floor,z);
        drum(pad,navy,.76,.1,.05);
        drum(pad,steel,.71,.045,.12);
        drum(pad,black,.65,.03,.154);
        add(pad,new T.TorusGeometry(.58,.014,8,64),gold,0,.17,0).rotation.x=Math.PI/2;
    }
    const block=group(body);
    box(block,gold,.64,.64,.64,0,0,0,.066);
    for(let i=0;i<4;i++){
        const panel=group(block);
        panel.rotation.y=i*Math.PI/2;
        box(panel,navy,.37,.37,.018,0,0,.32);
        box(panel,gold,.26,.26,.02,0,0,.332);
    }
    // Merge fixed meshes in local coordinates, leaving articulated groups independent.
    function batch(node) {
        const batches=new Map();
        for(const child of [...node.children]){
            if(!child.isMesh){batch(child);continue;}
            child.updateMatrix();
            const geo=child.geometry.index?child.geometry.toNonIndexed():child.geometry;
            if(!batches.has(child.material)) batches.set(child.material,[]);
            batches.get(child.material).push(geo.applyMatrix4(child.matrix));
            node.remove(child);
        }
        for(const [mat,geos] of batches) node.add(new T.Mesh(mergeGeometries(geos),mat));
    }
    batch(body);
    const view=stage.querySelector('.viewport');
    const play=stage.querySelector('.run-arm');
    let pitch=.23,yaw=.39,drag,visible=false,frame=0,last=0,progress=0,from=1,running=false;
    const restingY=floor+.49;
    const status=stage.querySelector('.arm-status');
    let attempt=0;
    const stopAt=.088; // Stop with the jaws just above the workpiece.
    function label(message, action){
        status.textContent=message;
        status.classList.toggle('idle',message==='Drag to rotate');
        play.textContent=action;
        play.classList.toggle('playing',running);
    }
    function pose(t){
        const ease=(a,b)=>T.MathUtils.smoothstep(t,a,b);
        const source=stations[from], destination=stations[1-from];
        const travel=ease(.36,.65);
        const angle=T.MathUtils.lerp(source,destination,travel);
        const closed=ease(.16,.24)-ease(.77,.85);
        const lowered=ease(0,.16)-ease(.24,.39)+ease(.62,.77)-ease(.85,1);
        const height=T.MathUtils.lerp(1.09,restingY+1.43,lowered);
        // Solve the two-link triangle and counter-rotate the wrist to keep the jaws vertical.
        const dy=height-baseY;
        const elbow=Math.acos(T.MathUtils.clamp((radius*radius+dy*dy-upperLength**2-reach**2)/(2*upperLength*reach),-1,1));
        const lift=Math.atan2(dy,-radius)-Math.atan2(reach*Math.sin(elbow),upperLength+reach*Math.cos(elbow));
        swivel.rotation.y=angle;
        shoulder.rotation.z=lift;
        forearm.rotation.z=elbow;
        wrist.rotation.z=-lift-elbow;
        tool.rotation.y=-angle;
        fingers.forEach((jaw,i)=>jaw.position.x=(i?1:-1)*(.37+.17*(attempt ? ease(stopAt,.104) : 0)-.121*closed));
        const [x,z]=position(angle);
        block.position.set(x,t>=.24&&t<=.77?height-1.43:restingY,z);
    }
    function render(time) {
        frame=0;
        const dt=Math.min(.1,(time-last)/1000);
        last=time;
        if(running){
            progress+=dt/5;
            if(!attempt && progress>=stopAt){
                progress=stopAt;
                running=false;
                label('Jaws too narrow for the part','Widen & retry');
            }else if(progress>=1){
                progress=0;
                from=1-from;
                running=false;
                attempt=2;
                label('Part transferred','Run again');
            }
        }
        pose(progress);
        body.rotation.set(pitch,yaw,0,'XYZ');
        body.scale.setScalar(1-.16*T.MathUtils.smoothstep(pitch,.23,.64));
        renderer.render(scene,camera);
        if(running) draw();
    }
    function draw(){ if(visible&&!frame) frame=requestAnimationFrame(render); }
    play.onclick=()=>{
        if(attempt===2){ reset(); }
        else if(progress===stopAt && !attempt) attempt=1;
        running=!running;
        label(running ? (attempt ? 'Testing wider grip' : 'Checking clearance') : 'Test paused',running?'Pause':'Resume');
        draw();
    };
    function reset(){
        yaw=.39; pitch=.23; progress=0; from=1; running=false; attempt=0;
        label('Drag to rotate','Test grip');
        draw();
    }
    reset();
    function turn(dx,dy) {
        yaw+=dx;
        pitch=T.MathUtils.clamp(pitch+dy,-.1,.72);
        draw();
    }
    canvas.tabIndex=0;
    canvas.setAttribute('aria-label','Pick-and-place robot arm. Drag or use arrow keys to rotate. Home resets the robot.');
    canvas.onkeydown=e=>{
        if(e.key==='Home')reset();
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
    stage.querySelector('.reset-view').onclick=reset;
    new ResizeObserver(()=>{
        const {clientWidth:w,clientHeight:h}=view;
        if(!w||!h) return;
        renderer.setPixelRatio(Math.min(devicePixelRatio,2));
        renderer.setSize(w,h,false);
        const width=Math.max(8.5,7.0*w/h);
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
