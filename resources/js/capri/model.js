import * as THREE from 'three';
import { GLTFLoader } from 'three/addons/loaders/GLTFLoader.js';

/**
 * Capri's 3D model, in its original colours: hot-pink hair with a neon-green tip,
 * blue and white eyes, a lean black base.
 *
 * Model: "Capri (Project Capricorn)" (https://skfb.ly/pPxUr) by 0x00001337, CC-BY-4.0.
 */
export const PALETTE = {
    pink: '#FE0353',
    green: '#19F267',
    blue: '#1961C5',
    white: '#EBE9EA',
    black: '#010504',
};

/** Load the model. Returns the scene object and its bounds. */
export async function loadCapri(url) {
    const gltf = await new GLTFLoader().loadAsync(url);
    const model = gltf.scene;
    const box = new THREE.Box3().setFromObject(model);
    return { model, box };
}
