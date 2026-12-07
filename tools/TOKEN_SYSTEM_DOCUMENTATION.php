<?php
/**
 * COMPLETE TOKEN SYSTEM OVERVIEW
 * ==============================
 * 
 * Purpose: Use tokens as internal article references in wiki links
 * Format: [[Display Text::token-xxxxx]]
 * 
 * Flow:
 * 1. EDITOR (Admin Dashboard)
 *    - Input: [[Nginx::ngieeaeiou-efad4]]
 *    - Parser: marked-loader.js splits by '::' and creates smart-link
 *    - data-token attribute = ngieeaeiou-efad4 (for lookup)
 * 
 * 2. DATABASE (Saved with token)
 *    - Stored as: [[Nginx::ngieeaeiou-efad4]]
 *    - Token NEVER stripped
 *    - Token column also stores value for quick lookup
 * 
 * 3. PUBLIC VIEW (Rendered without token)
 *    - PublicArticleController::renderWikiLinks()
 *    - Pattern match: /\[\[([^\]:]+)::([a-z0-9-]+)\]\]/
 *    - Lookup by token → get slug
 *    - Output: [Nginx](/artikel/nginx)
 *    - Token NOT visible to public
 * 
 * FILES MODIFIED:
 * ===============
 * 
 * 1. public/assets/js/marked-loader.js
 *    - Changed split from ':' to '::'
 *    - Changed data-id to data-token
 *    - Type = 'token' when token present
 * 
 * 2. app/controllers/PublicArticleController.php
 *    - Updated pattern to match token (alphanumeric + dash)
 *    - Lookup article by token column instead of ID
 *    - Strip token from display (only show text + link)
 * 
 * 3. public/api/articles.php
 *    - NO CHANGES (doesn't strip tokens)
 *    - Content saved as-is with [[Title::token]]
 * 
 * 4. app/helpers_wiki_links.php
 *    - NO CHANGES (already converts [[*Title]] to [[Title::token]])
 * 
 * SECURITY:
 * =========
 * ✓ Tokens are NOT exposed to public
 * ✓ Tokens are NOT in URL parameters
 * ✓ Tokens only accessible via article lookup by slug
 * ✓ Admin can reference articles safely without exposing numeric IDs
 * 
 * BENEFITS:
 * =========
 * ✓ Editor knows exactly which article is referenced (via token)
 * ✓ Can rename article title without breaking wiki links
 * ✓ Public sees clean links without technical details
 * ✓ Database keeps full reference info for admin tools
 */

// No executable code - documentation only
?>
