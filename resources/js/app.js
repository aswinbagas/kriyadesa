import './bootstrap';

import Alpine from 'alpinejs';
import sort from '@alpinejs/sort';
import QRCode from 'qrcode';

window.Alpine = Alpine;
window.QRCode = QRCode;

Alpine.plugin(sort);

Alpine.data('productGallery', (config = {}) => ({
    availability: config.availability || 'ready_stock',
    tiers: Array.isArray(config.tiers) ? config.tiers : [],
    galleryItems: [],
    deletedExistingImages: [],
    newCounter: 0,

    init() {
        const existingImages = Array.isArray(config.existingImages) ? config.existingImages : [];
        const oldDeleteIds = Array.isArray(config.oldDeleteIds)
            ? config.oldDeleteIds.map((id) => Number(id))
            : [];
        const oldGalleryOrder = Array.isArray(config.oldGalleryOrder) ? config.oldGalleryOrder : [];

        const existingMap = new Map();
        existingImages.forEach((img) => {
            existingMap.set(Number(img.id), {
                uid: `existing-${img.id}`,
                type: 'existing',
                id: Number(img.id),
                url: img.url,
                name: 'Foto tersimpan',
                newIndex: null,
            });
        });

        const deleted = [];
        const activePool = new Map();
        existingMap.forEach((item, id) => {
            if (oldDeleteIds.includes(id)) {
                deleted.push(item);
            } else {
                activePool.set(id, item);
            }
        });

        const ordered = [];
        oldGalleryOrder.forEach((token) => {
            if (typeof token === 'string' && token.startsWith('existing:')) {
                const id = Number(token.slice('existing:'.length));
                if (activePool.has(id)) {
                    ordered.push(activePool.get(id));
                    activePool.delete(id);
                }
            }
        });
        activePool.forEach((item) => ordered.push(item));

        this.galleryItems = ordered;
        this.deletedExistingImages = deleted;
    },

    sortConfig() {
        return {
            forceFallback: true,
            fallbackOnBody: true,
            fallbackTolerance: 4,
            animation: 180,
            draggable: '[data-gallery-item]',
            ghostClass: 'opacity-40',
            chosenClass: 'ring-2 ring-[#B85032]',
            onStart() {
                document.body.classList.add('sorting');
                const fallbackEl = document.querySelector('.sortable-fallback');
                if (fallbackEl) {
                    fallbackEl._x_ignore = true;
                }
            },
            onEnd() {
                document.body.classList.remove('sorting');
            },
        };
    },

    reorderBySort(uid, newPosition) {
        const oldIndex = this.galleryItems.findIndex((item) => item.uid === uid);
        if (oldIndex === -1 || newPosition < 0 || newPosition >= this.galleryItems.length) {
            return;
        }
        if (oldIndex === newPosition) {
            return;
        }

        const updated = [...this.galleryItems];
        const [moved] = updated.splice(oldIndex, 1);
        updated.splice(newPosition, 0, moved);
        this.galleryItems = updated;

        this.syncFileInput();
    },

    addTier() {
        this.tiers.push({ min_qty: '', max_qty: '', unit_price: '' });
    },

    removeTier(idx) {
        this.tiers.splice(idx, 1);
    },

    handleNewImages(event) {
        const files = Array.from(event.target.files || []).filter((file) =>
            file.type.startsWith('image/')
        );
        if (files.length === 0) {
            this.syncFileInput();
            return;
        }

        const newItems = files.map((file) => {
            this.newCounter += 1;
            return {
                uid: `new-${this.newCounter}`,
                type: 'new',
                id: null,
                file,
                url: URL.createObjectURL(file),
                name: file.name,
                newIndex: null,
            };
        });

        this.galleryItems = [...this.galleryItems, ...newItems];
        this.syncFileInput();
    },

    removeItem(uid) {
        const idx = this.galleryItems.findIndex((item) => item.uid === uid);
        if (idx === -1) return;

        const [removed] = this.galleryItems.splice(idx, 1);
        if (removed.type === 'existing') {
            this.deletedExistingImages.push(removed);
        } else if (removed.url) {
            URL.revokeObjectURL(removed.url);
        }

        this.syncFileInput();
    },

    restoreDeletedImage(id) {
        const idx = this.deletedExistingImages.findIndex((item) => item.id === id);
        if (idx === -1) return;

        const [restored] = this.deletedExistingImages.splice(idx, 1);
        this.galleryItems.push(restored);
        this.syncFileInput();
    },

    moveItem(index, delta) {
        const target = index + delta;
        if (target < 0 || target >= this.galleryItems.length) return;

        const updated = [...this.galleryItems];
        const [moved] = updated.splice(index, 1);
        updated.splice(target, 0, moved);
        this.galleryItems = updated;

        this.syncFileInput();
    },

    syncFileInput() {
        let nextNewIdx = 0;
        const dt = typeof DataTransfer !== 'undefined' ? new DataTransfer() : null;

        this.galleryItems.forEach((item) => {
            if (item.type === 'new') {
                item.newIndex = nextNewIdx++;
                if (dt && item.file) {
                    dt.items.add(item.file);
                }
            } else {
                item.newIndex = null;
            }
        });

        if (dt && this.$refs.fileInput) {
            this.$refs.fileInput.files = dt.files;
        }
    },

    galleryOrderToken(item) {
        return item.type === 'existing' ? `existing:${item.id}` : `new:${item.newIndex}`;
    },
}));

Alpine.start();
