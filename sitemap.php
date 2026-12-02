<?php
/**
 * Dynamic Sitemap Generator
 * Generates XML sitemap for search engines
 */

header('Content-Type: application/xml; charset=utf-8');

// Database connection
require_once 'config/config.php';
$database = new Database();
$conn = $database->getConnection();

// Get base URL
$baseUrl = "https://mr-ahmed-shaban.com";

echo '<?xml version="1.0" encoding="UTF-8"?>';
?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"
        xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"
        xsi:schemaLocation="http://www.sitemaps.org/schemas/sitemap/0.9
        http://www.sitemaps.org/schemas/sitemap/0.9/sitemap.xsd">

    <!-- Homepage -->
    <url>
        <loc><?php echo $baseUrl; ?>/</loc>
        <lastmod><?php echo date('Y-m-d'); ?></lastmod>
        <changefreq>weekly</changefreq>
        <priority>1.0</priority>
    </url>

    <!-- Courses page -->
    <url>
        <loc><?php echo $baseUrl; ?>/courses.php</loc>
        <lastmod><?php echo date('Y-m-d'); ?></lastmod>
        <changefreq>weekly</changefreq>
        <priority>0.9</priority>
    </url>

    <!-- Login page -->
    <url>
        <loc><?php echo $baseUrl; ?>/login.php</loc>
        <lastmod><?php echo date('Y-m-d'); ?></lastmod>
        <changefreq>monthly</changefreq>
        <priority>0.7</priority>
    </url>

    <!-- Register page -->
    <url>
        <loc><?php echo $baseUrl; ?>/register.php</loc>
        <lastmod><?php echo date('Y-m-d'); ?></lastmod>
        <changefreq>monthly</changefreq>
        <priority>0.7</priority>
    </url>

    <?php
    // Get all active courses
    try {
        $coursesSql = "SELECT id, title, updated_at FROM courses WHERE is_active = 1 ORDER BY updated_at DESC";
        $coursesStmt = $conn->prepare($coursesSql);
        $coursesStmt->execute();
        $courses = $coursesStmt->fetchAll();

        foreach ($courses as $course) {
            $lastmod = $course['updated_at'] ? date('Y-m-d', strtotime($course['updated_at'])) : date('Y-m-d');
            ?>
            <!-- Course: <?php echo htmlspecialchars($course['title']); ?> -->
            <url>
                <loc><?php echo $baseUrl; ?>/course.php?id=<?php echo $course['id']; ?></loc>
                <lastmod><?php echo $lastmod; ?></lastmod>
                <changefreq>weekly</changefreq>
                <priority>0.8</priority>
            </url>
            <?php
        }
    } catch (Exception $e) {
        // Log error but don't break sitemap generation
        error_log("Sitemap generation error: " . $e->getMessage());
    }
    ?>

</urlset>
