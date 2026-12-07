<?php
// app/views/dashboard.php
require_once APP_PATH . '/config/config.php';
?>
<!DOCTYPE html>
        <html lang="en" 
            data-api-baseurl        ="<?= BASE_URL ?>" 
            data-api-url            ="<?= API_URL ?>" 
            data-apiarticles-url    ="<?= APIARTICLES_URL ?>" 
            data-api-token          ="<?= API_TOKEN ?>"
            data-is-off             ="<?= IS_OFF ?>"
            data-current-user-roles="<?= $_SESSION['_user']['roles'] ?? 0 ?>">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - MPC1</title>
    <link rel="icon" href="<?= ASSETS_URL ?>ico/favicon.ico">


            <? 
            if(IS_OFF === 0) {
            // STATUS ONLINE : 192.168.0.100
            ?>
            
            <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
            <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
            <script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>
            <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

            <? } else { 
            // STATUS OFFLINE : LOCALHOST
            ?>

            <link rel="stylesheet" href="<?= ASSETS_URL ?>offline/bootstrap.min.css?v=<?= time() ?>">
            <link rel="stylesheet" href="<?= ASSETS_URL ?>offline/bootstrap-icons.min.css?v=<?= time() ?>">
            <script src="<?= ASSETS_URL ?>offline/jquery.min.js"></script>
            <script src="<?= ASSETS_URL ?>offline/bootstrap.bundle.min.js"></script>

            <? } ?>


    <script src="<?= ASSETS_URL ?>/js/detail-link.js?v=<?= time() ?>"></script>
    
    <? if(IS_OFF === 1) { ?>
    <!-- Offline: Load marked from offline -->
    <script src="<?= ASSETS_URL ?>offline/marked.min.js"></script>
    <? } else { ?>
    <!-- Online: Load marked from CDN -->
    <script src="https://cdn.jsdelivr.net/npm/marked/marked.min.js"></script>
    <? } ?>
    
    <script src="<?= ASSETS_URL ?>/js/markdown-editor.js?v=<?= time() ?>"></script>

    <link href="<?= ASSETS_URL ?>css/articles.css?v=<?= time() ?>" rel="stylesheet">
    <script src="<?= ASSETS_URL ?>/js/articles.js?v=<?= time() ?>"></script>
    <script src="<?= ASSETS_URL ?>/js/dashboard.js?v=<?= time() ?>"></script>
    <script src="<?= ASSETS_URL ?>/js/navbar.js?v=<?= time() ?>"></script>

    <link href="<?= ASSETS_URL ?>/css/dashboard.css?v=<?= time() ?>" rel="stylesheet">

</head>
<body class="bg-light">
    <!-- start inner -->
    <?php
    // inner
    require_once APP_PATH . '/app/views/dashboard_innerbody.php';
    ?>
    <!-- end inner -->

    <script src="<?= ASSETS_URL ?>/js/toast.js?v=<?= time() ?>"></script>
    <div class="toast-container position-fixed bottom-0 end-0 p-3" style="z-index: 1100;"></div>

    <script src="<?= ASSETS_URL ?>/js/session-timer.js?v=<?= time() ?>"></script>

</body>
</html>