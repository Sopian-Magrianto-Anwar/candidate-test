import * as THREE from 'three';
import { FBXLoader } from 'three/addons/loaders/FBXLoader.js';
import { OrbitControls } from 'three/addons/controls/OrbitControls.js';

// 1. Scene & Camera
const scene = new THREE.Scene();
scene.background = new THREE.Color(0x000000);

const camera = new THREE.PerspectiveCamera(50, window.innerWidth / window.innerHeight, 0.1, 1000);
camera.position.set(5, 5, 8);

// 2. Renderer
const renderer = new THREE.WebGLRenderer({ antialias: true });
renderer.setSize(window.innerWidth, window.innerHeight);
renderer.setPixelRatio(window.devicePixelRatio);
document.body.appendChild(renderer.domElement);

// 3. Controls
const controls = new OrbitControls(camera, renderer.domElement);
controls.enableDamping = true;

// 4. Lights
scene.add(new THREE.AmbientLight(0xffffff, 1.0));
const dirLight = new THREE.DirectionalLight(0xffffff, 1.5);
dirLight.position.set(10, 15, 10);
scene.add(dirLight);

// 5. Helpers
scene.add(new THREE.AxesHelper(5));

// 6. Assets Loader
const textureLoader = new THREE.TextureLoader();
const woodTex = textureLoader.load('model/wood/wood.fbm/Colormap.png');

// Fungsi Label Teks (Digital Legend)
function createLabel(text, position) {
    const canvas = document.createElement('canvas');
    const ctx = canvas.getContext('2d');
    canvas.width = 256;
    canvas.height = 128;
    ctx.fillStyle = 'white';
    ctx.font = 'Bold 60px Arial';
    ctx.textAlign = 'center';
    ctx.fillText(text, 128, 80);

    const texture = new THREE.CanvasTexture(canvas);
    const spriteMat = new THREE.SpriteMaterial({ map: texture, transparent: true });
    const sprite = new THREE.Sprite(spriteMat);
    sprite.position.copy(position);
    sprite.scale.set(0.8, 0.4, 1);
    scene.add(sprite);
}

// Fungsi Garis Dimensi
function createDimLine(start, end) {
    const material = new THREE.LineBasicMaterial({ color: 0xffffff });
    const points = [new THREE.Vector3(...start), new THREE.Vector3(...end)];
    const geometry = new THREE.BufferGeometry().setFromPoints(points);
    const line = new THREE.Line(geometry, material);
    scene.add(line);
}

// 7. Loading Model
const loader = new FBXLoader();
loader.load('model/wood/wood.fbx', (fbx) => {
    
    const setupBlock = (w, h, d, x, y, z) => {
        const mesh = fbx.clone();
        const bbox = new THREE.Box3().setFromObject(mesh);
        const size = bbox.getSize(new THREE.Vector3());
        mesh.scale.set(w / size.x, h / size.y, d / size.z);
        
        mesh.traverse(c => {
            if (c.isMesh) c.material = new THREE.MeshStandardMaterial({ map: woodTex });
        });

        // Add Points
        const dotGeo = new THREE.SphereGeometry(0.05);
        const dotMat = new THREE.MeshBasicMaterial({ color: 0xffffff });
        const corners = [
            [w/2, h/2, d/2], [w/2, h/2, -d/2], [w/2, -h/2, d/2], [w/2, -h/2, -d/2],
            [-w/2, h/2, d/2], [-w/2, h/2, -d/2], [-w/2, -h/2, d/2], [-w/2, -h/2, -d/2]
        ];
        corners.forEach(p => {
            const dot = new THREE.Mesh(dotGeo, dotMat);
            dot.position.set(p[0]+x, p[1]+y, p[2]+z);
            scene.add(dot);
        });

        const edges = new THREE.EdgesGeometry(new THREE.BoxGeometry(w, h, d));
        const line = new THREE.LineSegments(edges, new THREE.LineBasicMaterial({ color: 0xffffff }));
        line.position.set(x, y, z);
        scene.add(line);

        mesh.position.set(x, y, z);
        scene.add(mesh);
    };

    // Susunan sesuai Gambar
    // Base Long (3m)
    setupBlock(3, 0.2, 0.5, 1.5, 0.1, 0.25);
    createLabel("3m", new THREE.Vector3(1.5, 0.5, -0.1));

    // Base Short (0.54m)
    setupBlock(0.5, 0.2, 0.54, 0.25, 0.1, 0.77);
    createLabel("0.54m", new THREE.Vector3(-0.2, 0.1, 0.77));
    createLabel("0.5m", new THREE.Vector3(0.25, -0.1, 1.2));

    // Top Block (2m)
    setupBlock(2, 0.2, 0.4, 1.0, 0.3, 0.2);
    createLabel("2m", new THREE.Vector3(1.0, 0.6, 0.2));
    createLabel("0.4m", new THREE.Vector3(2.2, 0.3, 0.2));
    createLabel("0.2m", new THREE.Vector3(2.1, 0.5, 0.4));

}, undefined, (e) => console.error(e));

// 8. Animation
function animate() {
    requestAnimationFrame(animate);
    controls.update();
    renderer.render(scene, camera);
}

window.addEventListener('resize', () => {
    camera.aspect = window.innerWidth / window.innerHeight;
    camera.updateProjectionMatrix();
    renderer.setSize(window.innerWidth, window.innerHeight);
});

animate();