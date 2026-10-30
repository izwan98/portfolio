import * as THREE from 'three';
import { loadCapri } from './model.js';

/**
 * A small transparent WebGL canvas with Capri in it. Loaded lazily by cameo.js,
 * so three.js is only downloaded when she actually shows up.
 */
export async function createStage(url) {
    const { model, box } = await loadCapri(url);

    const renderer = new THREE.WebGLRenderer({ antialias: true, alpha: true, powerPreference: 'low-power' });
    renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));
    renderer.outputColorSpace = THREE.SRGBColorSpace;
    renderer.setClearColor(0x000000, 0);

    const scene = new THREE.Scene();
    const camera = new THREE.PerspectiveCamera(30, 1, 0.01, 100);

    const size = box.getSize(new THREE.Vector3());
    model.position.sub(box.getCenter(new THREE.Vector3())); // turn around her own centre
    const pivot = new THREE.Group();
    pivot.add(model);
    scene.add(pivot);

    let w = 0;
    let h = 0;
    function resize(width, height) {
        if (width === w && height === h) return;
        w = width;
        h = height;
        renderer.setSize(w, h, false);
        camera.aspect = w / h;
        // Fit her height, and enough width that her hair stays in frame when she turns.
        const fit = Math.max(size.y * 1.08, 2.1 / camera.aspect);
        camera.position.set(0, 0, fit / (2 * Math.tan(THREE.MathUtils.degToRad(camera.fov / 2))));
        camera.lookAt(0, 0, 0);
        camera.updateProjectionMatrix();
    }

    function render({ yaw = 0, roll = 0 } = {}) {
        pivot.rotation.set(0, yaw, roll);
        renderer.render(scene, camera);
    }

    return { canvas: renderer.domElement, resize, render };
}
