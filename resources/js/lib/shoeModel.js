import * as THREE from 'three';

/**
 * Procedural AF1-style sneaker. The upper is an extruded side-profile
 * silhouette; its two flat side faces receive the customer's design as a
 * canvas texture (the same way Nike By You shows panels). White overlay
 * pieces (toe cap, lace guard, laces, heel tab) sit slightly proud of the
 * textured panel to give it the classic Air Force 1 look.
 *
 * Coordinate system: x runs heel (0) → toe (~30), y is up, the shoe is
 * extruded along z and centred on the z axis.
 */

const LEATHER = { color: 0xf5f3ee, roughness: 0.52, metalness: 0.02 };
const SOLE = { color: 0xffffff, roughness: 0.3, metalness: 0.0 };

function soleShape() {
    const s = new THREE.Shape();
    s.moveTo(0.6, 0);
    s.quadraticCurveTo(-0.7, 0.1, -0.55, 1.6);
    s.quadraticCurveTo(-0.45, 2.9, 1.2, 3.0);
    s.quadraticCurveTo(15.0, 2.7, 27.5, 2.25);
    s.quadraticCurveTo(30.5, 2.15, 30.3, 1.0);
    s.quadraticCurveTo(30.1, 0.0, 28.0, 0);
    s.closePath();
    return s;
}

function upperShape() {
    const s = new THREE.Shape();
    s.moveTo(1.2, 2.0);
    s.quadraticCurveTo(-0.4, 3.2, -0.2, 6.5); // heel counter
    s.quadraticCurveTo(-0.1, 9.2, 1.0, 9.9);
    s.quadraticCurveTo(2.6, 10.6, 4.2, 10.0); // collar top
    s.quadraticCurveTo(6.0, 9.0, 7.2, 8.6); // ankle dip
    s.quadraticCurveTo(8.8, 8.1, 11.5, 7.5); // throat
    s.quadraticCurveTo(17.0, 6.5, 21.5, 5.2); // instep
    s.quadraticCurveTo(26.5, 4.0, 28.8, 3.0); // toe box
    s.quadraticCurveTo(29.9, 2.5, 29.0, 2.0);
    s.closePath();
    return s;
}

function toeCapShape() {
    const s = new THREE.Shape();
    s.moveTo(21.0, 2.0);
    s.quadraticCurveTo(24.6, 5.3, 28.8, 3.0);
    s.quadraticCurveTo(29.9, 2.5, 29.0, 2.0);
    s.closePath();
    return s;
}

function heelTabShape() {
    const s = new THREE.Shape();
    s.moveTo(0.2, 6.8);
    s.quadraticCurveTo(0.1, 9.0, 1.0, 9.7);
    s.quadraticCurveTo(1.8, 10.2, 2.6, 9.8);
    s.quadraticCurveTo(1.9, 8.6, 1.8, 6.7);
    s.closePath();
    return s;
}

function extrude(shape, { depth, bevel, segments = 32, bevelSegments = 4 }) {
    const geometry = new THREE.ExtrudeGeometry(shape, {
        depth,
        curveSegments: segments,
        bevelEnabled: true,
        bevelThickness: bevel,
        bevelSize: bevel * 0.85,
        bevelSegments,
    });
    geometry.translate(0, 0, -depth / 2);
    geometry.computeVertexNormals();
    return geometry;
}

/**
 * The extrusion's flat cap faces (material index 0) get UVs equal to the
 * shape's raw x/y coordinates; normalise them to 0..1 so the design
 * canvas spans the whole side panel.
 */
function normaliseCapUVs(geometry) {
    const uv = geometry.attributes.uv;
    const group = geometry.groups.find((g) => g.materialIndex === 0);
    if (!group) return;

    let minU = Infinity, maxU = -Infinity, minV = Infinity, maxV = -Infinity;
    for (let i = group.start; i < group.start + group.count; i++) {
        minU = Math.min(minU, uv.getX(i));
        maxU = Math.max(maxU, uv.getX(i));
        minV = Math.min(minV, uv.getY(i));
        maxV = Math.max(maxV, uv.getY(i));
    }
    for (let i = group.start; i < group.start + group.count; i++) {
        uv.setXY(
            i,
            (uv.getX(i) - minU) / (maxU - minU),
            (uv.getY(i) - minV) / (maxV - minV),
        );
    }
    uv.needsUpdate = true;
}

function buildLaces(group, material) {
    // The extrusion bevel pushes the real surface ~0.9 units out from the
    // silhouette, so the laces sit that much above the drawn throat line.
    const positions = [
        [9.0, 9.0],
        [11.5, 8.5],
        [14.2, 7.9],
        [16.8, 7.3],
        [19.2, 6.7],
    ];
    const geometry = new THREE.BoxGeometry(1.05, 0.5, 6.2);
    for (const [x, y] of positions) {
        const lace = new THREE.Mesh(geometry, material);
        lace.position.set(x, y, 0);
        lace.rotation.z = -0.28;
        lace.castShadow = true;
        group.add(lace);
    }
}

/**
 * Builds the shoe.
 *
 * @param {HTMLCanvasElement} designCanvas canvas holding the side-panel design
 * @returns {{ group: THREE.Group, texture: THREE.CanvasTexture }}
 */
export function createShoe(designCanvas) {
    const texture = new THREE.CanvasTexture(designCanvas);
    texture.colorSpace = THREE.SRGBColorSpace;
    texture.anisotropy = 8;

    const leather = new THREE.MeshStandardMaterial(LEATHER);
    const sole = new THREE.MeshStandardMaterial(SOLE);
    const panel = new THREE.MeshStandardMaterial({
        map: texture,
        roughness: 0.6,
        metalness: 0.02,
    });

    const group = new THREE.Group();

    const add = (geometry, materials, shadow = true) => {
        const mesh = new THREE.Mesh(geometry, materials);
        mesh.castShadow = shadow;
        mesh.receiveShadow = false;
        group.add(mesh);
        return mesh;
    };

    add(extrude(soleShape(), { depth: 9.0, bevel: 0.5 }), sole);

    const upperGeometry = extrude(upperShape(), { depth: 7.0, bevel: 1.1, bevelSegments: 6 });
    normaliseCapUVs(upperGeometry);
    add(upperGeometry, [panel, leather]);

    add(extrude(toeCapShape(), { depth: 8.9, bevel: 0.45 }), leather);
    add(extrude(heelTabShape(), { depth: 8.6, bevel: 0.4 }), leather);

    // Tongue peeking out of the throat behind the first lace.
    const tongueShape = new THREE.Shape();
    tongueShape.absellipse(8.2, 9.4, 2.5, 1.4, 0, Math.PI * 2);
    const tongue = add(extrude(tongueShape, { depth: 3.0, bevel: 0.6 }), leather);
    tongue.rotation.z = 0;
    buildLaces(group, leather);

    // Centre the shoe on the origin so it rotates around its middle.
    const box = new THREE.Box3().setFromObject(group);
    const centerX = (box.min.x + box.max.x) / 2;
    group.children.forEach((child) => {
        child.position.x -= centerX;
    });

    // Slightly compress lengthwise / stretch upward for sneaker proportions.
    group.scale.set(0.94, 1.12, 1.0);

    return { group, texture };
}
