<?php
/**
 * app/helpers_related_articles.php
 * Helper functions untuk mengelola artikel terkait/berelasi
 */

/**
 * Extract linked articles dari content
 * Mencari dua format:
 * 1. [[Title::token1234-5678]] - Link by token
 * 2. [[*Title]] - Link by exact title
 */
function extractLinkedArticles($content) {
    $linked = [];
    
    if (!$content) {
        return $linked;
    }
    
    // Pattern 1: [[Title::token]]
    // Matches: [[Any Title::token1234-5678]]
    $pattern1 = '/\[\[([^\]]*?)::([^\]]*?)\]\]/';
    if (preg_match_all($pattern1, $content, $matches)) {
        for ($i = 0; $i < count($matches[0]); $i++) {
            $token = $matches[2][$i];
            $linked['token'][] = [
                'token' => $token,
                'title' => $matches[1][$i]
            ];
        }
    }
    
    // Pattern 2: [[*Title]]
    // Matches: [[*Exact Article Title]]
    $pattern2 = '/\[\[\*([^\]]*?)\]\]/';
    if (preg_match_all($pattern2, $content, $matches)) {
        for ($i = 0; $i < count($matches[0]); $i++) {
            $title = $matches[1][$i];
            $linked['title'][] = [
                'title' => trim($title)
            ];
        }
    }
    
    return $linked;
}

/**
 * Resolve linked articles ke array of IDs
 * @param PDO $pdo Database connection
 * @param array $linked Extracted linked articles dari extractLinkedArticles()
 * @return array Array of IDs (unique, sorted)
 */
function resolveLinkedArticleIds($pdo, $linked) {
    $ids = [];
    
    // Resolve token-based links
    if (isset($linked['token']) && is_array($linked['token'])) {
        foreach ($linked['token'] as $link) {
            try {
                $stmt = $pdo->prepare("
                    SELECT id FROM articles 
                    WHERE token = ? AND is_publish = 1
                    LIMIT 1
                ");
                $stmt->execute([$link['token']]);
                $result = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($result) {
                    $ids[] = (int)$result['id'];
                }
            } catch (Exception $e) {
                // Skip if query fails
            }
        }
    }
    
    // Resolve title-based links
    if (isset($linked['title']) && is_array($linked['title'])) {
        foreach ($linked['title'] as $link) {
            try {
                $stmt = $pdo->prepare("
                    SELECT id FROM articles 
                    WHERE LOWER(TRIM(title)) = LOWER(TRIM(?)) AND is_publish = 1
                    LIMIT 1
                ");
                $stmt->execute([$link['title']]);
                $result = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($result) {
                    $ids[] = (int)$result['id'];
                }
            } catch (Exception $e) {
                // Skip if query fails
            }
        }
    }
    
    // Remove duplicates and sort
    $ids = array_unique($ids);
    sort($ids);
    
    return $ids;
}

/**
 * Update kolom related untuk satu artikel
 * @param PDO $pdo Database connection
 * @param int $articleId Article ID
 * @param string $content Article content untuk di-scan
 * @return bool Success/failure
 */
function updateRelatedArticles($pdo, $articleId, $content) {
    try {
        // Extract linked articles
        $linked = extractLinkedArticles($content);
        
        // Resolve ke IDs
        $relatedIds = resolveLinkedArticleIds($pdo, $linked);
        
        // Format: comma-separated
        $relatedStr = !empty($relatedIds) ? implode(',', $relatedIds) : null;
        
        // Update database
        $stmt = $pdo->prepare("
            UPDATE articles 
            SET related = ?
            WHERE id = ?
        ");
        
        return $stmt->execute([$relatedStr, $articleId]);
        
    } catch (Exception $e) {
        error_log("Error updating related articles for ID $articleId: " . $e->getMessage());
        return false;
    }
}

/**
 * Get related articles untuk ditampilkan di publik
 * @param PDO $pdo Database connection
 * @param int|string $relatedStr Comma-separated article IDs (dari kolom related)
 * @param int $limit Berapa artikel max disampilkan
 * @return array Array of related articles
 */
function getRelatedArticles($pdo, $relatedStr, $limit = 5) {
    $articles = [];
    
    if (!$relatedStr) {
        return $articles;
    }
    
    // Parse IDs
    $ids = array_filter(array_map('intval', explode(',', $relatedStr)));
    
    if (empty($ids)) {
        return $articles;
    }
    
    // Limit array
    $ids = array_slice($ids, 0, $limit);
    
    try {
        // Build IN clause
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        
        $stmt = $pdo->prepare("
            SELECT 
                id,
                title,
                slug,
                token,
                date_add,
                views
            FROM articles 
            WHERE id IN ($placeholders) 
            AND is_publish = 1
            ORDER BY FIND_IN_SET(id, ?)
            LIMIT ?
        ");
        
        // Execute with IDs, order string, and limit
        $params = array_merge($ids, [implode(',', $ids), $limit]);
        $stmt->execute($params);
        
        $articles = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
    } catch (Exception $e) {
        error_log("Error fetching related articles: " . $e->getMessage());
    }
    
    return $articles;
}

/**
 * Batch update related articles untuk semua artikel
 * (Untuk dijalankan sekali setelah add kolom)
 * @param PDO $pdo Database connection
 * @param int $limit Limit rows per execution
 * @return array Summary: ['success' => count, 'failed' => count, 'processed' => count]
 */
function batchUpdateAllRelatedArticles($pdo, $limit = 100) {
    $summary = [
        'success' => 0,
        'failed' => 0,
        'processed' => 0
    ];
    
    try {
        // Get all articles dengan content
        $stmt = $pdo->query("
            SELECT id, content 
            FROM articles 
            WHERE content IS NOT NULL 
            AND content != ''
            ORDER BY id
            LIMIT $limit
        ");
        
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $summary['processed']++;
            
            if (updateRelatedArticles($pdo, $row['id'], $row['content'])) {
                $summary['success']++;
            } else {
                $summary['failed']++;
            }
        }
        
    } catch (Exception $e) {
        error_log("Error in batch update: " . $e->getMessage());
    }
    
    return $summary;
}

/**
 * Get related articles count
 * Untuk statistik
 */
function getRelatedArticlesCount($pdo) {
    try {
        $stmt = $pdo->query("
            SELECT 
                COUNT(CASE WHEN related IS NOT NULL AND related != '' THEN 1 END) as with_related,
                COUNT(*) as total
            FROM articles 
            WHERE is_publish = 1
        ");
        
        return $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        return ['with_related' => 0, 'total' => 0];
    }
}
