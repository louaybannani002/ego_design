import { defineStore } from 'pinia';
import { markRaw } from 'vue';
import { defaultSettings } from '../lib/designTexture';

export const useDesignerStore = defineStore('designer', {
    state: () => ({
        artworkImage: null, // HTMLImageElement (markRaw)
        artworkBlob: null, // Blob to upload
        source: 'upload', // upload | ai
        settings: defaultSettings(),
        savedDesign: null, // response from POST /api/designs
    }),

    getters: {
        hasArtwork: (state) => state.artworkImage !== null,
    },

    actions: {
        async setArtworkFromBlob(blob, source = 'upload') {
            const url = URL.createObjectURL(blob);
            try {
                const image = await loadImage(url);
                this.artworkImage = markRaw(image);
                this.artworkBlob = blob;
                this.source = source;
                this.savedDesign = null;
            } finally {
                // The Image keeps its decoded bitmap; the object URL must
                // stay alive while the <img> src is used, so revoke later.
                setTimeout(() => URL.revokeObjectURL(url), 30_000);
            }
        },

        clearArtwork() {
            this.artworkImage = null;
            this.artworkBlob = null;
            this.savedDesign = null;
            this.settings = defaultSettings();
        },
    },
});

function loadImage(src) {
    return new Promise((resolve, reject) => {
        const image = new Image();
        image.crossOrigin = 'anonymous';
        image.onload = () => resolve(image);
        image.onerror = () => reject(new Error('Could not load the image.'));
        image.src = src;
    });
}
