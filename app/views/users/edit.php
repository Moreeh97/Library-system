<?php
$title = 'تعديل مستخدم - نظام إدارة المكتبة';
ob_start();
?>

<h2>تعديل مستخدم</h2>

<form method="POST">
    <div class="form-group">
        <label for="name">الاسم الكامل *</label>
        <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($user['name']); ?>" required>
    </div>
    
    <div class="form-group">
        <label for="email">البريد الإلكتروني *</label>
        <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
    </div>
    
    <div class="form-group">
        <label for="phone">رقم الهاتف</label>
        <input type="tel" id="phone" name="phone" value="<?php echo htmlspecialchars($user['phone']); ?>">
    </div>
    
    <div class="form-group">
        <label for="membership_type">نوع العضوية *</label>
        <select id="membership_type" name="membership_type" required>
            <option value="">اختر نوع العضوية</option>
            <?php foreach (getMembershipTypes() as $key => $value): ?>
                <option value="<?php echo $key; ?>" <?php echo $user['membership_type'] == $key ? 'selected' : ''; ?>>
                    <?php echo $value; ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    
    <div class="form-group">
        <label for="status">الحالة *</label>
        <select id="status" name="status" required>
            <?php foreach (getUserStatusOptions() as $key => $value): ?>
                <option value="<?php echo $key; ?>" <?php echo $user['status'] == $key ? 'selected' : ''; ?>>
                    <?php echo $value; ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    
    <div class="form-group">
        <label for="address">العنوان</label>
        <textarea id="address" name="address" rows="3"><?php echo htmlspecialchars($user['address']); ?></textarea>
    </div>
    
    <div>
        <button type="submit">حفظ التغييرات</button>
        <a href="?controller=user&action=list" class="btn" style="background: #6c757d;">إلغاء</a>
    </div>
</form>

<?php
$content = ob_get_clean();
include '../layout.php';
?>