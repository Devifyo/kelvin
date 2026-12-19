import { GLTFLoader } from 'three/addons/loaders/GLTFLoader.js';
import { MeshoptDecoder } from 'three/addons/libs/meshopt_decoder.module.js';
import * as T from 'three';
import { RoundedBoxGeometry } from 'three/addons/geometries/RoundedBoxGeometry.js';
import { RoomEnvironment } from 'three/addons/environments/RoomEnvironment.js';
import { mergeGeometries } from 'three/addons/utils/BufferGeometryUtils.js';

const stage = document.querySelector('.vision');
const canvas = document.createElement('canvas');
const context = canvas.getContext('webgl2', {alpha:true, antialias:true});
// UR5e visual meshes from MuJoCo Menagerie. See public/models/ur5e-LICENSE.txt.
if (context) {
    new GLTFLoader().setMeshoptDecoder(MeshoptDecoder).load('/models/ur5e.glb',
        gltf => mount(gltf.scene), undefined,
        () => stage.classList.remove('ready'));
}

function mount(model) {
    const renderer = new T.WebGLRenderer({canvas, context, alpha:true, antialias:true});
    renderer.shadowMap.enabled=true;
    renderer.shadowMap.type=T.PCFSoftShadowMap;
    renderer.toneMapping=T.ACESFilmicToneMapping;
    renderer.toneMappingExposure=1.12;
    const scene = new T.Scene();
    scene.environmentIntensity=.37;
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
        return lamp;
    }
    const key=light(0xffefd9,3.1,-5,7,2);
    key.castShadow=true;
    key.shadow.mapSize.set(1024,1024);
    Object.assign(key.shadow.camera,{left:-5,right:5,top:5,bottom:-5,near:.1,far:22});
    key.shadow.normalBias=.012;
    key.shadow.bias=-.0003;
    light(0xa4ccff,2.1, 1,4,-4);
    light(0xffbd72,.48, 4,-2,1);
    const body = new T.Group();
    scene.add(body);
    const metal = (color,roughness=.28,metalness=.88) => new T.MeshStandardMaterial({color,roughness,metalness});
    const navy=metal(0x202d3c,.38,.78), black=metal(0x121922,.44,.63), steel=metal(0xb7c6d4,.28);
    const gold=metal(0xcf8935,.35,.78), pearl=metal(0xb8c3ce,.38,.65);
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
    const unit=8.5, baseX=1.59, floor=-2.68, baseY=floor+.163*unit;
    const upperLength=.425*unit, reach=.392*unit, offset=.134*unit, extension=.1*unit;
    const foot=group(body,baseX,floor);
    const swivel=group(body,baseX,baseY);
    const shoulder=group(swivel,0,0,.138*unit);
    const forearm=group(shoulder,upperLength,0,-.131*unit);
    const wrist=group(forearm,reach);
    const flange=group(wrist,-extension,-extension,.127*unit);

    // Align each part's local Z axis with its link, preserving the GLB's
    // quantization transforms. The model uses metres and Z-up coordinates.
    function fit(parent,name,axes,materials){
        const frame=group(parent);
        frame.scale.setScalar(unit);
        frame.quaternion.setFromRotationMatrix(new T.Matrix4().makeBasis(...axes));
        materials.forEach((material,i)=>{
            const mesh=model.getObjectByName(materials.length===1?name:name+'_'+i);
            mesh.material=material;
            frame.add(mesh);
        });
    }
    const X=new T.Vector3(1,0,0),Y=new T.Vector3(0,1,0),Z=new T.Vector3(0,0,1);
    const left=X.clone().negate(),down=Y.clone().negate();
    const cap=metal(0x26374a,.44,.48);
    fit(foot,'base',[left,Z,Y],[black,pearl]);
    fit(swivel,'shoulder',[left,Z,Y],[cap,black,pearl]);
    fit(shoulder,'upperarm',[Y,Z,X],[steel,black,pearl,cap]);
    fit(forearm,'forearm',[Y,Z,X],[cap,steel,black,pearl]);
    fit(wrist,'wrist1',[down,Z,left],[black,cap,pearl]);
    fit(group(wrist,0,0,.127*unit),'wrist2',[Z.clone().negate(),down,left],[black,cap,pearl]);
    const roll=group(wrist,-extension,0,.127*unit);
    fit(roll,'wrist3',[Z.clone().negate(),down,left],[steel]);

    drum(foot,navy,1.05,.17,-.085);
    drum(foot,steel,.97,.035,.012);
    drum(foot,black,.86,.04,.042);
    bolts(foot,.92,.038,12,.045);
    drum(flange,black,.32,.08,-.025);
    drum(flange,steel,.36,.08,-.103);
    drum(flange,navy,.32,.1,-.19);
    const tool=group(flange,0,-.318);
    box(tool,navy,1.16,.24,.5,0,0,0);
    box(tool,steel,1.19,.055,.51,0,-.1,0);
    box(tool,black,1.18,.075,.48,0,-.163,0);
    for(const side of [-1,1]){
        box(tool,steel,.06,.22,.48,side*.565,0,0);
        for(const x of [-.47,-.33,.33,.47]){
            const screw=group(tool,x,.018,side*.251);
            screw.rotation.x=side*Math.PI/2;
            drum(screw,steel,.038,.012,0);
            drum(screw,black,.023,.015,0);
        }
        box(tool,led,.105,.026,.02,0,.023,side*.25);
    }
    const halfPart=.32, padOffset=.078, padThickness=.04, gripY=-.56;
    const clampedX=halfPart+padOffset+padThickness/2;
    const fingers=[-1,1].map(side=>{
        const jaw=group(tool);
        box(jaw,black,.19,.16,.42,0,-.24,0);
        box(jaw,steel,.126,.48,.28,0,-.49,0,.012);
        box(jaw,black,padThickness,.32,.29,-side*padOffset,gripY,0,.006);
        for(const y of [-.41,-.62]) box(jaw,black,.05,.05,.285,0,y,0);
        return jaw;
    });
    // Two docking positions on the same arc about the base.
    const radius=4.48, stations=[-.57,.08];
    function position(angle){
        return [baseX-radius*Math.cos(angle)+offset*Math.sin(angle),radius*Math.sin(angle)+offset*Math.cos(angle)];
    }
    // Common machined fixture plate with mounting points and two locator nests.
    const deck=group(body,-.52,floor-.175,.24);
    box(deck,navy,6.42,.21,4.13,0,-.1,0,.07);
    box(deck,steel,6.36,.04,4.07,0,.01,0,.018);
    box(deck,black,6.22,.045,3.94,0,.041,0);
    for(let i=-4;i<=4;i++) box(deck,navy,6.21,.04,.402,0,.066,i*.435,.012);
    for(const x of [-2.92,2.92]) for(const z of [-1.74,0,1.74]){
        const hole=group(deck,x,.085,z);
        drum(hole,steel,.066,.008,0);
        drum(hole,black,.046,.012,0);
    }
    const nestShadows=[];
    for(const angle of stations){
        const [x,z]=position(angle);
        const pad=group(body,x,floor,z);
        drum(pad,black,.66,.18,0);
        drum(pad,steel,.64,.05,.105);
        drum(pad,metal(0x37414e,.58,.44),.61,.04,.15);
        nestShadows.push(contact(x,z,.5,floor+.172));
        bolts(pad,.537,.17,8,.029);
        add(pad,new T.TorusGeometry(.59,.011,8,64),gold,0,.171,0).rotation.x=Math.PI/2;
    }
    const block=group(body);
    // Housing with parallel grip faces and machined ports clear of both pads.
    const bronze=metal(0xbf843b,.39,.78);
    box(block,bronze,2*halfPart,2*halfPart,.54,0,0,0,.035);
    for(const side of [-1,1]){
        const end=group(block,0,0,side*.27);
        if(side<0) end.rotation.y=Math.PI;
        box(end,black,.59,.59,.024,0,0,0);
        box(end,steel,.58,.58,.04,0,0,.025);
        const port=group(end,0,0,.045);
        port.rotation.x=Math.PI/2;
        drum(port,navy,.223,.034,.017);
        drum(port,steel,.188,.036,.037);
        drum(port,black,.158,.023,.049);
        drum(port,bronze,.113,.012,.056);
        drum(port,black,.09,.01,.059);
        for(const x of [-.23,.23]) for(const y of [-.23,.23]){
            const screw=group(port,x,.005,y);
            drum(screw,navy,.033,.016,0);
            drum(screw,black,.018,.018,0);
        }
    }
    drum(block,black,.195,.012,.322);
    drum(block,steel,.156,.013,.326);
    drum(block,black,.129,.016,.327);
    bolts(block,.25,.32,4,.024);
    // Soft occlusion at the three fixed mounting surfaces.
    function contact(x,z,r,y=floor-.084){
        const shadow=new T.ShaderMaterial({
            transparent:true,depthWrite:false,uniforms:{strength:{value:1}},
            vertexShader:`varying vec2 v;
                void main(){v=uv-.5; gl_Position=projectionMatrix*modelViewMatrix*vec4(position,1.);}`,
            fragmentShader:`uniform float strength; varying vec2 v;
                void main(){gl_FragColor=vec4(.003,.007,.012,.88*strength*(1.-smoothstep(.32,.5,length(v))));}`
        });
        const disk=add(body,new T.PlaneGeometry(2.9*r,2.9*r),shadow,x,y,z);
        disk.rotation.x=-Math.PI/2;
        return shadow.uniforms.strength;
    }
    contact(baseX,0,1.05);
    for(const angle of stations) contact(...position(angle),.66);
    // Only batch the custom fixture and gripper. The imported links are indexed.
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
    batch(deck);
    batch(tool);
    batch(block);
    body.traverse(obj=>{
        if(obj.isMesh && !obj.material.transparent) obj.castShadow=obj.receiveShadow=true;
    });
    const view=stage.querySelector('.viewport');
    const play=stage.querySelector('.run-arm');
    let pitch=.275,yaw=.55,drag,visible=false,frame=0,last=0,progress=0,from=1,running=false;
    const restingY=floor+.17+halfPart;
    // The wrist extends horizontally AND vertically. Only the vertical
    // offsets contribute to the height needed to center the pads on the part.
    const pickup=-(flange.position.y+tool.position.y+gripY);
    const grasp=.24, release=.77;
    const status=stage.querySelector('.arm-status');
    let attempt=0;
    const stopAt=.12; // Stop with the jaws just above the workpiece.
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
        const closed=ease(.20,grasp)-ease(release,.85);
        // Hold the approach while the gripper opens, then descend between the jaws.
        const lowered=.68*ease(0,stopAt)+.32*ease(.16,.20)-ease(grasp,.39)
            +ease(.62,release)-ease(.85,1);
        nestShadows[from].value=1-ease(grasp,.31);
        nestShadows[1-from].value=ease(.70,release);
        const height=T.MathUtils.lerp(1.56,restingY+pickup,lowered);
        const distance=radius-extension;
        // Solve the two-link triangle and counter-rotate the wrist to keep the jaws vertical.
        const dy=height-baseY;
        const elbow=Math.acos(T.MathUtils.clamp((distance*distance+dy*dy-upperLength**2-reach**2)/(2*upperLength*reach),-1,1));
        const lift=Math.atan2(dy,-distance)-Math.atan2(reach*Math.sin(elbow),upperLength+reach*Math.cos(elbow));
        swivel.rotation.y=angle;
        shoulder.rotation.z=lift;
        forearm.rotation.z=elbow;
        wrist.rotation.z=-lift-elbow;
        flange.rotation.y=roll.rotation.y=-angle;
        const opening=.37+.17*(attempt ? ease(stopAt,.16) : 0);
        const jawX=T.MathUtils.lerp(opening,clampedX,closed);
        fingers.forEach((jaw,i)=>jaw.position.x=i?jawX:-jawX);

        // Parent the part to the jaws during transport, or to its stationary
        // fixture before pickup and after release. No independent flight path.
        const held=t>=grasp && t<release;
        const parent=held ? tool : body;
        if(block.parent!==parent) parent.add(block);
        if(held){
            block.position.set(0,gripY,0);
        }else{
            const [x,z]=position(t<grasp ? source : destination);
            block.position.set(x,restingY,z);
        }
    }
    function render(time) {
        frame=0;
        const dt=Math.min(.1,(time-last)/1000);
        last=time;
        if(running){
            progress+=dt/6;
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
        // Keep all four plate corners in the viewport while orbiting.
        const depth=2.305*Math.abs(Math.cos(yaw))+3.73*Math.abs(Math.sin(yaw));
        const drop=3.065*Math.cos(pitch)+depth*Math.sin(pitch);
        body.scale.setScalar(Math.min(1,(camera.top-.09)/drop));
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
        yaw=.55; pitch=.275; progress=0; from=1; running=false; attempt=0;
        label('Drag to rotate','Test grip');
        draw();
    }
    reset();
    function turn(dx,dy) {
        yaw+=dx;
        pitch=T.MathUtils.clamp(pitch+dy,.08,.72);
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
        const width=Math.max(9.25,8.1*w/h);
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
