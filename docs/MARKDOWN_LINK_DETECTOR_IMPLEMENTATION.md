/**
 * MARKDOWN LINK DETECTOR FEATURE IMPLEMENTATION
 * =============================================
 * 
 * FEATURE DESCRIPTION:
 * When the user's cursor is positioned inside [[...]] markdown links in the textarea,
 * the preview panel switches to show search results for that link, allowing quick
 * article lookup and insertion.
 * 
 * BEHAVIOR:
 * 1. Cursor INSIDE [[...]]: 
 *    - Hide regular markdown preview (#editContent-preview)
 *    - Show link preview (#editContent-preview-link)
 *    - Display search results for text inside [[...]]
 *    - Allow user to select/create matching article
 * 
 * 2. Cursor OUTSIDE [[...]]:
 *    - Show regular markdown preview
 *    - Hide link preview
 * 
 * FILES MODIFIED:
 * 
 * 1. public/assets/js/markdown-link-detector.js (NEW)
 *    - Main feature implementation
 *    - Detects cursor position in [[...]] patterns
 *    - Loads and displays article search results
 *    - Handles article selection and link replacement
 * 
 * 2. public/assets/css/articles.css
 *    - Added .hidden-initial class styling
 *    - Added .link-search-results styling
 *    - Added .use-article-btn button styling
 * 
 * 3. app/views/articles.php
 *    - Added script include for markdown-link-detector.js
 * 
 * 4. app/views/articles-origin.php
 *    - Added script include for markdown-link-detector.js
 * 
 * HTML STRUCTURE EXPECTED:
 * <textarea id="editContent"></textarea>
 * <div id="editContent-preview"><!-- Regular markdown preview --></div>
 * <div id="editContent-preview-link" class="hidden-initial"><!-- Link search results --></div>
 * 
 * Also works with:
 * <textarea id="addContent"></textarea>
 * <div id="addContent-preview"></div>
 * <div id="addContent-preview-link" class="hidden-initial"></div>
 * 
 * FEATURES:
 * 
 * ✓ Real-time cursor position detection
 * ✓ Regex-based [[...]] pattern matching
 * ✓ Search API integration for article lookup
 * ✓ Display search results with publish status
 * ✓ Preview snippets (first 80 chars of content)
 * ✓ "Create Article" button for not-found terms
 * ✓ Links to external search (Grok)
 * ✓ Auto-insert selected article with ID and title
 * ✓ Cursor position preservation
 * ✓ HTML escaping for safety
 * ✓ Smooth transitions and hover effects
 * 
 * TECHNICAL DETAILS:
 * 
 * Pattern Matching:
 *   - Uses regex: /\[\[([^\[\]]+)\]\]/g
 *   - Captures content between [[ and ]]
 *   - Supports nested content like [[*Modelica]] or [[*Title::123]]
 * 
 * Search:
 *   - Calls API: articles.php?action=getAll&search=...
 *   - Cleans search term (removes * prefix)
 *   - Limits results to 10 items
 * 
 * Event Handling:
 *   - click.linkdetector: Update preview on click
 *   - keyup.linkdetector: Update preview on keyup
 *   - input.linkdetector: Update preview on input
 * 
 * Result Format:
 *   Selected: [[*Title::ArticleID]]
 *   Example: [[*Modelica::2142]]
 * 
 * USAGE IN MODALS:
 * 
 * Create Modal (#createModal):
 *   - Textarea: #addContent
 *   - Preview: #addContent-preview
 *   - Link Preview: #addContent-preview-link
 * 
 * Edit Modal (#editModal):
 *   - Textarea: #editContent
 *   - Preview: #editContent-preview
 *   - Link Preview: #editContent-preview-link
 * 
 * PERFORMANCE NOTES:
 * - Debounced via DOM event handling
 * - 5-second API timeout
 * - Cleanup on modal hide to prevent memory leaks
 * - Re-attach listeners on modal show
 * 
 * FUTURE ENHANCEMENTS:
 * - Add debounce for rapid cursor movements
 * - Cache search results
 * - Support for hashtag search in [[#...]]
 * - Support for user mentions in [[@...]]
 */
