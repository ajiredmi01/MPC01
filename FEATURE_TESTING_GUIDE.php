#!/usr/bin/env php
<?php
/**
 * MARKDOWN LINK DETECTOR - FEATURE TESTING GUIDE
 * ===============================================
 * 
 * HOW TO TEST THE FEATURE:
 * 
 * 1. OPEN ARTICLE CREATION MODAL
 *    - Click "Tambah Artikel" button
 *    - Or click any "Buat Artikel" button in the UI
 * 
 * 2. TYPE IN MARKDOWN EDITOR
 *    In the textarea with id="addContent" or id="editContent", type:
 *    
 *    Example 1: [[Modelica]]
 *    - This will search for article titled "Modelica"
 *    
 *    Example 2: [[Python]]
 *    - This will search for article titled "Python"
 * 
 * 3. POSITION CURSOR BEHAVIOR
 * 
 *    WHEN CURSOR IS INSIDE [[...]]:
 *    - Left panel shows the markdown editor (textarea)
 *    - Right panel (markdown preview) HIDES
 *    - Link preview panel SHOWS with search results
 *    - Shows matching articles with:
 *      * Article title
 *      * Published/Draft status
 *      * Content preview
 *      * "Gunakan" (Use) button
 * 
 *    WHEN CURSOR IS OUTSIDE [[...]]:
 *    - Left panel shows the markdown editor (textarea)
 *    - Right panel (markdown preview) SHOWS
 *    - Link preview panel HIDES
 * 
 * 4. SEARCH RESULTS DISPLAY
 *    
 *    Case A: Article found
 *    ├── Title with badge (Dipublikasi/Draft)
 *    ├── Content preview (80 chars)
 *    ├── "Gunakan" button
 *    └── Allows quick selection
 *    
 *    Case B: Article not found
 *    ├── "Artikel 'XYZ' tidak ditemukan"
 *    ├── "Buat Artikel Baru" button
 *    ├── "Cari di Grok" link
 *    └── Allows creating new article
 * 
 * 5. SELECT AN ARTICLE
 *    - Click the "Gunakan" button on any result
 *    - Link is auto-inserted with format: [[*Title::ID]]
 *    - Example: [[*Modelica::2142]]
 *    - Cursor position is preserved
 *    - Preview updates immediately
 * 
 * 6. CREATE NEW ARTICLE
 *    - Click "Buat Artikel Baru" if article not found
 *    - Article title field is auto-filled
 *    - Switch to article creation form
 *    - Complete and save article
 *    - Return to editor
 * 
 * 7. EXTERNAL SEARCH
 *    - Click "Cari di Grok" to search external AI
 *    - Opens new tab with Grok search
 *    - Can gather information before creating article
 * 
 * ===================================================
 * 
 * EXAMPLE WORKFLOW:
 * 
 * 1. User opens "Tambah Artikel" modal
 * 2. Fills title: "Kolaborasi Real-time"
 * 3. In textarea, types:
 *    "Sistem kolaborasi dokumen seperti [[Google Docs]]..."
 * 
 * 4. Moves cursor to [[Google Docs]]
 * 5. Link preview shows:
 *    - Search results for "Google Docs"
 *    - Finds matching article or shows not found
 * 
 * 6. If found: Clicks "Gunakan" → converts to [[*Google Docs::123]]
 * 7. If not found: Clicks "Buat Artikel Baru" → creates article
 * 
 * 8. Continues editing with markdown preview when outside [[...]]
 * 9. Saves article when complete
 * 
 * ===================================================
 * 
 * INTERACTIVE FEATURES:
 * 
 * ✓ Real-time: Updates as cursor moves
 * ✓ Non-blocking: Doesn't freeze the editor
 * ✓ Dismissible: Link preview hides when cursor leaves
 * ✓ Searchable: Multiple articles shown
 * ✓ Helpful: Create/search options for missing articles
 * ✓ Safe: HTML-escaped to prevent XSS
 * ✓ Fast: 5-second API timeout
 * ✓ Responsive: Works on mobile (scrollable preview)
 * 
 * ===================================================
 * 
 * KEYBOARD SHORTCUTS:
 * 
 * Standard textarea shortcuts work:
 * - Click to move cursor
 * - Arrow keys to navigate
 * - Ctrl+A to select all
 * - Ctrl+Z to undo
 * - Tab to indent (if not overridden)
 * 
 * Link detection triggers on:
 * - Click
 * - Key press (any)
 * - Input event (paste, delete, etc.)
 * 
 * ===================================================
 * 
 * TROUBLESHOOTING:
 * 
 * Issue: Link preview not showing when inside [[...]]
 * → Check browser console for JS errors
 * → Verify API_TOKEN is set
 * → Check network tab for API responses
 * 
 * Issue: Search results show "Error"
 * → Check API endpoint is accessible
 * → Verify token is valid
 * → Check network timeout (5 seconds)
 * 
 * Issue: Selected link not inserted
 * → Verify cursor was in [[...]] when selected
 * → Check textarea value isn't read-only
 * → Try clicking "Gunakan" button again
 * 
 * ===================================================
 */
?>
