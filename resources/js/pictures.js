// Prepares pictures in the browser before they are uploaded.

export async function openPicture(file) {
    try {
        return await createImageBitmap(file, { imageOrientation: 'from-image' });
    } catch {
        throw new Error(`“${file.name}” can’t be opened as a picture. Use a JPG, PNG or WebP file.`);
    }
}

// Always redrawn as a JPEG: gets it under the limit, and drops hidden data such as where the photo was taken.
// `decorate(ctx, width, height)` can draw on top, e.g. a watermark.
export async function toJpeg(bitmap, { maxSide, maxBytes, decorate, name = 'The picture' }) {
    let scale = Math.min(1, maxSide / Math.max(bitmap.width, bitmap.height));
    for (let step = 0; step < 12; step++, scale *= 0.8) {
        const canvas = document.createElement('canvas');
        canvas.width = Math.max(1, Math.round(bitmap.width * scale));
        canvas.height = Math.max(1, Math.round(bitmap.height * scale));
        const ctx = canvas.getContext('2d');
        ctx.fillStyle = '#fff';
        ctx.fillRect(0, 0, canvas.width, canvas.height);
        ctx.imageSmoothingQuality = 'high';
        ctx.drawImage(bitmap, 0, 0, canvas.width, canvas.height);
        decorate?.(ctx, canvas.width, canvas.height);

        for (const quality of [0.86, 0.76, 0.66]) {
            const blob = await new Promise((done) => canvas.toBlob(done, 'image/jpeg', quality));
            if (blob && blob.size <= maxBytes) return blob;
        }
    }
    throw new Error(`“${name}” couldn’t be made smaller than ${Math.round(maxBytes / 1000)} KB.`);
}
