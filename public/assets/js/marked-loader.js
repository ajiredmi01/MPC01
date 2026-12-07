// public/assets/js/marked-loader.js
(function () {
    if (typeof marked !== 'undefined') {
        window.markedReady = true;
        init();
        $(document).trigger('markedReady');
        return;
    }

    const script = document.createElement('script');
    script.src = 'https://cdn.jsdelivr.net/npm/marked/marked.min.js';
    script.onload = () => {
        window.markedReady = true;
        init();
        $(document).trigger('markedReady');
    };
    document.head.appendChild(script);

    function init() {
        class SmartLinkRenderer extends marked.Renderer {
            paragraph(text) {
                return text.replace(/\[\[([^\]]+)\]\]/g, (match, content) => {
                    // Pattern: [[Title::token-xxxxx]] or [[Title]]
                    const parts = content.split('::');
                    let label = parts[0].trim();
                    let token = parts[1]?.trim();
                    let type = 'title';
                    
                    if (label.startsWith('#')) {
                        type = 'hashtag';
                        label = label.slice(1);
                    } else if (token) {
                        type = 'token';  // Indicates this is a token reference
                    }
                    
                    return `<a href="#" class="smart-link" data-type="${type}" data-label="${label}" data-token="${token || ''}">${label}</a>`;
                });
            }
        }

        marked.use({ renderer: new SmartLinkRenderer() });
        window.parseMarkdown = (md) => marked.parse(md, { breaks: true, gfm: true });
        console.log('SmartLink aktif!');
    }
})();