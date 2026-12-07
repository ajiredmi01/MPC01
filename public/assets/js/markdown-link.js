// public/assets/js/markdown-link.js
// HAPUS SEMUA KODE LAMA, GANTI DENGAN INI:

// HANYA FUNGSI BANTU — RENDERER SUDAH DI marked-loader.js
function openArticleDetail(id) {
    $.get(`${window.API_URL_ARTICLES}articles.php?token=${window.API_TOKEN}&action=detail&id=${id}`, data => {
        if (data.error) return showToast('Artikel tidak ditemukan : '+id,'info');
        $('#detailTitle').text(data.title);
		$('#detailContent').html(
		    window.parseMarkdown ? window.parseMarkdown(data.content || '-') : data.content || '-'
		);
        $('#detailHashtags').text(data.hashtags || '-');
        $('#detailDateAdd').text(data.date_add);
        $('#detailDateUpdate').text(data.date_update);
        $('#detailModal').modal('show');
    });
}

function searchByTitle(title, $link) {
    $.get(`${window.API_URL_ARTICLES}articles.php?token=${window.API_TOKEN}&action=getAll&limit=1&search=${encodeURIComponent(title)}`)
        .done(res => {
            if (res.data?.length > 0) {
                openArticleDetail(res.data[0].id);
            } else {
                showCreateTooltip(title, $link);
            }
        });
}

function showCreateTooltip(title, $link) {
    const $tooltip = $(`
        <div class="smart-tooltip shadow-lg border rounded p-3 bg-white" style="position:absolute; z-index:2000; width:220px; font-size:0.9rem;">
            <div class="fw-bold mb-2">Artikel "${title}" tidak ditemukan</div>
            <button class="btn btn-sm btn-primary w-100 mb-1 create-btn">Buat Artikel</button>
            <button class="btn btn-sm btn-info w-100 mb-1 grok-btn">Cari di Grok</button>
            <button class="btn btn-sm btn-secondary w-100 mb-1 chatgpt-btn">Cari di ChatGPT</button>
            <button class="btn btn-sm btn-outline-danger w-100 close-btn">Close</button>
        </div>
    `);
    const pos = $link.offset();
    $tooltip.css({ top: pos.top + $link.outerHeight() + 5, left: pos.left });
    $('body').append($tooltip);

    $tooltip.find('.create-btn').on('click', () => { $('#addTitle').val(title); $('#createModal').modal('show'); $tooltip.remove(); });
    $tooltip.find('.grok-btn').on('click', () => { window.open(`https://grok.x.ai/?q=${encodeURIComponent(title)}`, '_blank'); $tooltip.remove(); });
    $tooltip.find('.chatgpt-btn').on('click', () => { window.open(`https://chat.openai.com/?q=${encodeURIComponent(title)}`, '_blank'); $tooltip.remove(); });
    $tooltip.find('.close-btn').on('click', () => $tooltip.remove());

    $(document).one('click', e => {
        if (!$(e.target).closest('.smart-tooltip, .smart-link').length) $tooltip.remove();
    });
}

// EVENT KLIK SMART LINK — TUNGGU markedReady
$(document).on('markedReady', () => {
    $(document).off('click.smartlink').on('click.smartlink', '.smart-link', function (e) {
        e.preventDefault();
        const $link = $(this);
        const type = $link.data('type');
        const label = $link.data('label');
        const id = $link.data('id');

        if (type === 'id' && id) {
            openArticleDetail(id);
        } else if (type === 'hashtag') {
            $('#hashtagFilter').val(label).trigger('input');
        } else {
            searchByTitle(label, $link);
        }
    });
});