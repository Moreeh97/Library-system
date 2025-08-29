<?php
class BorrowController {
    use LoggingTrait;
    
    private $borrowModel;
    private $bookModel;
    private $userModel;
    private $emailNotification;
    private $smsNotification;
    
    public function __construct() {
        $this->borrowModel = new Borrow();
        $this->bookModel = new Book();
        $this->userModel = new User();
        $this->emailNotification = new EmailNotification();
        $this->smsNotification = new SMSNotification();
    }
    
    // عرض قائمة الاستعارات
    public function index() {
        $page = $_GET['page'] ?? 1;
        $perPage = 20;
        $offset = ($page - 1) * $perPage;
        
        $borrows = $this->borrowModel->getActive($perPage, $offset);
        $totalBorrows = $this->borrowModel->getActiveCount();
        $pagination = getPaginationInfo($totalBorrows, $page, $perPage);
        
        include 'views/borrow/borrow_list.php';
    }
    
    // نموذج استعارة كتاب
    public function borrow() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            try {
                $user_id = (int)$_POST['user_id'];
                $book_id = (int)$_POST['book_id'];
                $due_date = $_POST['due_date'];
                
                if (empty($user_id) || empty($book_id) || empty($due_date)) {
                    throw new Exception("جميع الحقول مطلوبة");
                }
                
                // التحقق من صحة تاريخ الاستحقاق
                if (strtotime($due_date) <= time()) {
                    throw new Exception("تاريخ الاستحقاق يجب أن يكون في المستقبل");
                }
                
                $borrowId = $this->borrowModel->borrowBook($user_id, $book_id, $due_date);
                
                // إرسال إشعار للمستخدم
                $user = $this->userModel->getById($user_id);
                $book = $this->bookModel->getById($book_id);
                
                if ($user && $book) {
                    $this->sendBorrowConfirmation($user, $book, $due_date);
                }
                
                setFlashMessage('success', 'تم تسجيل الاستعارة بنجاح');
                redirect('?controller=borrow&action=list');
                
            } catch (Exception $e) {
                setFlashMessage('error', $e->getMessage());
            }
        }
        
        // جلب قوائم المستخدمين والكتب المتاحة
        $users = $this->userModel->getAll(100);
        $books = $this->bookModel->getAll(100);
        // فلترة الكتب المتاحة فقط
        $availableBooks = array_filter($books, function($book) {
            return $book['available_copies'] > 0;
        });
        
        include 'views/borrow/borrow_form.php';
    }
    
    // إرجاع كتاب
    public function returnBook() {
        $borrow_id = $_GET['id'] ?? 0;
        
        try {
            $result = $this->borrowModel->returnBook($borrow_id);
            
            $message = 'تم إرجاع الكتاب بنجاح';
            if ($result['late_fee'] > 0) {
                $message .= ' - رسوم تأخير: ' . formatCurrency($result['late_fee']);
            }
            
            setFlashMessage('success', $message);
            
        } catch (Exception $e) {
            setFlashMessage('error', $e->getMessage());
        }
        
        redirect('?controller=borrow&action=list');
    }
    
    // عرض الكتب المتأخرة
    public function overdue() {
        $overdueBooks = $this->borrowModel->getOverdue();
        
        // إرسال تنبيهات للكتب المتأخرة
        if ($_GET['send_notifications'] ?? false) {
            $this->sendOverdueNotifications($overdueBooks);
            setFlashMessage('success', 'تم إرسال التنبيهات للمستخدمين');
        }
        
        include 'views/borrow/overdue.php';
    }
    
    // إرسال إشعار تأكيد الاستعارة
    private function sendBorrowConfirmation($user, $book, $due_date) {
        $subject = "تأكيد استعارة كتاب - نظام إدارة المكتبة";
        $message = "
عزيزي/عزيزتي {$user['name']}،

تم تسجيل استعارة الكتاب التالي بنجاح:

الكتاب: {$book['title']}
المؤلف: {$book['author']}
تاريخ الاستحقاق: " . formatDateArabic($due_date) . "

يرجى إرجاع الكتاب في الموعد المحدد لتجنب رسوم التأخير.

شكراً لكم،
فريق إدارة المكتبة
        ";
        
        $this->emailNotification->send($user['email'], $subject, $message);
        
        // إرسال رسالة نصية مختصرة
        if (!empty($user['phone'])) {
            $smsMessage = "تم تسجيل استعارة \"{$book['title']}\" - تاريخ الإرجاع: " . formatDateArabic($due_date) . " -المكتبة";
            $this->smsNotification->send($user['phone'], "تأكيد استعارة", $smsMessage);
        }
    }
    
    // إرسال تنبيهات للكتب المتأخرة
    private function sendOverdueNotifications($overdueBooks) {
        $sent = 0;
        
        foreach ($overdueBooks as $borrow) {
            try {
                // إرسال بريد إلكتروني
                $this->emailNotification->sendOverdueNotification(
                    $borrow['user_email'],
                    $borrow['user_name'],
                    $borrow['book_title'],
                    $borrow['overdue_days'],
                    formatCurrency($borrow['calculated_late_fee'])
                );
                
                // إرسال رسالة نصية
                if (!empty($borrow['user_phone'])) {
                    $this->smsNotification->sendOverdueAlert(
                        $borrow['user_phone'],
                        $borrow['user_name'],
                        $borrow['book_title'],
                        $borrow['overdue_days']
                    );
                }
                
                $sent++;
                
            } catch (Exception $e) {
                $this->logError("Failed to send overdue notification: " . $e->getMessage());
            }
        }
        
        $this->logActivity('OVERDUE_NOTIFICATIONS_SENT', 'SYSTEM', 0, null, 
            "تم إرسال $sent تنبيه كتب متأخرة");
    }
}
?>