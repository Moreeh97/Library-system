<?php
$title = 'خطأ - نظام إدارة المكتبة';
ob_start();
?>

<div style="text-align: center; padding: 50px;">
    <h2 style="color: #dc3545;">حدث خطأ</h2>
    <p style="font-size: 18px; margin: 20px 0;">
        <?php echo $error_message ?? 'حدث خطأ غير متوقع'; ?>
    </p>
    <a href="?" class="btn">العودة للرئيسية</a>
</div>

<?php
$content = ob_get_clean();
include 'layout.php';
?>