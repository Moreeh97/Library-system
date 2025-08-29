<?php
$title = 'قائمة الكتب - نظام إدارة المكتبة';
ob_start();
?>

<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
    <h2>قائمة الكتب</h2>
    <a href="?controller=book&action=add" class="btn">إضافة كتاب جديد</a>
</div>

<div style="margin-bottom: 20px;">
    <form method="GET" action="?controller=book&action=search">
        <div style="display: flex; gap: 10px;">
            <input type="text" name="q" placeholder="البحث في الكتب..." style="flex: 1;">
            <button type="submit">بحث</button>
        </div>
    </form>
</div>

<?php if (empty($books)): ?>
    <p>لا توجد كتب مسجلة حالياً.</p>
<?php else: ?>
    <table>
        <thead>
            <tr>
                <th>العنوان</th>
                <th>المؤلف</th>
                <th>الفئة</th>
                <th>سنة النشر</th>
                <th>النسخ المتاحة</th>
                <th>إجمالي النسخ</th>
                <th>الإجراءات</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($books as $book): ?>
                <tr>
                    <td><?php echo htmlspecialchars($book['title']); ?></td>
                    <td><?php echo htmlspecialchars($book['author']); ?></td>
                    <td><?php echo htmlspecialchars($book['category']); ?></td>
                    <td><?php echo $book['publication_year']; ?></td>
                    <td><?php echo $book['available_copies']; ?></td>
                    <td><?php echo $book['total_copies']; ?></td>
                    <td>
                        <a href="?controller=book&action=edit&id=<?php echo $book['id']; ?>" class="btn btn-small">تعديل</a>
                        <a href="?controller=book&action=delete&id=<?php echo $book['id']; ?>" 
                           class="btn btn-small btn-danger" 
                           onclick="return confirm('هل أنت متأكد من حذف هذا الكتاب؟')">حذف</a>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    
    <?php if ($pagination['total_pages'] > 1): ?>
        <div class="pagination">
            <?php if ($pagination['has_previous']): ?>
                <a href="?controller=book&action=list&page=<?php echo $pagination['current_page'] - 1; ?>">السابق</a>
            <?php endif; ?>
            
            <?php for ($i = 1; $i <= $pagination['total_pages']; $i++): ?>
                <?php if ($i == $pagination['current_page']): ?>
                    <span style="padding: 8px 12px; background: #007bff; color: white; border-radius: 4px;"><?php echo $i; ?></span>
                <?php else: ?>
                    <a href="?controller=book&action=list&page=<?php echo $i; ?>"><?php echo $i; ?></a>
                <?php endif; ?>
            <?php endfor; ?>
            
            <?php if ($pagination['has_next']): ?>
                <a href="?controller=book&action=list&page=<?php echo $pagination['current_page'] + 1; ?>">التالي</a>
            <?php endif; ?>
        </div>
    <?php endif; ?>
<?php endif; ?>

<?php
$content = ob_get_clean();
include '../layout.php';
?>