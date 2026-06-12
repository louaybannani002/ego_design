<script setup>
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';
import * as THREE from 'three';
import { OrbitControls } from 'three/addons/controls/OrbitControls.js';
import { createShoe } from '../lib/shoeModel';

const props = defineProps({
    designCanvas: { type: Object, required: true }, // HTMLCanvasElement
    autoRotate: { type: Boolean, default: false },
    // bump this number whenever the design canvas has been redrawn
    designVersion: { type: Number, default: 0 },
});

const container = ref(null);

let renderer, scene, camera, controls, texture, frame, resizeObserver;

onMounted(() => {
    const el = container.value;

    scene = new THREE.Scene();
    camera = new THREE.PerspectiveCamera(34, 1, 0.1, 300);
    camera.position.set(13, 7.5, 46);

    renderer = new THREE.WebGLRenderer({ antialias: true, alpha: true });
    renderer.setPixelRatio(Math.min(window.devicePixelRatio, 2));
    renderer.shadowMap.enabled = true;
    renderer.shadowMap.type = THREE.PCFSoftShadowMap;
    renderer.toneMapping = THREE.ACESFilmicToneMapping;
    renderer.toneMappingExposure = 1.05;
    el.appendChild(renderer.domElement);

    // Lights
    scene.add(new THREE.HemisphereLight(0xffffff, 0x8c8377, 1.25));
    const key = new THREE.DirectionalLight(0xffffff, 2.2);
    key.position.set(14, 26, 18);
    key.castShadow = true;
    key.shadow.mapSize.set(2048, 2048);
    key.shadow.camera.left = key.shadow.camera.bottom = -30;
    key.shadow.camera.right = key.shadow.camera.top = 30;
    scene.add(key);
    const fill = new THREE.DirectionalLight(0xfff3e0, 0.55);
    fill.position.set(-18, 10, -14);
    scene.add(fill);

    // Shoe
    const shoe = createShoe(props.designCanvas);
    texture = shoe.texture;
    scene.add(shoe.group);

    // Soft contact shadow
    const ground = new THREE.Mesh(
        new THREE.CircleGeometry(40),
        new THREE.ShadowMaterial({ opacity: 0.16 }),
    );
    ground.rotation.x = -Math.PI / 2;
    ground.receiveShadow = true;
    scene.add(ground);

    controls = new OrbitControls(camera, renderer.domElement);
    controls.target.set(0, 5.5, 0);
    controls.enableDamping = true;
    controls.dampingFactor = 0.06;
    controls.enablePan = false;
    controls.minDistance = 20;
    controls.maxDistance = 70;
    controls.maxPolarAngle = 1.5;
    controls.autoRotate = props.autoRotate;
    controls.autoRotateSpeed = 1.6;

    const resize = () => {
        const { clientWidth: w, clientHeight: h } = el;
        if (!w || !h) return;
        camera.aspect = w / h;
        camera.updateProjectionMatrix();
        renderer.setSize(w, h);
    };
    resize();
    resizeObserver = new ResizeObserver(resize);
    resizeObserver.observe(el);

    const animate = () => {
        frame = requestAnimationFrame(animate);
        controls.update();
        renderer.render(scene, camera);
    };
    animate();
});

watch(
    () => props.designVersion,
    () => {
        if (texture) texture.needsUpdate = true;
    },
);

watch(
    () => props.autoRotate,
    (value) => {
        if (controls) controls.autoRotate = value;
    },
);

onBeforeUnmount(() => {
    cancelAnimationFrame(frame);
    resizeObserver?.disconnect();
    controls?.dispose();
    scene?.traverse((obj) => {
        obj.geometry?.dispose();
        const materials = Array.isArray(obj.material) ? obj.material : [obj.material];
        materials.forEach((m) => m?.dispose());
    });
    texture?.dispose();
    renderer?.dispose();
    renderer?.domElement?.remove();
});

/** Renders the current view and returns it as a PNG data URL. */
function snapshot() {
    renderer.render(scene, camera);
    return renderer.domElement.toDataURL('image/png');
}

defineExpose({ snapshot });
</script>

<template>
    <div ref="container" class="h-full w-full cursor-grab active:cursor-grabbing"></div>
</template>
