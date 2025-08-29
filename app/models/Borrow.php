<?php
class Borrow {
    use LoggingTrait;
    
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }
    
    public function borrowBook($user_id, $book_id, $due_date) {
        try {
            $this->db->beginTransaction();
            
            $userModel = new User();
            $user = $userModel->getById($user_id);
            if (!$user) {
                throw new Exception("المستخدم غير موجود");
            }
            
            $bookModel = new Book();
            $book = $bookModel->getById($book_id);
            if (!$book) {
                throw new Exception("الكتاب غير موجود");
            }
            
            if ($book['available_copies'] <= 0) {
                throw new Exception("لا توجد نسخ متاحة من هذا الكتاب");
            }
            
            $sql = "INSERT INTO borrows (user_id, book_id, due_date) VALUES (:user_id, :book_id, :due_date)";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':user_id' => (int)$user_id,
                ':book_id' => (int)$book_id,
                ':due_date' => $due_date
            ]);
            
            $borrowId = $this->db->lastInsertId();
            
            $newAvailableCopies = $book['available_copies'] - 1;
            $bookModel->updateAvailableCopies($book_id, $newAvailableCopies);
            
            $this->logActivity('BORROW', 'TRANSACTION', $borrowId, $user_id, 
                "استعار {$user['name']} كتاب \"{$book['title']}\"");
            
            $this->db->commit();
            return $borrowId;
            
        } catch (Exception $e) {
            $this->db->rollback();
            $this->logError("Failed to borrow book: " . $e->getMessage());
            throw $e;
        }
    }
    
    public function returnBook($borrow_id) {
        try {
            $this->db->beginTransaction();
            
            $borrow = $this->getById($borrow_id);
            if (!$borrow) {
                throw new Exception("سجل الاستعارة غير موجود");
            }
            
            if ($borrow['status'] !== 'active') {
                throw new Exception("هذا الكتاب تم إرجاعه مسبقاً");
            }
            
            $lateFee = $this->calculateLateFee($borrow['due_date']);
            
            $sql = "UPDATE borrows SET 
                    status = 'returned', 
                    return_date = CURRENT_TIMESTAMP, 
                    late_fee = :late_fee 
                    WHERE id = :id";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':id' => (int)$borrow_id,
                ':late_fee' => $lateFee
            ]);
            
            $bookModel = new Book();
            $book = $bookModel->getById($borrow['book_id']);
            $newAvailableCopies = $book['available_copies'] + 1;
            $bookModel->updateAvailableCopies($borrow['book_id'], $newAvailableCopies);
            
            $details = "تم إرجاع كتاب \"{$book['title']}\"";
            if ($lateFee > 0) {
                $details .= " مع رسوم تأخير: {$lateFee} ريال";
            }
            $this->logActivity('RETURN', 'TRANSACTION', $borrow_id, $borrow['user_id'], $details);
            
            $this->db->commit();
            
            return [
                'borrow_id' => $borrow_id,
                'late_fee' => $lateFee,
                'overdue_days' => $this->getOverdueDays($borrow['due_date'])
            ];
            
        } catch (Exception $e) {
            $this->db->rollback();
            $this->logError("Failed to return book: " . $e->getMessage());
            throw $e;
        }
    }
    
    private function calculateLateFee($due_date) {
        $dueDateTime = new DateTime($due_date);
        $currentDateTime = new DateTime();
        
        if ($currentDateTime <= $dueDateTime) {
            return 0; 
        }
        
        $overdueDays = $dueDateTime->diff($currentDateTime)->days;
        $dailyLateFee = 0.50; 
        $maxLateFee = 25.00; 
        
        $lateFee = min($overdueDays * $dailyLateFee, $maxLateFee);
        return round($lateFee, 2);
    }
    
    private function getOverdueDays($due_date) {
        $dueDateTime = new DateTime($due_date);
        $currentDateTime = new DateTime();
        
        if ($currentDateTime <= $dueDateTime) {
            return 0;
        }
        
        return $dueDateTime->diff($currentDateTime)->days;
    }
    
    public function getActive($limit = 50, $offset = 0) {
        try {
            $sql = "SELECT b.*, u.name as user_name, u.email as user_email, 
                           bk.title as book_title, bk.author as book_author
                    FROM borrows b
                    JOIN users u ON b.user_id = u.id
                    JOIN books bk ON b.book_id = bk.id
                    WHERE b.status = 'active'
                    ORDER BY b.borrow_date DESC
                    LIMIT :limit OFFSET :offset";
            
            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
            $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
            $stmt->execute();
            
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            $this->logError("Failed to get active borrows: " . $e->getMessage());
            return [];
        }
    }
    
    public function getOverdue() {
        try {
            $sql = "SELECT b.*, u.name as user_name, u.email as user_email, u.phone as user_phone,
                           bk.title as book_title, bk.author as book_author
                    FROM borrows b
                    JOIN users u ON b.user_id = u.id
                    JOIN books bk ON b.book_id = bk.id
                    WHERE b.status = 'active' AND b.due_date < CURRENT_TIMESTAMP
                    ORDER BY b.due_date ASC";
            
            $stmt = $this->db->query($sql);
            $results = $stmt->fetchAll();
            
            foreach ($results as &$row) {
                $row['overdue_days'] = $this->getOverdueDays($row['due_date']);
                $row['calculated_late_fee'] = $this->calculateLateFee($row['due_date']);
            }
            
            return $results;
        } catch (PDOException $e) {
            $this->logError("Failed to get overdue borrows: " . $e->getMessage());
            return [];
        }
    }
    
    public function getById($id) {
        try {
            $sql = "SELECT b.*, u.name as user_name, bk.title as book_title
                    FROM borrows b
                    JOIN users u ON b.user_id = u.id
                    JOIN books bk ON b.book_id = bk.id
                    WHERE b.id = :id";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':id' => (int)$id]);
            
            return $stmt->fetch();
        } catch (PDOException $e) {
            $this->logError("Failed to get borrow by id: " . $e->getMessage());
            return false;
        }
    }
    
    public function getActiveCount() {
        try {
            $sql = "SELECT COUNT(*) as count FROM borrows WHERE status = 'active'";
            $stmt = $this->db->query($sql);
            $result = $stmt->fetch();
            
            return $result ? $result['count'] : 0;
        } catch (PDOException $e) {
            $this->logError("Failed to get active borrows count: " . $e->getMessage());
            return 0;
        }
    }
    
    public function getOverdueCount() {
        try {
            $sql = "SELECT COUNT(*) as count FROM borrows 
                    WHERE status = 'active' AND due_date < CURRENT_TIMESTAMP";
            $stmt = $this->db->query($sql);
            $result = $stmt->fetch();
            
            return $result ? $result['count'] : 0;
        } catch (PDOException $e) {
            $this->logError("Failed to get overdue count: " . $e->getMessage());
            return 0;
        }
    }
}
?>