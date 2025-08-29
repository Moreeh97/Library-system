<?php
$title = 'قائمة المستخدمين - نظام إدارة المكتبة';
ob_start();
?>

<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
    <h2>قائمة المستخدمين</h2>
    <a href="?controller=user&action=add" class="btn">إضافة مستخدم جديد</a>
</div>

<?php if (empty($users)): ?>
    <p>لا يوجد مستخدمين مسجلين حالياً.</p>
<?php else: ?>
    <table>
        <thead>
            <tr>
                <th>الاسم</th>
                <th>البريد الإلكتروني</th>
                <th>الهاتف</th>
                <th>نوع العضوية</th>
                <th>الحالة</th>
                <th>تاريخ التسجيل</th>
                <th>الإجراءات</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($users as $user): ?>
                <tr>
                    <td><?php echo htmlspecialchars($user['name']); ?></td>
                    <td><?php echo htmlspecialchars($user['email']); ?></td>
                    <td><?php echo htmlspecialchars($user['phone']); ?></td>
                    <td><?php echo getMembershipTypes()[$user['membership_type']] ?? $user['membership_type']; ?></td>
                    <td><?php echo getUserStatusOptions()[$user['status']] ?? $user['status']; ?></td>
                    <td><?php echo formatDateArabic($user['created_at']); ?></td>
                    <td>
                        <a href="?controller=user&action=edit&id=<?php echo $user['id']; ?>" class="btn btn-small">تعديل</a>
                        <a href="?controller=user&action=delete&id=<?php echo $user['id']; ?>" 
                           class="btn btn-small btn-danger" 
                           onclick="return confirm('هل أنت متأكد من حذف هذا المستخدم؟')">حذف</a>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    
    <?php if ($pagination['total_pages'] > 1): ?>
        <div class="pagination">
            <?php if ($pagination['has_previous']): ?>
                <a href="?controller=user&action=list&page=<?php echo $pagination['current_page'] - 1; ?>">السابق</a>
            <?php endif; ?>
            
            <?php for ($i = 1; $i <= $pagination['total_pages']; $i++): ?>
                <?php if ($i == $pagination['current_page']): ?>
                    <span style="padding: 8px 12px; background: #007bff; color: white; border-radius: 4px;"><?php echo $i; ?></span>
                <?php else: ?>
                    <a href="?controller=user&action=list&page=<?php echo $i; ?>"><?php echo $i; ?></a>
                <?php endif; ?>
            <?php endfor; ?>
            
            <?php if ($pagination['has_next']): ?>
                <a href="?controller=user&action=list&page=<?php echo $pagination['current_page'] + 1; ?>">التالي</a>
            <?php endif; ?>
        </div>
    <?php endif; ?>
<?php endif; ?>

<?php
$content = ob_get_clean();
include '../layout.php';
?>