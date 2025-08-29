<?php
$title = 'إضافة مستخدم جديد - نظام إدارة المكتبة';
ob_start();
?>

<h2>إضافة مستخدم جديد</h2>

<form method="POST">
    <div class="form-group">
        <label for="name">الاسم الكامل *</label>
        <input type="text" id="name" name="name" required>
    </div>
    
    <div class="form-group">
        <label for="email">البريد الإلكتروني *</label>
        <input type="email" id="email" name="email" required>
    </div>
    
    <div class="form-group">
        <label for="phone">رقم الهاتف</label>
        <input type="tel" id="phone" name="phone">
    </div>
    
    <div class="form-group">
        <label for="membership_type">نوع العضوية *</label>
        <select id="membership_type" name="membership_type" required>
            <option value="">اختر نوع العضوية</option>
            <?php foreach (getMembershipTypes() as $key => $value): ?>
                <option value="<?php echo $key; ?>"><?php echo $value; ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    
    <div class="form-group">
        <label for="address">العنوان</label>
        <textarea id="address" name="address" rows="3"></textarea>
    </div>
    
    <div>
        <button type="submit">إضافة المستخدم</button>
        <a href="?controller=user&action=list" class="btn" style="background: #6c757d;">إلغاء</a>
    </div>
</form>

<?php
$content = ob_get_clean();
include '../layout.php';
?>