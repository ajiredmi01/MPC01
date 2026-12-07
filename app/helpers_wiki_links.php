<?php
// app/helpers_wiki_links.php
// Helper functions for wiki link conversion

/**
 * Convert all [[*Title]] references to [[Title::token]] in all articles
 * Auto-update wiki links after article is created
 * 
 * @param PDO $pdo - Database connection
 * @param string $title - Title of newly created article
 * @param string $token - Token of newly created article
 * @return int - Number of articles updated
 */
function convertTitleReferencesToToken($pdo, $title, $token) {
	// Escape special regex characters in title
	$escapedTitle = preg_quote($title, '/');
	
	// Find all articles that contain [[*Title]]
	$stmt = $pdo->prepare("
		SELECT id, title, content 
		FROM articles 
		WHERE content LIKE ?
	");
	$stmt->execute(['%[[*' . $title . ']]%']);
	$articles = $stmt->fetchAll(PDO::FETCH_ASSOC);
	
	$updateCount = 0;
	
	foreach ($articles as $article) {
		$originalContent = $article['content'];
		
		// Replace [[*Title]] with [[Title::token]]
		// Gunakan preg_replace dengan case-sensitive exact match
		$pattern = '/\[\[\*' . $escapedTitle . '\]\]/';
		$replacement = '[[' . $title . '::' . $token . ']]';
		$newContent = preg_replace($pattern, $replacement, $originalContent);
		
		// Only update if content changed
		if ($newContent !== $originalContent) {
			$updateStmt = $pdo->prepare("
				UPDATE articles 
				SET content = ?, 
					date_update = CURRENT_TIMESTAMP,
					byte_size = ?
				WHERE id = ?
			");
			
			$newByteSize = calculateByteSize($newContent);
			$updateStmt->execute([$newContent, $newByteSize, $article['id']]);
			$updateCount++;
		}
	}
	
	return $updateCount;
}
