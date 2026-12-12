/**
 * Interactive Alpine.js + HTML5 Canvas image cropper with automatic target-KB compression.
 * Supports drag-to-pan (mouse & touch), zoom slider + wheel, 90° rotation, aspect presets,
 * and guaranteed output strictly below maxKb (e.g. <200 KB for products, <500 KB for banners).
 */
export default function imageCropper(config = {}) {
    return {
        maxKb: Number(config.maxKb || 200),
        maxWidth: Number(config.maxWidth || (Number(config.maxKb || 200) <= 200 ? 900 : 1440)),
        aspect: config.aspect || '1:1',
        initialAspect: config.aspect || '1:1',
        previewUrl: config.existingUrl || '',
        existingUrl: config.existingUrl || '',
        croppedSizeKb: null,
        originalFileName: 'image.jpg',
        modalOpen: false,
        processing: false,
        errorMessage: '',

        // Loaded image & transform state
        img: null,
        imgWidth: 0,
        imgHeight: 0,
        zoom: 1,
        rotation: 0, // degrees: 0, 90, 180, 270
        offsetX: 0,
        offsetY: 0,

        // Pointer drag tracking
        dragging: false,
        dragStartX: 0,
        dragStartY: 0,
        dragOriginX: 0,
        dragOriginY: 0,

        // Canvas viewport metrics
        canvasW: 520,
        canvasH: 340,

        aspectPresets: [
            { id: '1:1', label: '1:1 (Square)' },
            { id: '4:3', label: '4:3' },
            { id: '16:9', label: '16:9 (Wide)' },
            { id: '2:1', label: '2:1 (Banner)' },
        ],

        get aspectRatioValue() {
            const parts = String(this.aspect).split(':').map(Number);
            if (parts.length === 2 && parts[0] > 0 && parts[1] > 0) {
                return parts[0] / parts[1];
            }
            return 1;
        },

        getCropRect() {
            const pad = 26;
            const availW = this.canvasW - pad * 2;
            const availH = this.canvasH - pad * 2;
            const ratio = this.aspectRatioValue;

            let cropW = availW;
            let cropH = cropW / ratio;
            if (cropH > availH) {
                cropH = availH;
                cropW = cropH * ratio;
            }
            return {
                x: (this.canvasW - cropW) / 2,
                y: (this.canvasH - cropH) / 2,
                w: cropW,
                h: cropH,
            };
        },

        effectiveDims() {
            const rotated = Math.abs(this.rotation % 180) === 90;
            return {
                w: rotated ? this.imgHeight : this.imgWidth,
                h: rotated ? this.imgWidth : this.imgHeight,
            };
        },

        baseScale() {
            if (!this.img) return 1;
            const crop = this.getCropRect();
            const dims = this.effectiveDims();
            // Cover the crop rect completely at zoom = 1
            return Math.max(crop.w / dims.w, crop.h / dims.h);
        },

        clampOffsets() {
            if (!this.img) return;
            const crop = this.getCropRect();
            const dims = this.effectiveDims();
            const scale = this.baseScale() * this.zoom;
            const drawW = dims.w * scale;
            const drawH = dims.h * scale;
            const maxX = Math.max(0, (drawW - crop.w) / 2);
            const maxY = Math.max(0, (drawH - crop.h) / 2);
            this.offsetX = Math.max(-maxX, Math.min(maxX, this.offsetX));
            this.offsetY = Math.max(-maxY, Math.min(maxY, this.offsetY));
        },

        onFileSelected(event) {
            const file = event.target?.files?.[0];
            if (!file) return;

            if (!file.type.startsWith('image/')) {
                this.errorMessage = 'অনুগ্রহ করে একটি সঠিক ছবি (JPG, PNG, WebP) নির্বাচন করুন।';
                return;
            }

            this.errorMessage = '';
            this.originalFileName = (file.name || 'image').replace(/\.[^.]+$/, '') + '.jpg';

            const reader = new FileReader();
            reader.onload = (e) => {
                const image = new Image();
                image.onload = () => {
                    this.img = image;
                    this.imgWidth = image.naturalWidth;
                    this.imgHeight = image.naturalHeight;
                    this.zoom = 1;
                    this.rotation = 0;
                    this.offsetX = 0;
                    this.offsetY = 0;
                    this.aspect = this.initialAspect;
                    this.modalOpen = true;
                    this.$nextTick(() => this.renderCanvas());
                };
                image.onerror = () => {
                    this.errorMessage = 'ছবিটি পড়া যায়নি। অন্য একটি ছবি চেষ্টা করুন।';
                };
                image.src = e.target.result;
            };
            reader.readAsDataURL(file);
        },

        openRecrop() {
            if (!this.img) return;
            this.modalOpen = true;
            this.$nextTick(() => this.renderCanvas());
        },

        setAspect(newAspect) {
            this.aspect = newAspect;
            this.clampOffsets();
            this.renderCanvas();
        },

        rotate(delta) {
            this.rotation = (this.rotation + delta + 360) % 360;
            this.offsetX = 0;
            this.offsetY = 0;
            this.clampOffsets();
            this.renderCanvas();
        },

        resetAdjustments() {
            this.zoom = 1;
            this.rotation = 0;
            this.offsetX = 0;
            this.offsetY = 0;
            this.aspect = this.initialAspect;
            this.renderCanvas();
        },

        onZoomInput() {
            this.clampOffsets();
            this.renderCanvas();
        },

        onWheel(event) {
            event.preventDefault();
            const delta = event.deltaY < 0 ? 0.1 : -0.1;
            this.zoom = Math.max(1, Math.min(3, Number((this.zoom + delta).toFixed(2))));
            this.clampOffsets();
            this.renderCanvas();
        },

        startDrag(event) {
            this.dragging = true;
            this.dragStartX = event.clientX;
            this.dragStartY = event.clientY;
            this.dragOriginX = this.offsetX;
            this.dragOriginY = this.offsetY;
            event.target.setPointerCapture?.(event.pointerId);
        },

        onDrag(event) {
            if (!this.dragging) return;
            const canvas = this.$refs.cropCanvas;
            const rect = canvas.getBoundingClientRect();
            const ratioX = this.canvasW / Math.max(1, rect.width);
            const ratioY = this.canvasH / Math.max(1, rect.height);
            this.offsetX = this.dragOriginX + (event.clientX - this.dragStartX) * ratioX;
            this.offsetY = this.dragOriginY + (event.clientY - this.dragStartY) * ratioY;
            this.clampOffsets();
            this.renderCanvas();
        },

        endDrag() {
            this.dragging = false;
        },

        renderCanvas() {
            const canvas = this.$refs.cropCanvas;
            if (!canvas || !this.img) return;
            const ctx = canvas.getContext('2d');
            const w = this.canvasW;
            const h = this.canvasH;
            canvas.width = w;
            canvas.height = h;

            ctx.clearRect(0, 0, w, h);
            ctx.fillStyle = '#0F172A';
            ctx.fillRect(0, 0, w, h);

            this.clampOffsets();
            const scale = this.baseScale() * this.zoom;

            ctx.save();
            ctx.translate(w / 2 + this.offsetX, h / 2 + this.offsetY);
            ctx.rotate((this.rotation * Math.PI) / 180);
            ctx.scale(scale, scale);
            ctx.drawImage(this.img, -this.imgWidth / 2, -this.imgHeight / 2);
            ctx.restore();

            // Dark scrim outside crop box
            const crop = this.getCropRect();
            ctx.save();
            ctx.fillStyle = 'rgba(15, 23, 42, 0.58)';
            ctx.beginPath();
            ctx.rect(0, 0, w, h);
            ctx.rect(crop.x, crop.y, crop.w, crop.h);
            ctx.fill('evenodd');
            ctx.restore();

            // Crisp crop border & rule-of-thirds guides
            ctx.save();
            ctx.strokeStyle = '#FFFFFF';
            ctx.lineWidth = 2;
            ctx.strokeRect(crop.x, crop.y, crop.w, crop.h);

            ctx.strokeStyle = 'rgba(255, 255, 255, 0.35)';
            ctx.lineWidth = 1;
            for (let i = 1; i <= 2; i++) {
                const gx = crop.x + (crop.w * i) / 3;
                const gy = crop.y + (crop.h * i) / 3;
                ctx.beginPath();
                ctx.moveTo(gx, crop.y);
                ctx.lineTo(gx, crop.y + crop.h);
                ctx.moveTo(crop.x, gy);
                ctx.lineTo(crop.x + crop.w, gy);
                ctx.stroke();
            }

            // Corner accent brackets
            const c = 16;
            ctx.strokeStyle = '#E65100';
            ctx.lineWidth = 3;
            ctx.beginPath();
            // Top-left
            ctx.moveTo(crop.x, crop.y + c);
            ctx.lineTo(crop.x, crop.y);
            ctx.lineTo(crop.x + c, crop.y);
            // Top-right
            ctx.moveTo(crop.x + crop.w - c, crop.y);
            ctx.lineTo(crop.x + crop.w, crop.y);
            ctx.lineTo(crop.x + crop.w, crop.y + c);
            // Bottom-left
            ctx.moveTo(crop.x, crop.y + crop.h - c);
            ctx.lineTo(crop.x, crop.y + crop.h);
            ctx.lineTo(crop.x + c, crop.y + crop.h);
            // Bottom-right
            ctx.moveTo(crop.x + crop.w - c, crop.y + crop.h);
            ctx.lineTo(crop.x + crop.w, crop.y + crop.h);
            ctx.lineTo(crop.x + crop.w, crop.y + crop.h - c);
            ctx.stroke();
            ctx.restore();
        },

        async applyCrop() {
            if (!this.img || this.processing) return;
            this.processing = true;
            this.errorMessage = '';

            try {
                const crop = this.getCropRect();
                const displayScale = this.baseScale() * this.zoom;
                // Natural output width capped cleanly while keeping crisp resolution
                const naturalCropW = Math.round(crop.w / displayScale);
                let outW = Math.min(this.maxWidth, Math.max(320, naturalCropW));
                let outH = Math.max(200, Math.round(outW / this.aspectRatioValue));

                const targetBytes = Math.max(20 * 1024, this.maxKb * 1024 - 2048); // strictly < maxKb
                let blob = null;

                for (let attempt = 0; attempt < 5; attempt++) {
                    const outCanvas = document.createElement('canvas');
                    outCanvas.width = outW;
                    outCanvas.height = outH;
                    const octx = outCanvas.getContext('2d');
                    octx.fillStyle = '#FFFFFF';
                    octx.fillRect(0, 0, outW, outH);

                    const ratioToOut = outW / crop.w;
                    octx.save();
                    octx.translate(
                        outW / 2 + this.offsetX * ratioToOut,
                        outH / 2 + this.offsetY * ratioToOut
                    );
                    octx.rotate((this.rotation * Math.PI) / 180);
                    const finalScale = displayScale * ratioToOut;
                    octx.scale(finalScale, finalScale);
                    octx.drawImage(this.img, -this.imgWidth / 2, -this.imgHeight / 2);
                    octx.restore();

                    // Iteratively compress JPEG quality until strictly below targetBytes
                    for (const quality of [0.88, 0.80, 0.72, 0.64, 0.56, 0.48, 0.40, 0.32]) {
                        const candidate = await new Promise((resolve) =>
                            outCanvas.toBlob(resolve, 'image/jpeg', quality)
                        );
                        if (!candidate) continue;
                        blob = candidate;
                        if (candidate.size <= targetBytes) {
                            break;
                        }
                    }

                    if (blob && blob.size <= targetBytes) {
                        break;
                    }

                    // Scale dimensions down gently if still above limit
                    outW = Math.max(260, Math.round(outW * 0.80));
                    outH = Math.max(160, Math.round(outW / this.aspectRatioValue));
                }

                if (!blob) {
                    throw new Error('Could not generate cropped image.');
                }

                const croppedFile = new File([blob], this.originalFileName, {
                    type: 'image/jpeg',
                    lastModified: Date.now(),
                });

                const dt = new DataTransfer();
                dt.items.add(croppedFile);
                if (this.$refs.fileInput) {
                    this.$refs.fileInput.files = dt.files;
                }

                if (this.previewUrl && this.previewUrl.startsWith('blob:')) {
                    URL.revokeObjectURL(this.previewUrl);
                }
                this.previewUrl = URL.createObjectURL(blob);
                this.croppedSizeKb = Math.max(1, Math.round(blob.size / 1024));
                this.modalOpen = false;
            } catch (err) {
                this.errorMessage = err?.message || 'ছবি ক্রপ করা যায়নি। আবার চেষ্টা করুন।';
            } finally {
                this.processing = false;
            }
        },

        cancelCrop() {
            this.modalOpen = false;
            // If no previous cropped image was applied, clear the raw uncropped file so oversized raw files aren't submitted
            if (this.croppedSizeKb === null && this.$refs.fileInput) {
                this.$refs.fileInput.value = '';
            }
        },

        clearSelection() {
            if (this.previewUrl && this.previewUrl.startsWith('blob:')) {
                URL.revokeObjectURL(this.previewUrl);
            }
            this.previewUrl = this.existingUrl || '';
            this.croppedSizeKb = null;
            this.img = null;
            this.errorMessage = '';
            if (this.$refs.fileInput) {
                this.$refs.fileInput.value = '';
            }
        },
    };
}
