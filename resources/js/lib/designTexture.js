/**
 * Composites the side-panel texture of the shoe: a white leather base
 * plus the customer's artwork with its transform / filter settings.
 * The canvas maps onto the whole side profile of the upper
 * (heel on the left, toe on the right).
 */

export const TEXTURE_WIDTH = 1280;
export const TEXTURE_HEIGHT = 512;

export const defaultSettings = () => ({
    scale: 0.62, // artwork height relative to panel height
    offsetX: -0.06, // -0.5 .. 0.5 of panel width (0 = centre)
    offsetY: 0.02, // -0.5 .. 0.5 of panel height
    rotation: 0, // degrees
    opacity: 1,
    grayscale: false,
    fade: true, // soft-fade the artwork edges into the leather
});

export function createDesignCanvas() {
    const canvas = document.createElement('canvas');
    canvas.width = TEXTURE_WIDTH;
    canvas.height = TEXTURE_HEIGHT;
    return canvas;
}

function drawLeatherBase(ctx, w, h) {
    ctx.fillStyle = '#f7f5f0';
    ctx.fillRect(0, 0, w, h);

    // Subtle vertical tone variation so the leather doesn't look flat.
    const grad = ctx.createLinearGradient(0, 0, 0, h);
    grad.addColorStop(0, 'rgba(255,255,255,0.35)');
    grad.addColorStop(0.55, 'rgba(0,0,0,0)');
    grad.addColorStop(1, 'rgba(120,110,95,0.08)');
    ctx.fillStyle = grad;
    ctx.fillRect(0, 0, w, h);

    // Faint stitched panel seams, AF1 style.
    ctx.strokeStyle = 'rgba(120,112,100,0.22)';
    ctx.lineWidth = 3;
    ctx.setLineDash([10, 8]);
    ctx.beginPath();
    ctx.moveTo(w * 0.25, h * 0.08);
    ctx.quadraticCurveTo(w * 0.3, h * 0.62, w * 0.18, h);
    ctx.moveTo(w * 0.72, h * 0.55);
    ctx.quadraticCurveTo(w * 0.8, h * 0.75, w * 0.93, h * 0.82);
    ctx.stroke();
    ctx.setLineDash([]);
}

function artworkLayer(image, settings, w, h) {
    const layer = document.createElement('canvas');
    layer.width = w;
    layer.height = h;
    const ctx = layer.getContext('2d');

    const targetH = settings.scale * h;
    const targetW = targetH * (image.width / image.height);
    const cx = w / 2 + settings.offsetX * w;
    const cy = h / 2 - settings.offsetY * h;

    ctx.save();
    ctx.translate(cx, cy);
    ctx.rotate((settings.rotation * Math.PI) / 180);
    if (settings.grayscale) ctx.filter = 'grayscale(100%) contrast(108%)';
    ctx.drawImage(image, -targetW / 2, -targetH / 2, targetW, targetH);
    ctx.restore();

    if (settings.fade) {
        // Erase the edges of the artwork with a radial mask so it
        // blends into the leather instead of ending in a hard square.
        ctx.globalCompositeOperation = 'destination-in';
        const r = Math.max(targetW, targetH) / 2;
        const mask = ctx.createRadialGradient(cx, cy, r * 0.45, cx, cy, r);
        mask.addColorStop(0, 'rgba(0,0,0,1)');
        mask.addColorStop(1, 'rgba(0,0,0,0)');
        ctx.fillStyle = mask;
        ctx.fillRect(0, 0, w, h);
        ctx.globalCompositeOperation = 'source-over';
    }

    return layer;
}

/**
 * Redraws the full texture. `image` may be null (plain triple-white shoe).
 */
export function drawDesign(canvas, image, settings) {
    const ctx = canvas.getContext('2d');
    const { width: w, height: h } = canvas;

    drawLeatherBase(ctx, w, h);

    if (image) {
        ctx.save();
        ctx.globalAlpha = settings.opacity;
        ctx.drawImage(artworkLayer(image, settings, w, h), 0, 0);
        ctx.restore();
    }
}
