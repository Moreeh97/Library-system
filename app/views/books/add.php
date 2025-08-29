<?php
$title = 'إضافة كتاب جديد - نظام إدارة المكتبة';
ob_start();
?>

<h2>إضافة كتاب جديد</h2>

<form method="POST">
    <div class="form-group">
        <label for="title">عنوان الكتاب *</label>
        <input type="text" id="title" name="title" required>
    </div>
    
    <div class="form-group">
        <label for="author">المؤلف *</label>
        <input type="text" id="author" name="author" required>
    </div>
    
    <div class="form-group">
        <label for="isbn">رقم ISBN *</label>
        <input type="text" id="isbn" name="isbn" required>
    </div>
    
    <div class="form-group">
        <label for="category">الفئة *</label>
        <select id="category" name="category" required>
            <option value="">اختر الفئة</option>
            <?php foreach (getBookCategories() as $key => $value): ?>
                <option value="<?php echo $key; ?>"><?php echo $value; ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    
    <div class="form-group">
        <label for="description">الوصف</label>
        <textarea id="description" name="description" rows="4"></textarea>
    </div>
    
    <div class="form-group">
        <label for="publication_year">سنة النشر</label>
        <input type="number" id="publication_year" name="publication_year" min="1900" max="<?php echo date('Y'); ?>">
    </div>
    
    <div class="form-group">
        <label for="total_copies">عدد النسخ *</label>
        <input type="number" id="total_copies" name="total_copies" min="1" required>
    </div>
    
    <div>
        <button type="submit">إضافة الكتاب</button>
        <a href="?controller=book&action=list" class="btn" style="background: #6c757d;">إلغاء</a>
    </div>
</form>

<?php
$content = ob_get_clean();
include '../layout.php';
?>