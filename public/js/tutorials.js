document.addEventListener('click', (event) => {
    const button = event.target.closest('.video-trigger');
    if (!button) return;

    const iframe = document.createElement('iframe');
    iframe.src = button.dataset.embedUrl + '?autoplay=1';
    iframe.title = button.dataset.videoTitle;
    iframe.allow = 'autoplay; encrypted-media; picture-in-picture; fullscreen';
    iframe.allowFullscreen = true;
    iframe.referrerPolicy = 'strict-origin-when-cross-origin';
    button.replaceWith(iframe);
    iframe.focus();
});
