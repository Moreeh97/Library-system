<?php
$title = 'لوحة التحكم - نظام إدارة المكتبة';
ob_start();
?>

<h2>لوحة التحكم</h2>

<div class="stats">
    <div class="stat-card">
        <div class="stat-number"><?php echo $stats['total_books']; ?></div>
        <div>إجمالي الكتب</div>
    </div>
    <div class="stat-card">
        <div class="stat-number"><?php echo $stats['total_users']; ?></div>
        <div>المستخدمين المسجلين</div>
    </div>
    <div class="stat-card">
        <div class="stat-number"><?php echo $stats['active_borrows']; ?></div>
        <div>الاستعارات النشطة</div>
    </div>
    <div class="stat-card" style="background: #dc3545;">
        <div class="stat-number"><?php echo $stats['overdue_books']; ?></div>
        <div>الكتب المتأخرة</div>
    </div>
</div>

<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-top: 30px;">
    <div>
        <h3>إجراءات سريعة</h3>
        <div style="display: flex; flex-direction: column; gap: 10px;">
            <a href="?controller=book&action=add" class="btn">إضافة كتاب جديد</a>
            <a href="?controller=user&action=add" class="btn">إضافة مستخدم جديد</a>
            <a href="?controller=borrow&action=borrow" class="btn">تسجيل استعارة</a>
            <a href="?controller=borrow&action=overdue" class="btn btn-danger">عرض الكتب المتأخرة</a>
        </div>
    </div>
    
    <div>
        <h3>البحث السريع</h3>
        <form method="GET" action="?controller=book&action=search">
            <div class="form-group">
                <input type="text" name="q" placeholder="البحث في الكتب..." style="margin-bottom: 10px;">
                <button type="submit">بحث</button>
            </div>
        </form>
    </div>
</div>

<?php
$content = ob_get_clean();
include 'layout.php';
?>