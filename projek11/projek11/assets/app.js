const fileInput = document.querySelector('#media');
const fileLabel = document.querySelector('#file-label');

if (fileInput && fileLabel) {
    fileInput.addEventListener('change', () => {
        fileLabel.textContent = fileInput.files?.[0]?.name || 'Klik untuk pilih berkas';
    });
}

const searchInput = document.querySelector('#media-search');
const mediaCards = [...document.querySelectorAll('.media-card')];
const emptySearch = document.querySelector('#empty-search');

if (searchInput && mediaCards.length) {
    searchInput.addEventListener('input', () => {
        const query = searchInput.value.trim().toLocaleLowerCase('id');
        let visibleCount = 0;

        mediaCards.forEach((card) => {
            const matches = card.dataset.search.includes(query);
            card.hidden = !matches;
            visibleCount += Number(matches);
        });

        if (emptySearch) emptySearch.hidden = visibleCount !== 0;
    });
}
