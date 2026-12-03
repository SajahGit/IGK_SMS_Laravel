<input type="hidden" name="chunk_upload_id" id="chunkUploadId">
<input type="hidden" name="chunk_total" id="chunkTotal">
<input type="hidden" name="chunk_original_name" id="chunkOriginalName">
<input type="hidden" name="chunk_mime_type" id="chunkMimeType">

<div id="chunkUploadProgressWrap" class="col-12 d-none">
    <div class="p-3 rounded border bg-body-tertiary">
        <div class="d-flex justify-content-between small mb-1">
            <span id="chunkUploadStatusText">Preparing chunked upload...</span>
            <span id="chunkUploadPercentText">0%</span>
        </div>
        <div class="progress" style="height: 10px;">
            <div class="progress-bar progress-bar-striped progress-bar-animated" id="chunkUploadBar" role="progressbar" style="width: 0%;"></div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('{{ $formId }}');
    const fileInput = document.getElementById('materialFileInput');
    const typeSelect = document.getElementById('materialTypeSelect');
    const fixedType = '{{ $fixedType ?? '' }}';
    const progressWrap = document.getElementById('chunkUploadProgressWrap');
    const statusText = document.getElementById('chunkUploadStatusText');
    const percentText = document.getElementById('chunkUploadPercentText');
    const bar = document.getElementById('chunkUploadBar');

    if (!form || !fileInput) return;

    const CHUNK_SIZE = 5 * 1024 * 1024; // 5 MB chunks (safe under PHP post_max_size / reverse proxies)
    let isSubmitting = false;

    const generateId = () => (crypto?.randomUUID ? crypto.randomUUID() : 'up-' + Date.now() + '-' + Math.random().toString(16).slice(2));

    const uploadSingleChunk = async (url, fd, retries = 3) => {
        for (let attempt = 1; attempt <= retries; attempt++) {
            const resp = await fetch(url, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' },
                body: fd
            });
            if (resp.ok) return resp.json();
            if (attempt === retries) {
                const err = await resp.json().catch(() => ({}));
                throw new Error(err.message || 'Chunk upload failed (HTTP ' + resp.status + ')');
            }
            await new Promise(r => setTimeout(r, 800 * attempt));
        }
    };

    form.addEventListener('submit', async (e) => {
        if (isSubmitting) return;
        const file = fileInput.files?.[0];
        if (!file || file.size <= CHUNK_SIZE) {
            return; // Small files (< 5 MB) submit directly
        }

        e.preventDefault();
        const materialType = fixedType || typeSelect?.value || 'video';
        const uploadId = generateId();
        const totalChunks = Math.ceil(file.size / CHUNK_SIZE);
        const submitBtns = form.querySelectorAll('button[type="submit"]');
        submitBtns.forEach(b => b.disabled = true);
        progressWrap.classList.remove('d-none');

        try {
            for (let i = 0; i < totalChunks; i++) {
                const start = i * CHUNK_SIZE;
                const end = Math.min(file.size, start + CHUNK_SIZE);
                const slice = file.slice(start, end);

                const fd = new FormData();
                fd.append('upload_id', uploadId);
                fd.append('chunk_index', String(i));
                fd.append('total_chunks', String(totalChunks));
                fd.append('material_type', materialType);
                fd.append('chunk', slice, file.name);

                statusText.textContent = `Uploading chunk ${i + 1} of ${totalChunks} (${(end / (1024 * 1024)).toFixed(1)} / ${(file.size / (1024 * 1024)).toFixed(1)} MB)...`;
                await uploadSingleChunk("{{ route('learning-materials.chunks.upload') }}", fd);

                const pct = Math.round(((i + 1) / totalChunks) * 100);
                bar.style.width = pct + '%';
                percentText.textContent = pct + '%';
            }

            document.getElementById('chunkUploadId').value = uploadId;
            document.getElementById('chunkTotal').value = String(totalChunks);
            document.getElementById('chunkOriginalName').value = file.name;
            document.getElementById('chunkMimeType').value = file.type || '';
            fileInput.removeAttribute('required');
            fileInput.value = '';
            statusText.textContent = 'Finalizing and saving material...';

            isSubmitting = true;
            form.submit();
        } catch (err) {
            statusText.textContent = err.message || 'Upload failed. Please try again.';
            bar.classList.add('bg-danger');
            submitBtns.forEach(b => b.disabled = false);
        }
    });
});
</script>
