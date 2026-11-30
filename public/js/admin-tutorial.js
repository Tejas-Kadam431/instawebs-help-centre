const form = document.getElementById('tutorial-form');
if (form) {
    const input = document.getElementById('youtube_url');
    const title = document.getElementById('video-title');
    const preview = document.getElementById('thumbnail-preview');
    const status = document.getElementById('metadata-status');
    const fetchButton = document.getElementById('fetch-metadata');
    let timer;
    let activeRequest;

    async function fetchMetadata() {
        clearTimeout(timer);
        activeRequest?.abort();
        const url = input.value.trim();
        if (!url) {
            title.value = '';
            preview.hidden = true;
            status.textContent = 'Paste a YouTube video URL to retrieve details.';
            return;
        }

        const request = new AbortController();
        activeRequest = request;
        status.textContent = 'Retrieving video details…';
        status.className = 'small text-secondary mt-2';
        title.value = '';
        preview.hidden = true;
        fetchButton.disabled = true;
        try {
            const response = await fetch(form.dataset.metadataUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
                body: JSON.stringify({ youtube_url: url }),
                signal: request.signal,
            });
            const body = await response.json();
            if (!response.ok) throw new Error(body.message || 'Unable to retrieve video details.');
            if (input.value.trim() !== url) return;
            title.value = body.data.title;
            preview.src = body.data.thumbnail_url;
            preview.hidden = false;
            status.textContent = 'Video found. Complete the fields below and save.';
            status.className = 'small text-success mt-2';
        } catch (error) {
            if (error.name === 'AbortError') return;
            status.textContent = error instanceof SyntaxError
                ? 'Your session may have expired. Refresh the page and try again.'
                : error.message || 'Unable to reach the server. Try again.';
            status.className = 'small text-danger mt-2';
        } finally {
            if (activeRequest === request) fetchButton.disabled = false;
        }
    }

    input.addEventListener('input', () => {
        activeRequest?.abort();
        clearTimeout(timer);
        timer = setTimeout(fetchMetadata, 600);
    });
    input.addEventListener('change', fetchMetadata);
    fetchButton.addEventListener('click', fetchMetadata);
}
