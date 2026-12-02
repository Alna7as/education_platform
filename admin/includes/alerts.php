<?php if (isset($error)): ?>
    <div class="alert alert-danger fade-in">
        <i class="fas fa-exclamation-triangle"></i>
        <?php echo $error; ?>
    </div>
<?php endif; ?>

<?php if (isset($success)): ?>
    <div class="alert alert-success fade-in">
        <i class="fas fa-check-circle"></i>
        <?php echo $success; ?>
    </div>
<?php endif; ?>

<?php if (isset($_GET['success']) && $_GET['success'] === 'duplicate_prevented'): ?>
    <div class="alert alert-info fade-in">
        <i class="fas fa-info-circle"></i>
        تم منع التكرار بنجاح
    </div>
<?php endif; ?>
